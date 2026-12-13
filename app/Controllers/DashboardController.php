<?php
declare(strict_types=1);

namespace GymFlow\Controllers;

use GymFlow\Core\Controller;
use GymFlow\Core\Request;
use GymFlow\Models\AttendanceModel;
use GymFlow\Models\ClassSessionModel;
use GymFlow\Models\FreezeModel;
use GymFlow\Models\MemberModel;
use GymFlow\Models\NotificationModel;
use GymFlow\Models\ReportModel;
use GymFlow\Models\RoomModel;


final class DashboardController extends Controller
{
    public function member(Request $r): void
    {
        $this->render('dashboard/member', ['pageTitle' => 'Member Dashboard — GymFlow', 'pageScripts' => [asset('js/dashboard-member.js')]]);
    }

    public function trainer(Request $r): void
    {
        $this->render('dashboard/trainer', ['pageTitle' => 'Trainer Dashboard — GymFlow', 'pageScripts' => [asset('js/dashboard-trainer.js')]]);
    }

    public function admin(Request $r): void
    {
        $this->render('dashboard/admin', [
            'pageTitle' => 'Admin Dashboard — GymFlow',
            'preScripts' => ['https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js'],
            'pageScripts' => [asset('js/dashboard-admin.js')],
        ]);
    }

    public function memberData(Request $r): void
    {
        $uid = $this->userId();
        $attendance = new AttendanceModel();
        $this->json([
            'user' => $this->user(),
            'upcomingCount' => $attendance->upcomingCount($uid),
            'streakDays' => $attendance->attendedDays($uid),
            'freezes' => (new FreezeModel())->list($uid),
            'notifications' => array_map(
                static fn(array $n): array => ['id' => $n['id'], 'type' => $n['type'], 'text' => $n['text'], 'when' => $n['when']],
                (new NotificationModel())->forUser($uid, 4)
            ),
        ]);
    }

    public function trainerData(Request $r): void
    {
        $sessions = (new AttendanceModel())->sessionsFor($this->userId(), $this->user()['role'] === 'admin');
        $this->json([
            'sessionCount' => count($sessions),
            'totalAthletes' => array_sum(array_column($sessions, 'athleteCount')),
            'pendingRosters' => count(array_filter($sessions, static fn(array $s): bool => $s['athleteCount'] > $s['markedCount'])),
            'sessions' => $sessions,
        ]);
    }

    public function adminData(Request $r): void
    {
        $this->json([
            'kpis' => [
                'totalMembers' => (new MemberModel())->count(),
                'classesThisWeek' => (new ClassSessionModel())->countScheduled(),
                'studiosCount' => (new RoomModel())->count(),
                'pendingFreezes' => (new FreezeModel())->countPending(),
                'todaysCheckins' => (new AttendanceModel())->checkinsToday(),
            ],
            'chart' => ['labels' => ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'], 'data' => (new ReportModel())->bookingsByWeekday()],
            'freezeRequests' => (new FreezeModel())->list(),
        ]);
    }
}
