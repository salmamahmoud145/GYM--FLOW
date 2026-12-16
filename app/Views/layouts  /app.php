<?php

$layout = 'app';
\GymFlow\Core\View::partial('layouts/partials/head', get_defined_vars());
?>
<body data-layout="app" data-role="<?= e($currentUser['role'] ?? '') ?>">
<?php \GymFlow\Core\View::partial('layouts/partials/header', get_defined_vars()); ?>
  <div class="gf-shell">
<?php \GymFlow\Core\View::partial('layouts/partials/sidebar', get_defined_vars()); ?>
<?php if ($flashError): ?><div class="alert alert-bad" role="alert"><?= e($flashError) ?></div><?php endif; ?>
<?php if ($flashOk): ?><div class="alert alert-ok" role="status"><?= e($flashOk) ?></div><?php endif; ?>
<?= $content ?>
  </div>
<?php \GymFlow\Core\View::partial('layouts/partials/footer', get_defined_vars()); ?>
</body>
</html>

