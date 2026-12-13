<?php
declare(strict_types=1);

namespace GymFlow\Models;

use GymFlow\Core\Database;
use GymFlow\Core\DomainError;
use GymFlow\Core\Model;

/** Student B — `freeze_requests`. */
final class FreezeModel extends Model
{
    public static function statusLabel(string $s): string
    {
        return match ($s) {
            'approved' => 'Approved', 'rejected' => 'Rejected', default => 'Pending Admin Approval',
        };
    }

    /** @param int|null $memberId restrict to one member; null = all (admin) */
    public function list(?int $memberId = null): array
    {
        $rows = $this->all(
            "SELECT fr.id, fr.start_date, fr.end_date, fr.reason, fr.status, fr.admin_notes, fr.submitted_at,
                    m.full_name, u.email, COALESCE(mp.name, 'Member') AS plan_name
             FROM freeze_requests fr
             JOIN members m ON m.user_id = fr.member_id JOIN users u ON u.id = m.user_id
             LEFT JOIN subscriptions s ON s.id = fr.subscription_id LEFT JOIN membership_plans mp ON mp.id = s.plan_id"
            . ($memberId !== null ? ' WHERE fr.member_id = ? ORDER BY fr.submitted_at DESC, fr.id DESC'
                                   : " ORDER BY FIELD(fr.status, 'pending','approved','rejected'), fr.submitted_at DESC, fr.id DESC"),
            $memberId !== null ? [$memberId] : []
        );
        return array_map(static fn(array $r): array => [
            'id' => (int) $r['id'], 'memberEmail' => $r['email'], 'memberName' => $r['full_name'], 'memberPlan' => $r['plan_name'],
            'startDate' => $r['start_date'], 'endDate' => $r['end_date'], 'reason' => $r['reason'] ?? '',
            'submittedAt' => substr((string) $r['submitted_at'], 0, 16), 'status' => self::statusLabel((string) $r['status']),
            'rawStatus' => $r['status'], 'adminNotes' => $r['admin_notes'] ?? '',
        ], $rows);
    }

    public function create(int $memberId, ?int $subscriptionId, string $start, string $end, string $reason): void
    {
        if ($this->value("SELECT id FROM freeze_requests WHERE member_id = ? AND status = 'pending' LIMIT 1", [$memberId]) !== null) {
            throw new DomainError('You already have a freeze request pending admin approval.', 409);
        }
        $this->run("INSERT INTO freeze_requests (member_id, subscription_id, start_date, end_date, reason, status) VALUES (?, ?, ?, ?, ?, 'pending')", [$memberId, $subscriptionId, $start, $end, mb_substr($reason, 0, 500)]);
        (new NotificationModel())->add($memberId, 'info', "Freeze request submitted ({$start} to {$end}). Pending admin review.");
    }

    public function countPending(): int
    {
        return (int) $this->value("SELECT COUNT(*) FROM freeze_requests WHERE status = 'pending'");
    }

    /** @return array{memberName:string,status:string} */
    public function decide(int $id, string $decision, string $notes): array
    {
        $new = $decision === 'approve' ? 'approved' : 'rejected';
        $note = $notes !== '' ? $notes : ($decision === 'approve' ? 'Approved by Admin' : 'Declined by Admin');
        return Database::transaction(function () use ($id, $new, $note): array {
            $req = $this->one('SELECT fr.id, fr.member_id, fr.subscription_id, fr.start_date, fr.end_date, fr.status, m.full_name FROM freeze_requests fr JOIN members m ON m.user_id = fr.member_id WHERE fr.id = ? LIMIT 1 FOR UPDATE', [$id]);
            if (!$req) {
                throw new DomainError('Freeze request not found.', 404);
            }
            if ($req['status'] !== 'pending') {
                throw new DomainError('This freeze request has already been reviewed.', 409);
            }
            $this->run('UPDATE freeze_requests SET status = ?, admin_notes = ? WHERE id = ?', [$new, mb_substr($note, 0, 500), $id]);
            $notes = new NotificationModel();
            if ($new === 'approved') {
                (new MemberModel())->setStatus((int) $req['member_id'], 'frozen');
                if (!empty($req['subscription_id'])) {
                    (new SubscriptionModel())->setStatus((int) $req['subscription_id'], 'frozen');
                }
                $notes->notify((int) $req['member_id'], 'ok', "Your freeze request ({$req['start_date']} to {$req['end_date']}) has been Approved by admin.");
            } else {
                $notes->notify((int) $req['member_id'], 'warn', "Your freeze request ({$req['start_date']} to {$req['end_date']}) was reviewed and Rejected.");
            }
            return ['memberName' => $req['full_name'], 'status' => self::statusLabel($new)];
        });
    }
}
