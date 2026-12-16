<?php

$layout = 'public';
\GymFlow\Core\View::partial('layouts/partials/head', get_defined_vars());
?>
<body data-layout="public">
<?php \GymFlow\Core\View::partial('layouts/partials/header', get_defined_vars()); ?>
<?php if ($flashError): ?><div class="alert alert-bad" role="alert" style="max-width:720px;margin:16px auto;"><?= e($flashError) ?></div><?php endif; ?>
<?= $content ?>
<?php \GymFlow\Core\View::partial('layouts/partials/footer', get_defined_vars()); ?>
</body>
</html>
