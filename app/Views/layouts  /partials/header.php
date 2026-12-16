<?php

$path = \GymFlow\Core\Request::capture()->path();
$roleLabels = ['admin' => 'Administrator', 'trainer' => 'Certified Trainer', 'reception' => 'Reception Desk', 'member' => 'Member'];
$publicNav = [['', 'Home'], ['plans', 'Plans & Pricing'], ['schedule', 'Schedule'], ['login', 'Member Log in'], ['register', 'Join Now']];
?>
  <header class="gf-header">
    <div class="gf-bar">
      <a class="gf-brand" href="<?= e(url()) ?>"><span class="gf-brand-mark" aria-hidden="true">GF</span> GymFlow</a>
      <nav class="gf-nav" aria-label="Main">
<?php if ($currentUser && ($layout ?? 'public') === 'app'): ?>
        <span class="gf-user"><?= e($currentUser['name']) ?> <small style="opacity:0.8">(<?= e($roleLabels[$currentUser['role']] ?? 'Member') ?>)</small></span>
<?php elseif ($currentUser): ?>
        <a href="<?= e(role_home($currentUser['role'])) ?>" style="font-weight:700">Go to Dashboard</a>
<?php else: foreach ($publicNav as [$href, $label]):
    $isBtn = $href === 'register';
    $active = !$isBtn && ('/' . $href === $path || ($href === '' && $path === '/'));
?>
        <a class="<?= $isBtn ? 'btn btn-accent btn-sm' : ($active ? 'is-active' : '') ?>" href="<?= e(url($href)) ?>"><?= e($label) ?></a>
<?php endforeach; endif; ?>
<?php if ($currentUser): ?>
        <form method="post" action="<?= e(url('logout')) ?>" style="display:inline;margin:0;">
          <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
          <button class="btn btn-accent btn-sm" type="submit">Log out</button>
        </form>
<?php endif; ?>
      </nav>
    </div>
  </header>
