<?php
declare(strict_types=1);


use GymFlow\Controllers\{AdminMemberController, AttendanceController, AuthController, BookingController, ClassController,
    DashboardController, HomeController, NotificationController, PaymentController, PlanController, ProfileController,
    ReceptionController, ReportController, RoomController, ScheduleController, SubscriptionController, TrainerController};

$admin = ['admin'];
$member = ['member'];
$staffDesk = ['admin', 'reception'];


$router->get('/', [HomeController::class, 'index']);
$router->get('/plans', [PlanController::class, 'index']);                                 
$router->get('/schedule', [ScheduleController::class, 'index']);                          


$router->get('/login', [AuthController::class, 'showLogin'], 'guest');
$router->get('/register', [AuthController::class, 'showRegister'], 'guest');
$router->get('/forgot-password', [AuthController::class, 'showForgot'], 'guest');
$router->get('/reset-password', [AuthController::class, 'showReset'], 'guest');
$router->post('/api/auth/login', [AuthController::class, 'login']);
$router->post('/api/auth/register', [AuthController::class, 'register']);
$router->post('/api/auth/forgot-password', [AuthController::class, 'forgotPassword']);
$router->post('/api/auth/reset-password', [AuthController::class, 'resetPassword']);
$router->post('/logout', [AuthController::class, 'logout'], 'auth');

$router->get('/member/profile', [ProfileController::class, 'show'], $member);
$router->post('/api/member/update-profile', [ProfileController::class, 'update'], $member);

$router->get('/admin/members', [AdminMemberController::class, 'index'], $admin);
$router->get('/api/admin/members', [AdminMemberController::class, 'list'], $admin);
$router->post('/api/admin/save-member', [AdminMemberController::class, 'save'], $admin);
$router->post('/api/admin/deactivate-member', [AdminMemberController::class, 'deactivate'], $admin);


$router->get('/api/plans', [PlanController::class, 'list']);
$router->post('/api/plans', [PlanController::class, 'save'], $admin);
$router->post('/api/plans/toggle', [PlanController::class, 'toggle'], $admin);
$router->get('/admin/plans', [PlanController::class, 'adminIndex'], $admin);
//
$router->get('/member/subscription', [SubscriptionController::class, 'subscriptionPage'], $member);
$router->get('/member/payment', [SubscriptionController::class, 'paymentPage'], $member);
$router->get('/member/receipts', [SubscriptionController::class, 'receiptsPage'], $member);
$router->get('/member/freeze', [SubscriptionController::class, 'freezePage'], $member);
$router->get('/api/member/subscription', [SubscriptionController::class, 'subscription'], $member);
$router->get('/api/member/receipts', [SubscriptionController::class, 'receipts'], $member);
$router->get('/api/member/freezes', [SubscriptionController::class, 'freezes'], $member);
$router->post('/api/member/checkout', [SubscriptionController::class, 'checkout'], $member);
$router->post('/api/member/renew', [SubscriptionController::class, 'renew'], $member);
$router->post('/api/member/cancel-subscription', [SubscriptionController::class, 'cancel'], $member);
$router->post('/api/member/request-freeze', [SubscriptionController::class, 'requestFreeze'], $member);

$router->get('/admin/subscriptions', [SubscriptionController::class, 'adminPage'], $admin);
$router->get('/api/admin/subscriptions', [SubscriptionController::class, 'adminOverview'], $admin);
$router->post('/api/admin/handle-freeze', [SubscriptionController::class, 'handleFreeze'], $admin);
$router->post('/api/admin/sync-lifecycle', [SubscriptionController::class, 'syncLifecycle'], $admin);

$router->get('/api/reception/pending-payments', [PaymentController::class, 'pending'], $staffDesk);
$router->post('/api/reception/confirm-payment', [PaymentController::class, 'confirm'], $staffDesk);

//
$router->get('/admin/trainers', [TrainerController::class, 'index'], $admin);
$router->get('/api/admin/trainers', [TrainerController::class, 'list'], $admin);
$router->post('/api/admin/save-trainer', [TrainerController::class, 'save'], $admin);

$router->get('/admin/rooms', [RoomController::class, 'index'], $admin);
$router->get('/api/admin/rooms', [RoomController::class, 'list'], $admin);
$router->post('/api/admin/save-room', [RoomController::class, 'save'], $admin);
$router->post('/api/admin/delete-room', [RoomController::class, 'delete'], $admin);

$router->get('/admin/classes', [ClassController::class, 'index'], $admin);
$router->get('/api/admin/classes', [ClassController::class, 'list'], $admin);
$router->post('/api/admin/save-class', [ClassController::class, 'save'], $admin);
$router->post('/api/admin/deactivate-class', [ClassController::class, 'deactivate'], $admin);

$router->get('/api/schedule', [ScheduleController::class, 'list']);
$router->get('/api/schedule/spots', [ScheduleController::class, 'spots']);

//
$router->get('/bookings', [BookingController::class, 'index'], $member);
$router->get('/api/bookings', [BookingController::class, 'list'], $member);
$router->post('/api/bookings/book', [BookingController::class, 'book'], $member);
$router->post('/api/bookings/cancel', [BookingController::class, 'cancel'], $member);
$router->post('/api/bookings/reschedule', [BookingController::class, 'reschedule'], $member);
$router->post('/api/bookings/leave-waitlist', [BookingController::class, 'leaveWaitlist'], $member);


//
$router->get('/dashboard/member', [DashboardController::class, 'member'], $member);
$router->get('/dashboard/trainer', [DashboardController::class, 'trainer'], ['trainer']);
$router->get('/dashboard/admin', [DashboardController::class, 'admin'], $admin);
$router->get('/api/member/dashboard', [DashboardController::class, 'memberData'], $member);
$router->get('/api/trainer/dashboard', [DashboardController::class, 'trainerData'], ['trainer', 'admin']);
$router->get('/api/admin/dashboard', [DashboardController::class, 'adminData'], $admin);

$router->get('/trainer/roster', [AttendanceController::class, 'index'], ['trainer', 'admin']);
$router->get('/api/trainer/sessions', [AttendanceController::class, 'sessions'], ['trainer', 'admin']);
$router->get('/api/trainer/roster', [AttendanceController::class, 'roster'], ['trainer', 'admin']);
$router->post('/api/trainer/save-roster', [AttendanceController::class, 'save'], ['trainer', 'admin']);

$router->get('/reception/check-in', [ReceptionController::class, 'index'], $staffDesk);
$router->post('/api/reception/check-in', [ReceptionController::class, 'checkIn'], $staffDesk);

$router->get('/notifications', [NotificationController::class, 'index'], 'auth');
$router->get('/api/notifications', [NotificationController::class, 'list'], 'auth');
$router->post('/api/notifications/mark-read', [NotificationController::class, 'markRead'], 'auth');

$router->get('/admin/reports', [ReportController::class, 'index'], $admin);
$router->get('/api/admin/reports', [ReportController::class, 'data'], $admin);
$router->get('/admin/reports/export', [ReportController::class, 'export'], $admin);

