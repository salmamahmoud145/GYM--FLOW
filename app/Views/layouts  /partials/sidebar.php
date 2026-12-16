<?php

$path = \GymFlow\Core\Request::capture()->path();
$menus = [
    'member' => ['Member Portal', [['dashboard/member', 'Dashboard'], ['member/profile', 'My profile'], ['member/subscription', 'Subscription'], ['member/payment', 'Pay / renew'], ['member/receipts', 'Receipts'], ['member/freeze', 'Freeze request'], ['bookings', 'My bookings'], ['schedule', 'Class schedule'], ['notifications', 'Notifications']]],
    'trainer' => ['Trainer Portal', [['dashboard/trainer', 'Dashboard'], ['trainer/roster', 'Class rosters'], ['schedule', 'Schedule'], ['notifications', 'Notifications']]],
    'reception' => ['Front Desk', [['reception/check-in', 'Reception check-in'], ['schedule', 'Schedule'], ['notifications', 'Notifications']]],
    'admin' => ['Administration', [['dashboard/admin', 'Dashboard'], ['admin/members', 'Members'], ['admin/plans', 'Membership plans'], ['admin/subscriptions', 'Subscriptions & Freezes'], ['admin/trainers', 'Trainers'], ['admin/rooms', 'Rooms'], ['admin/classes', 'Classes'], ['reception/check-in', 'Reception check-in'], ['admin/reports', 'Reports'], ['notifications', 'Notifications']]],
];
[$title, $links] = $menus[$currentUser['role']] ?? ['', []];
?>
    <aside class="gf-sidebar" id="gf-sidebar">
      <p class="gf-sidebar-title"><?= e($title) ?></p>
<?php foreach ($links as [$href, $label]): ?>
      <a href="<?= e(url($href)) ?>" class="<?= $path === '/' . $href ? 'is-active' : '' ?>"><?= e($label) ?></a>
<?php endforeach; ?>
    </aside>
