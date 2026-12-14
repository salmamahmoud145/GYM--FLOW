<?php
declare(strict_types=1);

namespace GymFlow\Models;

use GymFlow\Core\Database;
use GymFlow\Core\DomainError;
use GymFlow\Core\Model;


final class PaymentModel extends Model
{
    public static function methodLabel(string $m): string
    {
        return match ($m) {
            'card' => 'Credit Card', 'reception' => 'Reception Desk', 'cash' => 'Cash', 'transfer' => 'Bank Transfer', default => ucfirst($m),
        };
    }

    public static function statusLabel(string $s): string
    {
        return match ($s) {
            'paid' => 'Paid', 'pending' => 'Pending Payment', 'refunded' => 'Refunded', default => 'Cancelled',
        };
    }

    public function create(int $subscriptionId, string $amount, string $method, string $status, string $confirmedBy): int
    {
        $this->run('INSERT INTO payments (subscription_id, amount, method, status, confirmed_by, paid_at) VALUES (?, ?, ?, ?, ?, NOW())', [$subscriptionId, $amount, $method, $status, $confirmedBy]);
        return $this->insertId();
    }

    public function issueReceipt(int $paymentId): string
    {
        $no = 'rec_' . $paymentId . '_' . substr(bin2hex(random_bytes(3)), 0, 6);
        $this->run('INSERT INTO receipts (payment_id, receipt_no) VALUES (?, ?)', [$paymentId, $no]);
        return $no;
    }

    public function pendingPlanName(int $memberId): ?string
    {
        $v = $this->value(
            "SELECT mp.name FROM payments p JOIN subscriptions s ON s.id = p.subscription_id JOIN membership_plans mp ON mp.id = s.plan_id
             WHERE s.member_id = ? AND p.status = 'pending' ORDER BY p.id DESC LIMIT 1",
            [$memberId]
        );
        return $v === null ? null : (string) $v;
    }

    public function hasPendingForSubscription(int $subscriptionId): bool
    {
        return $this->value("SELECT id FROM payments WHERE subscription_id = ? AND status = 'pending' LIMIT 1", [$subscriptionId]) !== null;
    }

    
    public function pending(?int $memberId = null): array
    {
        $rows = $this->all(
            "SELECT p.id, p.amount, p.method, p.status, p.paid_at, m.full_name, u.email, mp.name AS plan_name, r.receipt_no
             FROM payments p
             JOIN subscriptions s ON s.id = p.subscription_id
             JOIN members m ON m.user_id = s.member_id
             JOIN users u ON u.id = m.user_id
             JOIN membership_plans mp ON mp.id = s.plan_id
             LEFT JOIN receipts r ON r.payment_id = p.id
             WHERE p.status = 'pending'" . ($memberId !== null ? ' AND s.member_id = ?' : '') . '
             ORDER BY p.paid_at DESC, p.id DESC',
            $memberId !== null ? [$memberId] : []
        );
        return array_map(static fn(array $r): array => [
            'id' => 'txn_' . $r['id'], 'rawId' => (int) $r['id'], 'receiptNo' => $r['receipt_no'] ?? ('rec_' . $r['id']),
            'memberName' => $r['full_name'], 'memberEmail' => $r['email'], 'plan' => $r['plan_name'],
            'amount' => money($r['amount']), 'method' => self::methodLabel((string) $r['method']),
            'status' => self::statusLabel((string) $r['status']), 'date' => substr((string) $r['paid_at'], 0, 16),
        ], $rows);
    }

    public function receiptsForMember(int $memberId): array
    {
        $rows = $this->all(
            'SELECT p.id AS payment_id, p.amount, p.method, p.status, p.paid_at, mp.name AS plan_name, r.receipt_no, r.issued_at
             FROM payments p JOIN subscriptions s ON s.id = p.subscription_id JOIN membership_plans mp ON mp.id = s.plan_id
             LEFT JOIN receipts r ON r.payment_id = p.id
             WHERE s.member_id = ? ORDER BY p.paid_at DESC, p.id DESC',
            [$memberId]
        );
        return array_map(static fn(array $r): array => [
            'id' => $r['receipt_no'] ?? ('rec_' . $r['payment_id']), 'paymentId' => 'txn_' . $r['payment_id'],
            'date' => substr((string) ($r['issued_at'] ?? $r['paid_at']), 0, 16), 'plan' => $r['plan_name'],
            'amount' => money($r['amount']), 'method' => self::methodLabel((string) $r['method']), 'status' => self::statusLabel((string) $r['status']),
        ], $rows);
    }

    /** Pending payments of a member become failed when the member cancels (keeps history; nothing is deleted). */
    public function failPendingForMember(int $memberId): void
    {
        $this->run("UPDATE payments p JOIN subscriptions s ON s.id = p.subscription_id SET p.status = 'failed' WHERE s.member_id = ? AND p.status = 'pending'", [$memberId]);
    }

   
    public function confirmPending(int $paymentId, string $confirmedBy): array
    {
        return Database::transaction(function () use ($paymentId, $confirmedBy): array {
            $pay = $this->one(
                'SELECT p.id, p.subscription_id, p.amount, p.status, s.member_id, s.status AS sub_status,
                        mp.name AS plan_name, mp.slug AS plan_slug, mp.duration_days, m.full_name
                 FROM payments p JOIN subscriptions s ON s.id = p.subscription_id
                 JOIN membership_plans mp ON mp.id = s.plan_id JOIN members m ON m.user_id = s.member_id
                 WHERE p.id = ? LIMIT 1 FOR UPDATE',
                [$paymentId]
            );
            if (!$pay) {
                throw new DomainError('Payment record not found.', 404);
            }
            if ($pay['status'] === 'paid') {
                return ['alreadyPaid' => true] + $pay;
            }
            if ($pay['status'] !== 'pending') {
                throw new DomainError('Only pending payments can be confirmed.', 409);
            }
            $this->run("UPDATE payments SET status = 'paid', confirmed_by = ?, paid_at = NOW() WHERE id = ?", [$confirmedBy, $paymentId]);

            $days = max(1, (int) $pay['duration_days']);
            if (in_array($pay['sub_status'], ['active', 'expiring'], true)) {
                $this->run("UPDATE subscriptions SET status = 'active', end_date = DATE_ADD(GREATEST(end_date, CURDATE()), INTERVAL ? DAY) WHERE id = ?", [$days, $pay['subscription_id']]);
            } else {
                $this->run("UPDATE subscriptions SET status = 'active', start_date = CURDATE(), end_date = DATE_ADD(CURDATE(), INTERVAL ? DAY) WHERE id = ?", [$days, $pay['subscription_id']]);
            }
            (new MemberModel())->setStatusAndCredits((int) $pay['member_id'], 'active', (new PlanModel())->creditsFor((string) $pay['plan_slug']));
            (new NotificationModel())->notify(
                (int) $pay['member_id'], 'ok',
                'Your reception payment of ' . money($pay['amount']) . " for {$pay['plan_name']} has been received and verified. Membership is now Active!"
            );
            return ['alreadyPaid' => false] + $pay;
        });
    }
}
