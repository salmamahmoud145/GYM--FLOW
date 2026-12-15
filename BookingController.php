<?php
declare(strict_types=1);

namespace GymFlow\Controllers;

use GymFlow\Core\Auth;
use GymFlow\Core\Controller;
use GymFlow\Core\DomainError;
use GymFlow\Core\Request;
use GymFlow\Models\BookingModel;

/** Student D — member bookings: book, cancel (2-hour rule), reschedule, waitlist. Rules live in BookingModel. */
final class BookingController extends Controller
{
    public function index(Request $r): void
    {
        $this->render('booking/my-bookings', ['pageTitle' => 'My Bookings — GymFlow', 'pageScripts' => [asset('js/booking.js')]]);
    }

    public function list(Request $r): void
    {
        $this->payload();
    }

    public function book(Request $r): void
    {
        $sessionId = $r->int('session_id', $r->int('class_id'));
        if ($sessionId <= 0) {
            throw new DomainError('Please select a valid class session.', 422);
        }
        $res = (new BookingModel())->book($this->userId(), $sessionId);
        $this->payload($res);
    }

    public function cancel(Request $r): void
    {
        $id = $r->int('booking_id');
        if ($id <= 0) {
            throw new DomainError('Invalid booking ID.', 422);
        }
        $this->payload((new BookingModel())->cancel($this->userId(), $id));
    }

    public function reschedule(Request $r): void
    {
        $id = $r->int('booking_id');
        $to = $r->int('new_session_id');
        if ($id <= 0 || $to <= 0) {
            throw new DomainError('Choose the booking and the session to move it to.', 422);
        }
        $this->payload((new BookingModel())->reschedule($this->userId(), $id, $to));
    }

    public function leaveWaitlist(Request $r): void
    {
        (new BookingModel())->leaveWaitlist($this->userId(), $r->int('waitlist_id', $r->int('booking_id')));
        $this->payload();
    }

    private function payload(array $extra = []): never
    {
        Auth::refresh();
        $this->json($extra + ['credits' => (int) ($this->user()['credits'] ?? 0), 'bookings' => (new BookingModel())->forMember($this->userId())]);
    }
}
