<?php
declare(strict_types=1);

/** Cron entry point for Student B's automatic subscription lifecycle:  php bin/sync-subscriptions.php */
define('GF_ROOT', dirname(__DIR__));
spl_autoload_register(static function (string $c): void {
    if (strncmp($c, 'GymFlow\\', 8) === 0 && is_file($f = GF_ROOT . '/app/' . str_replace('\\', '/', substr($c, 8)) . '.php')) {
        require $f;
    }
});
require GF_ROOT . '/app/Core/helpers.php';
\GymFlow\Core\Env::load(GF_ROOT . '/.env');
date_default_timezone_set((string) \GymFlow\Core\Env::get('APP_TIMEZONE', 'UTC'));
$r = (new \GymFlow\Models\SubscriptionModel())->syncLifecycle();
echo sprintf("[%s] unfrozen=%d expired=%d expiring=%d\n", date('c'), $r['unfrozen'], $r['expired'], $r['expiring']);
