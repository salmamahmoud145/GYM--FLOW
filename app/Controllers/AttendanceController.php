<?php
declare(strict_types=1);

namespace GymFlow\Controllers;

use GymFlow\Core\Controller;
use GymFlow\Core\DomainError;
use GymFlow\Core\Request;
use GymFlow\Models\AttendanceModel;


final class AttendanceController extends Controller
{
    public function index(Request $r): void
    {
        $this->render('trainer/roster', ['pageTitle' => 'Class Rosters & Attendance — GymFlow Trainer', 'pageScripts' => [asset('js/roster.js')]]);
    }

    public function sessions(Request $r): void
    {
        $this->json(['sessions' => (new AttendanceModel())->sessionsFor($this->userId(), $this->isAdmin())]);
    }

    public function roster(Request $r): void
    {
        $id = $r->int('session_id');
        if ($id <= 0) {
            throw new DomainError('Missing session_id.', 422);
        }
        $model = new AttendanceModel();
        $session = $model->assertCanAccess($id, $this->userId(), $this->isAdmin());
        $this->json(['sessionTitle' => $session['title'], 'roster' => $model->roster($id)]);
    }

    public function save(Request $r): void
    {
        $id = $r->int('session_id');
        $entries = $r->input('entries', []);
        if ($id <= 0 || !is_array($entries)) {
            throw new DomainError('Invalid roster payload.', 422);
        }
        $model = new AttendanceModel();
        $model->assertCanAccess($id, $this->userId(), $this->isAdmin());
        $this->json(['saved' => $model->saveRoster($id, $entries, $this->userId())]);
    }

    private function isAdmin(): bool
    {
        return $this->user()['role'] === 'admin';
    }
}
