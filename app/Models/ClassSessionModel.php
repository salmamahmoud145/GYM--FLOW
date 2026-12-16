<?php
declare(strict_types=1);

namespace GymFlow\Models;

use GymFlow\Core\Model;

/** Student C — `class_sessions` (dated occurrences) with live seat counts for the schedule page. */
final class ClassSessionModel extends Model
{
    private const LISTING = "SELECT cs.id AS session_id, cs.starts_at, cs.ends_at, ct.id AS template_id, ct.title, ct.trainer_id, ct.room_id, ct.weekday,
            DATE_FORMAT(ct.start_time, '%H:%i') AS start_time, DATE_FORMAT(ct.end_time, '%H:%i') AS end_time, ct.capacity, ct.credit_cost,
            t.full_name AS trainer_name, r.name AS room_name,
            (SELECT COUNT(*) FROM bookings b WHERE b.session_id = cs.id AND b.status IN ('confirmed','attended')) AS booked_count
        FROM class_sessions cs JOIN class_templates ct ON ct.id = cs.template_id
        JOIN trainers t ON t.user_id = ct.trainer_id JOIN rooms r ON r.id = ct.room_id
        WHERE cs.status = 'scheduled' AND ct.is_active = 1 AND cs.starts_at > NOW()
        ORDER BY cs.starts_at ASC";

    public function insert(int $templateId, string $startsAt, string $endsAt): int
    {
        $this->run("INSERT INTO class_sessions (template_id, starts_at, ends_at, status) VALUES (?, ?, ?, 'scheduled')", [$templateId, $startsAt, $endsAt]);
        return $this->insertId();
    }

    /** Upcoming bookable sessions in the shape schedule-ajax.js / booking.js expect. */
    public function upcoming(): array
    {
        return array_map(static fn(array $r): array => [
            'id' => (int) $r['session_id'], 'templateId' => (int) $r['template_id'], 'title' => $r['title'],
            'trainerId' => (int) $r['trainer_id'], 'trainerName' => $r['trainer_name'], 'roomId' => (int) $r['room_id'], 'roomName' => $r['room_name'],
            'day' => weekday_label((int) $r['weekday']), 'date' => substr((string) $r['starts_at'], 0, 10), 'start' => $r['start_time'], 'end' => $r['end_time'],
            'startsAt' => $r['starts_at'], 'capacity' => (int) $r['capacity'], 'booked' => (int) $r['booked_count'], 'credits' => (int) $r['credit_cost'],
        ], $this->all(self::LISTING));
    }

    /** Lightweight seat counts for the AJAX refresh. */
    public function spots(): array
    {
        return array_map(static fn(array $r): array => [
            'id' => (int) $r['session_id'], 'templateId' => (int) $r['template_id'], 'booked' => (int) $r['booked_count'], 'capacity' => (int) $r['capacity'],
        ], $this->all(self::LISTING));
    }

    public function countScheduled(): int
    {
        return (int) $this->value("SELECT COUNT(*) FROM class_sessions WHERE status = 'scheduled'");
    }
}
