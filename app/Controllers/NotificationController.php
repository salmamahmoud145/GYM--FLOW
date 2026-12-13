<?php
declare(strict_types=1);

namespace GymFlow\Controllers;

use GymFlow\Core\Controller;
use GymFlow\Core\Request;
use GymFlow\Models\NotificationModel;


final class NotificationController extends Controller
{
    public function index(Request $r): void
    {
        $this->render('notifications/index', ['pageTitle' => 'Notifications — GymFlow', 'pageScripts' => [asset('js/notifications.js')]]);
    }

    public function list(Request $r): void
    {
        $this->json(['notifications' => (new NotificationModel())->forUser($this->userId())]);
    }

    public function markRead(Request $r): void
    {
        (new NotificationModel())->markAllRead($this->userId());
        $this->json([]);
    }
}