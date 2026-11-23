<?php

declare(strict_types=1);

use Core\Router;

Router::connect('/', [
    'controller' => 'AppController',
    'action' => 'index',
]);
