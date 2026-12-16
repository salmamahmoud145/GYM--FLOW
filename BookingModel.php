<?php
declare(strict_types=1);

namespace GymFlow\Models;

use GymFlow\Core\Config;
use GymFlow\Core\Database;
use GymFlow\Core\DomainError;
use GymFlow\Core\Model;

/**
 * Student D — the booking engine: `bookings` + credit movements + waitlist promotion.
 *
 * Concurrency design (two browsers racing for the last seat):
 *   1. every operation takes the class_sessions row lock FIRST (serialises all writers of one session),
 *   2. then the member row lock, then the booking row,
 *   3. UNIQUE(member_id, session_id) makes a double booking impossible even if the locks were bypassed,
 *   4. Database::transaction() retries on deadlock.
 */
final class BookingModel extends Model
{
    private WaitlistModel $waitlist;
    private MemberModel $members;
    private NotificationModel $notes;

    public function __construct()
    {
        $this->waitlist = new WaitlistModel();
        $this->members = new MemberModel();
        $this->notes = new NotificationModel();
    }

    /** Member's bookings + waitlist entries in the shape booking.js renders. */
    public function forMember(int $memberId): array
    {
        $rows = $this->all(
            "SELECT b.id, b.session_id, b.status, b.credits_used, b.booked_at, cs.starts_at, cs.ends_at, ct.title, ct.weekday,
                    DATE_FORMAT(ct.start_time, '%H:%i') AS start_time
             FROM bookings b JOIN class_sessions cs ON cs.id = b.session_id JOIN class_templates ct ON ct.id = cs.template_id
             WHERE b.member_id = ? ORDER BY cs.starts_at ASC",
            [$memberId]
        );
        $items = [];
        $now = time();
        foreach ($rows as $r) {
            $endsTs = strtotime((string) $r['ends_at']);
            $upcoming = $r['status'] === 'confirmed' && ($endsTs === false || $endsTs >= $now);
            if ($r['status'] === 'cancelled') {
                $bucket = 'past';
            } else {
                $bucket = $upcoming ? 'upcoming' : 'past';
            }
            $items[] = [
                'id' => (int) $r['id'], 'sessionId' => (int) $r['session_id'], 'title' => $r['title'],
                'when' => weekday_label((int) $r['weekday']) . ' ' . $r['start_time'] . ' (' . substr((string) $r['starts_at'], 0, 10) . ')',
                'startsAt' => $r['starts_at'], 'bucket' => $bucket, 'status' => $r['status'],
                'credits' => (int) $r['credits_used'], 'bookedAt' => $r['booked_at'],
            ];
        }
        foreach ($this->waitlist->forMember($memberId) as $w) {
            $items[] = [
                'id' => (int) $w['id'], 'sessionId' => (int) $w['session_id'], 'title' => $w['title'],
                'when' => weekday_label((int) $w['weekday']) . ' ' . $w['start_time'] . ' (' . substr((string) $w['starts_at'], 0, 10) . ')',
                'startsAt' => $w['starts_at'], 'bucket' => 'waitlist', 'status' => 'waitlist', 'credits' => 0, 'bookedAt' => $w['joined_at'],
            ];
        }
        return $items;
    }

    // ------------------------------------------------------------------ booking

    /** @return array{waitlisted:bool,message:string} */
    public function book(int $memberId, int $sessionId): array
    {
        return Database::transaction(function () use ($memberId, $sessionId): array {
            $session = $this->lockBookableSession($sessionId);
            $member = $this->members->lockForUpdate($memberId) ?? throw new DomainError('Member profile not found.', 404);
            if (!in_array($member['status'], ['active', 'expiring'], true)) {
                throw new DomainError("Your membership is currently {$member['status']}. An active membership is required to book classes.", 403);
            }
            $existing = $this->one('SELECT id, status FROM bookings WHERE member_id = ? AND session_id = ? LIMIT 1 FOR UPDATE', [$memberId, $sessionId]);
            if ($existing && $existing['status'] === 'confirmed') {
                throw new DomainError('You have already reserved a spot in this workout session.', 409);
            }
            $label = $this->label($session);

            if ($this->seatsTaken($sessionId) >= (int) $session['capacity']) {
                if ($this->waitlist->has($memberId, $sessionId)) {
                    throw new DomainError('You are already on the waitlist for this session.', 409);
                }
                $this->waitlist->add($memberId, $sessionId);
                $this->notes->add($memberId, 'info', "Added to waitlist: {$session['title']} ({$label}).");
                return ['waitlisted' => true, 'message' => 'Class is currently at capacity. You have been added to the priority waitlist.'];
            }

            $cost = (int) $session['credit_cost'];
            if ((int) $member['credits'] < $cost) {
                throw new DomainError("Insufficient credits. This session requires {$cost} credit(s), you have {$member['credits']}.", 422);
            }
            $this->members->adjustCredits($memberId, -$cost);
            $this->confirm($memberId, $sessionId, $cost, $existing['id'] ?? null);
            $this->waitlist->remove($memberId, $sessionId);
            $this->notes->notify($memberId, 'ok', "Booking confirmed: {$session['title']} ({$label}).");
            return ['waitlisted' => false, 'message' => "Reservation confirmed for {$session['title']}! {$cost} credit(s) used."];
        });
    }

