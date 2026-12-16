<?php ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?></title>
  <link rel="stylesheet" href="<?= e(asset('css/gymflow.css')) ?>">
  <script>
    window.GF_BASE = <?= json_encode(url('/'), JSON_UNESCAPED_SLASHES) ?>;
    window.GF_SESSION = <?= json_encode($currentUser, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    window.GF_CSRF = <?= json_encode($csrfToken) ?>;
  </script>
</head>
