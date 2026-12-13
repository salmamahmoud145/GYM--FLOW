<?php
declare(strict_types=1);

namespace GymFlow\Models;

use GymFlow\Core\Config;
use GymFlow\Core\Database;
use GymFlow\Core\DomainError;
use GymFlow\Core\Model;

/** Student B — `subscriptions`: enrolment, renewal, cancellation and the automatic status lifecycle. */
final class SubscriptionModel extends Model
{
    private const PRIORITY = "FIELD(s.status, 'active', 'frozen', 'expiring', 'expired', 'cancelled'), s.id DESC";

    public function latestForMember(int $memberId): ?array
    {
        return $this->one(
            'SELECT s.id, s.start_date, s.end_date, s.status, mp.id AS plan_id, mp.name AS plan_name, mp.slug AS plan_slug
             FROM subscriptions s JOIN membership_plans mp ON mp.id = s.plan_id
             WHERE s.member_id = ? ORDER BY ' . self::PRIORITY . ' LIMIT 1',
            [$memberId]
        );
    }

    /** The member's live (active/frozen/expiring) subscription with a row lock — call inside a transaction. */
    public function liveForUpdate(int $memberId): ?array
    {
        return $this->one(
            "SELECT s.id, s.status, s.end_date, s.plan_id, mp.name FROM subscriptions s JOIN membership_plans mp ON mp.id = s.plan_id
             WHERE s.member_id = ? AND s.status IN ('active','frozen','expiring') LIMIT 1 FOR UPDATE",
            [$memberId]
        );
    }

    public function latestId(int $memberId): ?int
    {
        $v = $this->value('SELECT id FROM subscriptions WHERE member_id = ? ORDER BY id DESC LIMIT 1', [$memberId]);
        return $v === null ? null : (int) $v;
    }

    public function liveId(int $memberId): ?int
    {
        $v = $this->value("SELECT id FROM subscriptions WHERE member_id = ? AND status IN ('active','expiring','frozen') ORDER BY id DESC LIMIT 1", [$memberId]);
        return $v === null ? null : (int) $v;
    }

    public function insert(int $memberId, int $planId, int $durationDays, string $status): int
    {
        $this->run('INSERT INTO subscriptions (member_id, plan_id, start_date, end_date, status) VALUES (?, ?, CURDATE(), DATE_ADD(CURDATE(), INTERVAL ? DAY), ?)', [$memberId, $planId, max(1, $durationDays), $status]);
        return $this->insertId();
    }

    public function updatePlanAndStatus(int $id, int $planId, string $status): void
    {
        $this->run('UPDATE subscriptions SET plan_id = ?, status = ? WHERE id = ?', [$planId, $status, $id]);
    }

    public function setStatus(int $id, string $status): void
    {
        $this->run('UPDATE subscriptions SET status = ? WHERE id = ?', [$status, $id]);
    }

    public function expireAllLiveForMember(int $memberId): void
    {
        $this->run("UPDATE subscriptions SET status = 'expired' WHERE member_id = ? AND status IN ('active','expiring','frozen')", [$memberId]);
    }

    /**
     * New enrolment. Card → active immediately and credits granted. Reception → subscription stored as 'cancelled'
     * (schema conflict S2: no 'pending' status) plus a pending payment that reception later confirms.
     * @return array{subscriptionId:int,paymentId:int,receiptNo:string,paid:bool}
     */
    public function subscribe(int $memberId, array $plan, string $method, string $confirmedBy, bool $notify = true): array
    {
        $paid = $method === 'card';
        $planModel = new PlanModel();
        $sid = $this->insert($memberId, (int) $plan['id'], (int) $plan['duration_days'], $paid ? 'active' : 'cancelled');
        $payments = new PaymentModel();
        $pid = $payments->create($sid, (string) $plan['price'], $paid ? 'card' : 'reception', $paid ? 'paid' : 'pending', $confirmedBy);
        $receipt = $payments->issueReceipt($pid);
        $notes = new NotificationModel();
        if ($paid) {
            (new MemberModel())->setStatusAndCredits($memberId, 'active', $planModel->creditsFor((string) $plan['slug']));
            if ($notify) {
                $notes->notify($memberId, 'ok', 'Payment of ' . money($plan['price']) . " confirmed for {$plan['name']} plan. Your membership is active!");
            }
        } elseif ($notify) {
            $notes->notify($memberId, 'warn', "Payment pending: Your {$plan['name']} request (" . money($plan['price']) . ') is awaiting reception desk confirmation.');
        }
        return ['subscriptionId' => $sid, 'paymentId' => $pid, 'receiptNo' => $receipt, 'paid' => $paid];
    }

