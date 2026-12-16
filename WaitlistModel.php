<?php
declare(strict_types=1);

namespace GymFlow\Models;

use GymFlow\Core\Model;

/** Student D — `waitlist`. Called from BookingModel's transactions; it never opens its own. */
final class WaitlistModel extends Model
{
    public function has(int $memberId, int $sessionId): bool
    {
        return $this->value('SELECT id FROM waitlist WHERE member_id = ? AND session_id = ? LIMIT 1', [$memberId, $sessionId]) !== null;
    }

    public function add(int $memberId, int $sessionId): void
    {
        $this->run('INSERT INTO waitlist (member_id, session_id) VALUES (?, ?)', [$memberId, $sessionId]);
    }

    public function remove(int $memberId, int $sessionId): void
    {
        $this->run('DELETE FROM waitlist WHERE member_id = ? AND session_id = ?', [$memberId, $sessionId]);
    }

    public function leave(int $waitlistId, int $memberId): void
    {
        $this->run('DELETE FROM waitlist WHERE id = ? AND member_id = ?', [$waitlistId, $memberId]);
    }

    public function removeById(int $id): void
    {
        $this->run('DELETE FROM waitlist WHERE id = ?', [$id]);
    }

    /** FIFO queue of members who could take a seat (active/expiring), locked for the promotion transaction. */
    public function eligibleQueueForUpdate(int $sessionId): array
    {
        return $this->all(
            "SELECT w.id AS wl_id, w.member_id, m.credits FROM waitlist w JOIN members m ON m.user_id = w.member_id
             WHERE w.session_id = ? AND m.status IN ('active','expiring') ORDER BY w.joined_at ASC, w.id ASC FOR UPDATE",
            [$sessionId]
        );
    }

    public function forMember(int $memberId): array
    {
        return $this->all(
            "SELECT w.id, w.session_id, w.joined_at, cs.starts_at, ct.title, ct.weekday, DATE_FORMAT(ct.start_time, '%H:%i') AS start_time
             FROM waitlist w JOIN class_sessions cs ON cs.id = w.session_id JOIN class_templates ct ON ct.id = cs.template_id
             WHERE w.member_id = ? ORDER BY w.joined_at ASC",
            [$memberId]
        );
    }

    public function count(): int
    {
        return (int) $this->value('SELECT COUNT(*) FROM waitlist');
    }
}
