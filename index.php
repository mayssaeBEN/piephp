<?php

declare(strict_types=1);

require_once __DIR__ . '/Core/config.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => BASE_URI !== '' ? BASE_URI : '/',
        'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

require_once __DIR__ . '/Core/autoload.php';

$app = new Core\Core();
$app->run();
