<?php
declare(strict_types=1);

namespace GymFlow\Models;

use DateTimeImmutable;
use GymFlow\Core\Config;
use GymFlow\Core\Database;
use GymFlow\Core\DomainError;
use GymFlow\Core\Model;

/** Student C — `class_templates` (weekly recurring class definitions) and the scheduling-conflict rule. */
final class ClassTemplateModel extends Model
{
    public function listActive(): array
    {
        $rows = $this->all(
            "SELECT ct.id, ct.title, ct.trainer_id, ct.room_id, ct.weekday, DATE_FORMAT(ct.start_time, '%H:%i') AS start_time,
                    DATE_FORMAT(ct.end_time, '%H:%i') AS end_time, ct.capacity, ct.credit_cost, t.full_name AS trainer_name, r.name AS room_name
             FROM class_templates ct JOIN trainers t ON t.user_id = ct.trainer_id JOIN rooms r ON r.id = ct.room_id
             WHERE ct.is_active = 1 ORDER BY ct.weekday ASC, ct.start_time ASC"
        );
        return array_map(static fn(array $c): array => [
            'id' => (int) $c['id'], 'title' => $c['title'], 'trainerId' => (int) $c['trainer_id'], 'trainerName' => $c['trainer_name'],
            'roomId' => (int) $c['room_id'], 'roomName' => $c['room_name'], 'day' => weekday_label((int) $c['weekday']),
            'start' => $c['start_time'], 'end' => $c['end_time'], 'capacity' => (int) $c['capacity'], 'credits' => (int) $c['credit_cost'],
        ], $rows);
    }

    /**
     * Overlap rule: two intervals clash when start1 < end2 AND start2 < end1, on the same weekday,
     * for the same trainer OR the same room. Returns the clashing template title or null.
     */
    public function findConflict(int $weekday, string $start, string $end, int $trainerId, int $roomId, int $exceptId = 0): ?array
    {
        return $this->one(
            'SELECT ct.id, ct.title, (ct.trainer_id = ?) AS same_trainer, (ct.room_id = ?) AS same_room
             FROM class_templates ct
             WHERE ct.weekday = ? AND ct.is_active = 1 AND ct.id <> ? AND ct.start_time < ? AND ? < ct.end_time
               AND (ct.trainer_id = ? OR ct.room_id = ?) LIMIT 1',
            [$trainerId, $roomId, $weekday, $exceptId, $end, $start, $trainerId, $roomId]
        );
    }

    /** Creates the template and its upcoming sessions (1, or `recurring_weeks` when weekly). */
    public function createWithSessions(string $title, int $trainerId, int $roomId, int $weekday, string $start, string $end, int $capacity, int $credits, bool $weekly): int
    {
        return (int) Database::transaction(function () use ($title, $trainerId, $roomId, $weekday, $start, $end, $capacity, $credits, $weekly): int {
            $this->run(
                'INSERT INTO class_templates (title, trainer_id, room_id, weekday, start_time, end_time, capacity, credit_cost, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)',
                [$title, $trainerId, $roomId, $weekday, $start, $end, $capacity, $credits]
            );
            $id = $this->insertId();
            $names = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'];
            $first = new DateTimeImmutable('next ' . $names[$weekday]);
            $weeks = $weekly ? (int) Config::get('app.recurring_weeks', 4) : 1;
            $sessions = new ClassSessionModel();
            for ($i = 0; $i < $weeks; $i++) {
                $d = $first->modify("+{$i} week")->format('Y-m-d');
                $sessions->insert($id, $d . ' ' . $start, $d . ' ' . $end);
            }
            return $id;
        });
    }

    /** Retire a class: no new sessions; future sessions are cancelled, confirmed bookings refunded and members notified. */
    public function deactivate(int $id): int
    {
        return (int) Database::transaction(function () use ($id): int {
            $tpl = $this->one('SELECT id, title FROM class_templates WHERE id = ? FOR UPDATE', [$id]);
            if (!$tpl) {
                throw new DomainError('Class not found.', 404);
            }
            $this->run('UPDATE class_templates SET is_active = 0 WHERE id = ?', [$id]);
            $bookings = new BookingModel();
            $sessions = $this->all("SELECT id FROM class_sessions WHERE template_id = ? AND status = 'scheduled' AND starts_at > NOW()", [$id]);
            foreach ($sessions as $s) {
                $bookings->cancelSession((int) $s['id'], $tpl['title']);
            }
            return count($sessions);
        });
    }
}