    /** Resolve a template id to its next scheduled session (kept for older links that pass a class id). */

    // ------------------------------------------------------------------ cancellation

    /** @return array{refunded:int} */
    public function cancel(int $memberId, int $bookingId): array
    {
        $sessionId = (int) $this->value('SELECT session_id FROM bookings WHERE id = ? AND member_id = ?', [$bookingId, $memberId]);
        if ($sessionId === 0) {
            throw new DomainError('Active booking not found.', 404);
        }
        return Database::transaction(function () use ($memberId, $bookingId, $sessionId): array {
            $this->lockSession($sessionId);
            $this->members->lockForUpdate($memberId);
            $b = $this->lockBooking($bookingId, $memberId);
            if (!$b || $b['status'] !== 'confirmed') {
                throw new DomainError('Active booking not found.', 404);
            }
            if ((int) $b['secs_until_start'] <= 0) {
                throw new DomainError('This class has already started and can no longer be cancelled.', 409);
            }
            $this->run("UPDATE bookings SET status = 'cancelled' WHERE id = ?", [$bookingId]);

            $refund = ((int) $b['secs_until_start']) >= (int) Config::get('app.cancel_refund_window_seconds', 7200) ? (int) $b['credits_used'] : 0;
            if ($refund > 0) {
                $this->members->adjustCredits($memberId, $refund);
            }
            $label = $this->label($b);
            $this->notes->notify($memberId, 'info', $refund > 0
                ? "Booking cancelled: {$b['title']} ({$label}). {$refund} credit(s) refunded."
                : "Booking cancelled: {$b['title']} ({$label}). Cancelled within 2 hours of start (no credit refund).");
            $this->promoteFromWaitlist($sessionId, (int) $b['credit_cost'], $b['title'], $label);
            return ['refunded' => $refund];
        });
    }

    // ------------------------------------------------------------------ rescheduling

    /** Move a confirmed booking to another session. Same 2-hour rule as cancelling; credit difference is settled. */
    public function reschedule(int $memberId, int $bookingId, int $newSessionId): array
    {
        $oldSessionId = (int) $this->value('SELECT session_id FROM bookings WHERE id = ? AND member_id = ?', [$bookingId, $memberId]);
        if ($oldSessionId === 0) {
            throw new DomainError('Active booking not found.', 404);
        }
        if ($oldSessionId === $newSessionId) {
            throw new DomainError('Please choose a different session to move to.', 422);
        }
        return Database::transaction(function () use ($memberId, $bookingId, $oldSessionId, $newSessionId): array {
            $ids = [$oldSessionId, $newSessionId];
            sort($ids);                                   // fixed lock order prevents deadlock between two reschedules
            foreach ($ids as $id) {
                $this->lockSession($id);
            }
            $member = $this->members->lockForUpdate($memberId) ?? throw new DomainError('Member profile not found.', 404);
            if (!in_array($member['status'], ['active', 'expiring'], true)) {
                throw new DomainError("Your membership is currently {$member['status']}. An active membership is required to book classes.", 403);
            }
            $old = $this->lockBooking($bookingId, $memberId);
            if (!$old || $old['status'] !== 'confirmed') {
                throw new DomainError('Active booking not found.', 404);
            }
            if ((int) $old['secs_until_start'] < (int) Config::get('app.cancel_refund_window_seconds', 7200)) {
                throw new DomainError('Rescheduling closes 2 hours before the class starts.', 409);
            }
            $new = $this->lockBookableSession($newSessionId);
            $existing = $this->one('SELECT id, status FROM bookings WHERE member_id = ? AND session_id = ? LIMIT 1 FOR UPDATE', [$memberId, $newSessionId]);
            if ($existing && $existing['status'] === 'confirmed') {
                throw new DomainError('You already have a booking in that session.', 409);
            }
            if ($this->seatsTaken($newSessionId) >= (int) $new['capacity']) {
                throw new DomainError('That session is full. Join its waitlist instead of rescheduling.', 409);
            }
            $newCost = (int) $new['credit_cost'];
            $delta = $newCost - (int) $old['credits_used'];
            if ($delta > 0 && (int) $member['credits'] < $delta) {
                throw new DomainError("Insufficient credits. Moving to this session costs {$delta} more credit(s); you have {$member['credits']}.", 422);
            }
            $this->run("UPDATE bookings SET status = 'cancelled' WHERE id = ?", [$bookingId]);
            if ($delta !== 0) {
                $this->members->adjustCredits($memberId, -$delta);
            }
            $this->confirm($memberId, $newSessionId, $newCost, $existing['id'] ?? null);
            $this->waitlist->remove($memberId, $newSessionId);
            $this->notes->notify($memberId, 'ok', "Booking moved: {$old['title']} ({$this->label($old)}) → {$new['title']} ({$this->label($new)}).");
            $this->promoteFromWaitlist($oldSessionId, (int) $old['credit_cost'], $old['title'], $this->label($old));
            return ['message' => "Booking moved to {$new['title']}."];
        });
    }

