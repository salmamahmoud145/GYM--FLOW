<?php
declare(strict_types=1);

namespace GymFlow\Models;

use GymFlow\Core\Database;
use GymFlow\Core\DomainError;
use GymFlow\Core\Model;


final class AttendanceModel extends Model
{
   
    public function sessionsFor(int $userId, bool $isAdmin): array
    {
        $sql = "SELECT cs.id AS session_id, cs.starts_at, ct.id AS template_id, ct.title, ct.weekday,
                       DATE_FORMAT(ct.start_time, '%H:%i') AS start_time, DATE_FORMAT(ct.end_time, '%H:%i') AS end_time,
                       r.name AS room_name, t.full_name AS trainer_name,
                       (SELECT COUNT(*) FROM bookings b WHERE b.session_id = cs.id AND b.status IN ('confirmed','attended','no_show')) AS athlete_count,
                       (SELECT COUNT(*) FROM bookings b JOIN attendance a ON a.booking_id = b.id WHERE b.session_id = cs.id) AS marked_count
                FROM class_sessions cs JOIN class_templates ct ON ct.id = cs.template_id
                JOIN rooms r ON r.id = ct.room_id JOIN trainers t ON t.user_id = ct.trainer_id
                WHERE cs.status = 'scheduled'" . ($isAdmin ? '' : ' AND ct.trainer_id = ?') . ' ORDER BY cs.starts_at ASC';
        return array_map(static fn(array $r): array => [
            'id' => (int) $r['session_id'], 'templateId' => (int) $r['template_id'], 'title' => $r['title'],
            'day' => weekday_label((int) $r['weekday']), 'date' => substr((string) $r['starts_at'], 0, 10), 'start' => $r['start_time'], 'end' => $r['end_time'],
            'room' => $r['room_name'], 'trainerName' => $r['trainer_name'], 'athleteCount' => (int) $r['athlete_count'], 'markedCount' => (int) $r['marked_count'],
            'label' => $r['title'] . ' — ' . weekday_label((int) $r['weekday']) . ' ' . $r['start_time'] . ' (' . $r['room_name'] . ')',
        ], $this->all($sql, $isAdmin ? [] : [$userId]));
    }

    
    public function assertCanAccess(int $sessionId, int $userId, bool $isAdmin): array
    {
        $s = $this->one('SELECT cs.id, ct.trainer_id, ct.title FROM class_sessions cs JOIN class_templates ct ON ct.id = cs.template_id WHERE cs.id = ? LIMIT 1', [$sessionId]);
        if (!$s) {
            throw new DomainError('Session not found.', 404);
        }
        if (!$isAdmin && (int) $s['trainer_id'] !== $userId) {
            throw new DomainError('Forbidden: this session belongs to another trainer.', 403);
        }
        return $s;
    }

    public function roster(int $sessionId): array
    {
        return array_map(static fn(array $r): array => [
            'bookingId' => (int) $r['booking_id'], 'memberName' => $r['full_name'], 'memberEmail' => $r['email'],
            'bookingStatus' => $r['booking_status'], 'attendanceStatus' => $r['attendance_status'] ?? 'present',
        ], $this->all(
            "SELECT b.id AS booking_id, b.status AS booking_status, m.full_name, u.email, a.status AS attendance_status
             FROM bookings b JOIN members m ON m.user_id = b.member_id JOIN users u ON u.id = m.user_id
             LEFT JOIN attendance a ON a.booking_id = b.id
             WHERE b.session_id = ? AND b.status IN ('confirmed','attended','no_show') ORDER BY m.full_name ASC",
            [$sessionId]
        ));
    }

    /** @param array<int,array{bookingId:mixed,status:mixed}> $entries */
    public function saveRoster(int $sessionId, array $entries, int $markedBy): int
    {
        $allowed = ['present', 'late', 'absent'];
        return (int) Database::transaction(function () use ($sessionId, $entries, $markedBy, $allowed): int {
            $att = $this->pdo()->prepare('INSERT INTO attendance (booking_id, status, marked_by, marked_at) VALUES (?, ?, ?, NOW()) ON DUPLICATE KEY UPDATE status = VALUES(status), marked_by = VALUES(marked_by), marked_at = NOW()');
            $upd = $this->pdo()->prepare("UPDATE bookings SET status = ? WHERE id = ? AND session_id = ? AND status IN ('confirmed','attended','no_show')");
            $saved = 0;
            foreach ($entries as $e) {
                $bookingId = (int) ($e['bookingId'] ?? 0);
                $status = strtolower(trim((string) ($e['status'] ?? 'present')));
                if ($bookingId <= 0 || !in_array($status, $allowed, true)) {
                    continue;
                }
                $upd->execute([$status === 'absent' ? 'no_show' : 'attended', $bookingId, $sessionId]);
                if ($upd->rowCount() === 0 && !$this->bookingBelongs($bookingId, $sessionId)) {
                    continue;     // booking from another session / cancelled: ignore, never write attendance for it
                }
                $att->execute([$bookingId, $status, $markedBy]);
                $saved++;
            }
            return $saved;
        });
    }

    private function bookingBelongs(int $bookingId, int $sessionId): bool
    {
        return $this->value("SELECT id FROM bookings WHERE id = ? AND session_id = ? AND status IN ('confirmed','attended','no_show')", [$bookingId, $sessionId]) !== null;
    }

    public function checkinsToday(): int
    {
        return (int) $this->value("SELECT COUNT(*) FROM attendance WHERE DATE(marked_at) = CURDATE() AND status IN ('present','late')");
    }

    
    public function attendedDays(int $memberId): int
    {
        return (int) $this->value("SELECT COUNT(DISTINCT DATE(cs.starts_at)) FROM bookings b JOIN class_sessions cs ON cs.id = b.session_id WHERE b.member_id = ? AND b.status = 'attended'", [$memberId]);
    }

    public function upcomingCount(int $memberId): int
    {
        return (int) $this->value("SELECT COUNT(*) FROM bookings b JOIN class_sessions cs ON cs.id = b.session_id WHERE b.member_id = ? AND b.status = 'confirmed' AND cs.ends_at >= NOW()", [$memberId]);
    }
}