    /** Renewal of the member's current plan (Student B). Allowed only when expiring or within the expiring window. */
    public function renew(int $memberId, string $method): array
    {
        return Database::transaction(function () use ($memberId, $method): array {
            (new MemberModel())->lockForUpdate($memberId);
            $sub = $this->liveForUpdate($memberId);
            if (!$sub || $sub['status'] === 'frozen') {
                throw new DomainError('Renewal is available for an active or expiring membership. A frozen membership must be unfrozen first.', 409);
            }
            $window = (int) Config::get('app.expiring_days', 7);
            $daysLeft = (int) $this->value('SELECT DATEDIFF(end_date, CURDATE()) FROM subscriptions WHERE id = ?', [$sub['id']]);
            if ($sub['status'] !== 'expiring' && $daysLeft > $window) {
                throw new DomainError("Your membership can be renewed within {$window} days of its end date ({$daysLeft} days left).", 409);
            }
            $payments = new PaymentModel();
            if ($payments->hasPendingForSubscription((int) $sub['id'])) {
                throw new DomainError('A renewal payment is already waiting for reception confirmation.', 409);
            }
            $plan = (new PlanModel())->find((int) $sub['plan_id'], false);
            $paid = $method === 'card';
            $pid = $payments->create((int) $sub['id'], (string) $plan['price'], $paid ? 'card' : 'reception', $paid ? 'paid' : 'pending', $paid ? 'Online Card Gateway' : 'Awaiting Reception Payment');
            $receipt = $payments->issueReceipt($pid);
            $notes = new NotificationModel();
            if ($paid) {
                $this->run("UPDATE subscriptions SET status = 'active', end_date = DATE_ADD(GREATEST(end_date, CURDATE()), INTERVAL ? DAY) WHERE id = ?", [max(1, (int) $plan['duration_days']), $sub['id']]);
                (new MemberModel())->setStatusAndCredits($memberId, 'active', (new PlanModel())->creditsFor((string) $plan['slug']));
                $notes->notify($memberId, 'ok', "Your {$plan['name']} membership was renewed (" . money($plan['price']) . ').');
            } else {
                $notes->notify($memberId, 'warn', "Renewal pending: your {$plan['name']} renewal (" . money($plan['price']) . ') awaits reception confirmation.');
            }
            return ['paymentId' => $pid, 'receiptNo' => $receipt, 'paid' => $paid, 'plan' => $plan];
        });
    }

    public function cancelForMember(int $memberId, string $previousPlan): void
    {
        Database::transaction(function () use ($memberId, $previousPlan): void {
            $this->run("UPDATE subscriptions SET status = 'cancelled' WHERE member_id = ? AND status IN ('active','expiring','frozen')", [$memberId]);
            (new MemberModel())->setStatus($memberId, 'cancelled');
            (new PaymentModel())->failPendingForMember($memberId);
            (new NotificationModel())->add($memberId, 'warn', "Your {$previousPlan} membership has been cancelled. You may now select and enroll in any membership tier.");
        });
    }

    /** Admin subscriptions overview rows. */
    public function counts(): array
    {
        return [
            'active' => (int) $this->value("SELECT COUNT(*) FROM subscriptions WHERE status = 'active'"),
            'expiringSoon' => (int) $this->value("SELECT COUNT(*) FROM subscriptions WHERE status IN ('active','expiring') AND end_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)"),
        ];
    }

    /**
     * Automatic status lifecycle (Student B): run from cron (bin/sync-subscriptions.php), from the admin
     * "Run lifecycle sync" button, or per request when LIFECYCLE_ON_REQUEST=true.
     *   1. approved freeze whose end_date has passed  → frozen → active
     *   2. active/expiring and end_date < today        → expired
     *   3. active and end_date within expiring_days    → expiring
     * members.status is then re-derived for every affected member (active > frozen > expiring > expired > cancelled).
     * @return array{unfrozen:int,expired:int,expiring:int}
     */
    public function syncLifecycle(): array
    {
        $window = (int) Config::get('app.expiring_days', 7);
        return Database::transaction(function () use ($window): array {
            $affected = [];
            $collect = function (string $where, array $params) use (&$affected): void {
                foreach ($this->all('SELECT DISTINCT s.member_id FROM subscriptions s ' . $where, $params) as $r) {
                    $affected[(int) $r['member_id']] = true;
                }
            };

            $freezeJoin = "JOIN freeze_requests fr ON fr.subscription_id = s.id WHERE fr.status = 'approved' AND fr.end_date < CURDATE() AND s.status = 'frozen'";
            $collect($freezeJoin, []);
            $unfrozen = $this->run("UPDATE subscriptions s JOIN freeze_requests fr ON fr.subscription_id = s.id SET s.status = 'active' WHERE fr.status = 'approved' AND fr.end_date < CURDATE() AND s.status = 'frozen'")->rowCount();

            $collect("WHERE s.status IN ('active','expiring') AND s.end_date < CURDATE()", []);
            $expired = $this->run("UPDATE subscriptions SET status = 'expired' WHERE status IN ('active','expiring') AND end_date < CURDATE()")->rowCount();

            $collect("WHERE s.status = 'active' AND s.end_date <= DATE_ADD(CURDATE(), INTERVAL ? DAY)", [$window]);
            $expiring = $this->run("UPDATE subscriptions SET status = 'expiring' WHERE status = 'active' AND end_date >= CURDATE() AND end_date <= DATE_ADD(CURDATE(), INTERVAL ? DAY)", [$window])->rowCount();

            $upd = $this->pdo()->prepare(
                "UPDATE members m SET m.status = COALESCE((SELECT s.status FROM subscriptions s WHERE s.member_id = m.user_id ORDER BY " . self::PRIORITY . " LIMIT 1), m.status)
                 WHERE m.user_id = ?"
            );
            foreach (array_keys($affected) as $memberId) {
                $upd->execute([$memberId]);
            }
            return ['unfrozen' => $unfrozen, 'expired' => $expired, 'expiring' => $expiring];
        });
    }
}
