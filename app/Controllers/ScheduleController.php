<?php
declare(strict_types=1);

namespace GymFlow\Controllers;

use GymFlow\Core\Controller;
use GymFlow\Core\Request;
use GymFlow\Models\ClassSessionModel;
use GymFlow\Models\RoomModel;
use GymFlow\Models\TrainerModel;

/** Student C — public weekly schedule with filters and AJAX seat refresh. */
final class ScheduleController extends Controller
{
    public function index(Request $r): void
    {
        $this->render('public/schedule', ['pageTitle' => 'Class Schedule — GymFlow', 'pageScripts' => [asset('js/schedule-ajax.js')]], 'public');
    }

    public function list(Request $r): void
    {
        $this->json([
            'classes' => (new ClassSessionModel())->upcoming(),
            'trainers' => (new TrainerModel())->listActive(),
            'rooms' => (new RoomModel())->listAll(),
        ]);
    }

    public function spots(Request $r): void
    {
        $this->json(['spots' => (new ClassSessionModel())->spots(), 'updatedAt' => date('H:i:s')]);
    }
}