    public function leaveWaitlist(int $memberId, int $waitlistId): void
    {
        $this->waitlist->leave($waitlistId, $memberId);
    }

    /** Cancel every confirmed booking of a session (class retired / session cancelled): full refund + notification. */
    public function cancelSession(int $sessionId, string $title): void
    {
        Database::transaction(function () use ($sessionId, $title): void {
            $this->lockSession($sessionId);
            $this->run("UPDATE class_sessions SET status = 'cancelled' WHERE id = ?", [$sessionId]);
            foreach ($this->all("SELECT id, member_id, credits_used FROM bookings WHERE session_id = ? AND status = 'confirmed' FOR UPDATE", [$sessionId]) as $b) {
                $this->run("UPDATE bookings SET status = 'cancelled' WHERE id = ?", [$b['id']]);
                $this->members->adjustCredits((int) $b['member_id'], (int) $b['credits_used']);
                $this->notes->notify((int) $b['member_id'], 'warn', "Class cancelled: {$title}. {$b['credits_used']} credit(s) refunded.");
            }
            $this->run('DELETE FROM waitlist WHERE session_id = ?', [$sessionId]);
        });
    }

    // ------------------------------------------------------------------ internals (always inside a transaction)

    private function lockSession(int $sessionId): ?array
    {
        return $this->one('SELECT id FROM class_sessions WHERE id = ? FOR UPDATE', [$sessionId]);
    }

    private function lockBookableSession(int $sessionId): array
    {
        $this->lockSession($sessionId);
        $s = $this->one(
            "SELECT cs.id, cs.starts_at, ct.title, ct.weekday, DATE_FORMAT(ct.start_time, '%H:%i') AS start_time, ct.capacity, ct.credit_cost
             FROM class_sessions cs JOIN class_templates ct ON ct.id = cs.template_id
             WHERE cs.id = ? AND cs.status = 'scheduled' AND ct.is_active = 1",
            [$sessionId]
        );
        if (!$s) {
            throw new DomainError('Selected class session was not found or is no longer available.', 404);
        }
        if (strtotime((string) $s['starts_at']) <= time()) {
            throw new DomainError('This class has already started.', 409);
        }
        return $s;
    }

    private function lockBooking(int $bookingId, int $memberId): ?array
    {
        return $this->one(
            "SELECT b.id, b.session_id, b.status, b.credits_used, cs.starts_at, ct.title, ct.weekday, ct.credit_cost,
                    DATE_FORMAT(ct.start_time, '%H:%i') AS start_time, TIMESTAMPDIFF(SECOND, NOW(), cs.starts_at) AS secs_until_start
             FROM bookings b JOIN class_sessions cs ON cs.id = b.session_id JOIN class_templates ct ON ct.id = cs.template_id
             WHERE b.id = ? AND b.member_id = ? LIMIT 1 FOR UPDATE",
            [$bookingId, $memberId]
        );
    }

    private function seatsTaken(int $sessionId): int
    {
        return (int) $this->value("SELECT COUNT(*) FROM bookings WHERE session_id = ? AND status IN ('confirmed','attended')", [$sessionId]);
    }

    /** Re-activate a previously cancelled row (unique member+session) or insert a new one. */
    private function confirm(int $memberId, int $sessionId, int $credits, mixed $existingId): void
    {
        if ($existingId) {
            $this->run("UPDATE bookings SET status = 'confirmed', credits_used = ?, booked_at = NOW() WHERE id = ?", [$credits, $existingId]);
        } else {
            $this->run("INSERT INTO bookings (member_id, session_id, status, credits_used, booked_at) VALUES (?, ?, 'confirmed', ?, NOW())", [$memberId, $sessionId, $credits]);
        }
    }

    private function label(array $s): string
    {
        return weekday_label((int) $s['weekday']) . ' ' . $s['start_time'];
    }

    /** First member in FIFO order who is active and can afford the seat takes it automatically. */
    private function promoteFromWaitlist(int $sessionId, int $creditCost, string $title, string $label): void
    {
        foreach ($this->waitlist->eligibleQueueForUpdate($sessionId) as $c) {
            if ((int) $c['credits'] < $creditCost) {
                continue;
            }
            $id = (int) $c['member_id'];
            $this->members->adjustCredits($id, -$creditCost);
            $existing = $this->one('SELECT id FROM bookings WHERE member_id = ? AND session_id = ? LIMIT 1', [$id, $sessionId]);
            $this->confirm($id, $sessionId, $creditCost, $existing['id'] ?? null);
            $this->waitlist->removeById((int) $c['wl_id']);
            $this->notes->notify($id, 'ok', "Spot opened! You have been promoted from the waitlist for {$title} ({$label}).");
            return;
        }
    }
}
