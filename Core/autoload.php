<?php

declare(strict_types=1);

spl_autoload_register(static function (string $class): void {
    $classPath = str_replace('\\', DIRECTORY_SEPARATOR, $class);
    $projectRoot = dirname(__DIR__);

    if (str_starts_with($class, 'Core\\')) {
        $file = $projectRoot . DIRECTORY_SEPARATOR . $classPath . '.php';
    } else {
        $file = $projectRoot . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR
            . $classPath . '.php';
    }

    if (is_file($file)) {
        require_once $file;
    }
});
