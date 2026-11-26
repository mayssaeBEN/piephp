<?php

declare(strict_types=1);

namespace Core;

class Router
{
    /** @var array<string, array{controller: string, action: string}> */
    private static array $routes = [];

    /**
     * Register a static route.
     *
     * Example: Router::connect('/user/add', [
     *     'controller' => 'UserController',
     *     'action' => 'add',
     * ]);
     *
     * @param array{controller: string, action: string} $route
     */
    public static function connect(string $url, array $route): void
    {
        if (empty($route['controller']) || empty($route['action'])) {
            throw new \InvalidArgumentException(
                'A route must define a controller and an action.'
            );
        }

        self::$routes[self::normalizePath($url)] = [
            'controller' => $route['controller'],
            'action' => $route['action'],
        ];
    }

    /**
     * Resolve a URL into a controller and action.
     *
     * Registered routes take precedence. Otherwise, /user/add resolves to
     * UserController::addAction. The c and a query parameters are also
     * supported (for example, ?c=user&a=add).
     *
     * @return array{controller: string, action: string}
     */
    public static function get(string $url): array
    {
        $parts = parse_url($url);
        $path = self::normalizePath($parts['path'] ?? '/');

        if (isset(self::$routes[$path])) {
            return self::$routes[$path];
        }

        $segments = array_values(array_filter(explode('/', trim($path, '/'))));
        $controller = $segments[0] ?? 'app';
        $action = $segments[1] ?? 'index';

        if (isset($parts['query'])) {
            parse_str($parts['query'], $query);
            $controller = is_string($query['c'] ?? null)
                ? $query['c']
                : $controller;
            $action = is_string($query['a'] ?? null)
                ? $query['a']
                : $action;
        }

        return [
            'controller' => self::controllerClass($controller),
            'action' => $action,
        ];
    }

    private static function normalizePath(string $url): string
    {
        $path = parse_url($url, PHP_URL_PATH);
        $path = is_string($path) && $path !== '' ? $path : '/';
        $baseUri = defined('BASE_URI') ? rtrim(BASE_URI, '/') : '';

        if ($baseUri !== '' && str_starts_with($path, $baseUri . '/')) {
            $path = substr($path, strlen($baseUri));
        } elseif ($baseUri !== '' && $path === $baseUri) {
            $path = '/';
        }

        if ($path === '/index.php') {
            $path = '/';
        }

        $path = '/' . trim($path, '/');

        return $path === '/' ? '/' : rtrim($path, '/');
    }

    private static function controllerClass(string $controller): string
    {
        $controller = trim($controller);
        if ($controller === '' || strtolower($controller) === 'app') {
            return 'Controller\\AppController';
        }

        if (str_contains($controller, '\\')) {
            return $controller;
        }

        $controllerName = str_ends_with($controller, 'Controller')
            ? $controller
            : ucfirst($controller) . 'Controller';

        return 'Controller\\' . $controllerName;
    }
}
