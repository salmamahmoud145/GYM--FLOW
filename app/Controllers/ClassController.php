<?php
declare(strict_types=1);

namespace GymFlow\Controllers;

use GymFlow\Core\Controller;
use GymFlow\Core\DomainError;
use GymFlow\Core\Request;
use GymFlow\Core\Validator;
use GymFlow\Models\ClassTemplateModel;
use GymFlow\Models\RoomModel;
use GymFlow\Models\TrainerModel;

/** Student C — class creation, weekly recurrence and trainer/room conflict detection (admin). */
final class ClassController extends Controller
{
    public function index(Request $r): void
    {
        $this->render('admin/classes', ['pageTitle' => 'Class Scheduling — GymFlow Admin', 'pageScripts' => [asset('js/admin-classes.js')]]);
    }

    public function list(Request $r): void
    {
        $this->json([
            'classes' => (new ClassTemplateModel())->listActive(),
            'trainers' => (new TrainerModel())->listActive(),
            'rooms' => (new RoomModel())->listAll(),
        ]);
    }

    public function save(Request $r): void
    {
        $title = Validator::maxLength(Validator::required($r->str('title'), 'Please fill in all class schedule fields.'), 100, 'Title');
        $weekday = weekday_number($r->str('day', 'Mon'));
        $start = Validator::time($r->str('start'), 'start time');
        $end = Validator::time($r->str('end'), 'end time');
        $trainerId = $r->int('trainerId');
        $roomId = $r->int('roomId');
        $capacity = max(1, $r->int('capacity', 20));
        $credits = max(1, $r->int('credits', 1));
        if ($end <= $start) {
            throw new DomainError('End time must be after start time.', 422);
        }
        if (!(new TrainerModel())->exists($trainerId) || !($room = (new RoomModel())->find($roomId))) {
            throw new DomainError('Please choose an existing trainer and room.', 422);
        }
        if ($capacity > (int) $room['capacity']) {
            throw new DomainError("Class capacity ({$capacity}) exceeds the room capacity ({$room['capacity']}).", 422);
        }
        $templates = new ClassTemplateModel();
        if ($c = $templates->findConflict($weekday, $start, $end, $trainerId, $roomId)) {
            $what = $c['same_trainer'] && $c['same_room'] ? 'trainer and room' : ($c['same_trainer'] ? 'trainer' : 'room');
            throw new DomainError("Conflict: {$what} already booked for an overlapping time slot ({$c['title']}).", 409);
        }
        $id = $templates->createWithSessions($title, $trainerId, $roomId, $weekday, $start, $end, $capacity, $credits, !empty($r->input('repeat')));
        $this->json(['templateId' => $id], 201);
    }

    public function deactivate(Request $r): void
    {
        $cancelled = (new ClassTemplateModel())->deactivate($r->int('id'));
        $this->json(['cancelledSessions' => $cancelled, 'classes' => (new ClassTemplateModel())->listActive()]);
    }
}
