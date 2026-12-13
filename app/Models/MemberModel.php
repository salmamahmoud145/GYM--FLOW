<?php
declare(strict_types=1);

namespace GymFlow\Models;

use GymFlow\Core\Model;


final class MemberModel extends Model
{
    public function summary(int $userId): ?array
    {
        return $this->one('SELECT full_name, phone, emergency_contact, credits, status, joined_at FROM members WHERE user_id = ? LIMIT 1', [$userId]);
    }

    public function create(int $userId, string $name, ?string $phone, int $credits, string $status): void
    {
        $this->run(
            'INSERT INTO members (user_id, full_name, phone, emergency_contact, credits, status, joined_at) VALUES (?, ?, ?, NULL, ?, ?, CURDATE())',
            [$userId, $name, $phone, $credits, $status]
        );
    }

    public function updateProfile(int $userId, string $name, ?string $phone, ?string $emergency): void
    {
        $this->run('UPDATE members SET full_name = ?, phone = ?, emergency_contact = ? WHERE user_id = ?', [$name, $phone, $emergency, $userId]);
    }

    public function updateByAdmin(int $userId, string $name, string $status): void
    {
        $this->run('UPDATE members SET full_name = ?, status = ? WHERE user_id = ?', [$name, $status, $userId]);
    }

    public function setStatus(int $userId, string $status): void
    {
        $this->run('UPDATE members SET status = ? WHERE user_id = ?', [$status, $userId]);
    }

    public function setStatusAndCredits(int $userId, string $status, int $credits): void
    {
        $this->run('UPDATE members SET status = ?, credits = ? WHERE user_id = ?', [$status, $credits, $userId]);
    }

    /** Row lock for the booking engine / checkout. Must be called inside a transaction. */
    public function lockForUpdate(int $userId): ?array
    {
        return $this->one('SELECT credits, status FROM members WHERE user_id = ? FOR UPDATE', [$userId]);
    }

    public function adjustCredits(int $userId, int $delta): void
    {
        $this->run('UPDATE members SET credits = credits + ? WHERE user_id = ?', [$delta, $userId]);
    }

    public function count(): int
    {
        return (int) $this->value('SELECT COUNT(*) FROM members');
    }

   
    public function listAll(): array
    {
        $rows = $this->all(
            "SELECT u.id, u.email, m.full_name, m.phone, m.emergency_contact, m.credits, m.status, m.joined_at,
                    mp.name AS plan_name, s.start_date, s.end_date
             FROM users u
             JOIN members m ON m.user_id = u.id
             LEFT JOIN subscriptions s ON s.id = (
                 SELECT s2.id FROM subscriptions s2 WHERE s2.member_id = u.id
                 ORDER BY FIELD(s2.status,'active','frozen','expiring','expired','cancelled'), s2.id DESC LIMIT 1)
             LEFT JOIN membership_plans mp ON mp.id = s.plan_id
             WHERE u.role = 'member'
             ORDER BY m.joined_at DESC, u.id DESC"
        );
        return array_map(static fn(array $r): array => [
            'id' => (int) $r['id'], 'email' => $r['email'], 'name' => $r['full_name'],
            'phone' => $r['phone'] ?? '', 'emergency' => $r['emergency_contact'] ?? '',
            'credits' => (int) $r['credits'], 'plan' => $r['plan_name'] ?? 'None', 'status' => $r['status'],
            'joined' => $r['joined_at'], 'startDate' => $r['start_date'] ?? $r['joined_at'], 'endDate' => $r['end_date'] ?? '-',
        ], $rows);
    }

    
    public function findForCheckin(string $query): ?array
    {
        return $this->one(
            "SELECT u.id, u.email, m.full_name, m.status, m.credits,
                    COALESCE((SELECT mp.name FROM subscriptions s JOIN membership_plans mp ON mp.id = s.plan_id
                              WHERE s.member_id = u.id
                              ORDER BY FIELD(s.status,'active','frozen','expiring','expired','cancelled'), s.id DESC LIMIT 1), 'Member') AS plan_name
             FROM users u JOIN members m ON m.user_id = u.id
             WHERE LOWER(u.email) = LOWER(?) OR u.id = ? LIMIT 1",
            [$query, ctype_digit($query) ? (int) $query : 0]
        );
    }
}
