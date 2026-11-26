<?php

declare(strict_types=1);

define(
    'BASE_URI',
    str_replace(
        '\\',
        '/',
        substr(dirname(__DIR__), strlen($_SERVER['DOCUMENT_ROOT'] ?? ''))
    )
);
