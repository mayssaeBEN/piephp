<?php

declare(strict_types=1);

use Core\Router;

Router::connect('/', [
    'controller' => 'AppController',
    'action' => 'index',
]);

Router::connect('/user', [
    'controller' => 'UserController',
    'action' => 'index',
]);

Router::connect('/user/register', [
    'controller' => 'UserController',
    'action' => 'register',
]);

Router::connect('/user/login', [
    'controller' => 'UserController',
    'action' => 'login',
]);

Router::connect('/user/show', [
    'controller' => 'UserController',
    'action' => 'show',
]);

Router::connect('/user/logout', [
    'controller' => 'UserController',
    'action' => 'logout',
]);
