<?php

declare(strict_types=1);

define(
    'BASE_URI',
    str_replace('\\', '/', substr(__DIR__, strlen($_SERVER['DOCUMENT_ROOT'] ?? '')))
);

require_once __DIR__ . '/Core/autoload.php';

$app = new Core\Core();
$app->run();
