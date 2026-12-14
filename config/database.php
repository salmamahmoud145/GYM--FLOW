<?php
declare(strict_types=1);

use GymFlow\Core\Env;


return [
    'host' => (string) Env::get('DB_HOST', '127.0.0.1'),
    'port' => (string) Env::get('DB_PORT', '3306'),
    'name' => (string) Env::get('DB_NAME', 'gymflow'),
    'user' => (string) Env::get('DB_USER', 'root'),
    'pass' => (string) Env::get('DB_PASS', ''),
    'charset' => 'utf8mb4',
];

