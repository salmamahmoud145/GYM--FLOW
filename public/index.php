<?php
declare(strict_types=1);



define('GF_ROOT', dirname(__DIR__));

spl_autoload_register(static function (string $class): void {
    $prefix = 'GymFlow\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }
    $file = GF_ROOT . '/app/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

require GF_ROOT . '/app/Core/helpers.php';

use GymFlow\Core\Env;
use GymFlow\Core\Request;
use GymFlow\Core\Router;
use GymFlow\Core\Session;
use GymFlow\Core\Response;

Env::load(GF_ROOT . '/.env');
date_default_timezone_set((string) Env::get('APP_TIMEZONE', 'UTC'));

$debug = filter_var(Env::get('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOLEAN);
ini_set('display_errors', '0');

set_exception_handler(static function (Throwable $e) use ($debug): void {
    error_log('[GymFlow] ' . get_class($e) . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    $isApi = str_starts_with(Request::capture()->path(), '/api/');
    $message = $debug ? $e->getMessage() : 'Something went wrong on our side. Please try again.';
    if ($isApi) {
        Response::json(['ok' => false, 'error' => $message], 500);
    }
    http_response_code(500);
    echo \GymFlow\Core\View::render('errors/500', ['pageTitle' => 'Server error — GymFlow', 'message' => $message], 'public');
});

Session::start();

// Optional lazy lifecycle for hosts without cron (LIFECYCLE_ON_REQUEST=true): at most once per 10 minutes.
if (filter_var(Env::get('LIFECYCLE_ON_REQUEST', 'false'), FILTER_VALIDATE_BOOLEAN)) {
    $flag = sys_get_temp_dir() . '/gymflow_lifecycle.flag';
    if (!is_file($flag) || time() - (int) filemtime($flag) > 600) {
        @touch($flag);
        (new \GymFlow\Models\SubscriptionModel())->syncLifecycle();
    }
}

$router = new Router();
require GF_ROOT . '/routes/web.php';
$router->dispatch(Request::capture());

