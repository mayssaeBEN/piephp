<?php

declare(strict_types=1);

use Core\Router;

Router::connect('/', [
    'controller' => 'Controller\\AppController',
    'action' => 'index',
]);

Router::connect('/user', [
    'controller' => 'Controller\\UserController',
    'action' => 'index',
]);

Router::connect('/user/register', [
    'controller' => 'Controller\\UserController',
    'action' => 'register',
]);

Router::connect('/user/login', [
    'controller' => 'Controller\\UserController',
    'action' => 'login',
]);

Router::connect('/user/show', [
    'controller' => 'Controller\\UserController',
    'action' => 'show',
]);

Router::connect('/user/logout', [
    'controller' => 'Controller\\UserController',
    'action' => 'logout',
]);
