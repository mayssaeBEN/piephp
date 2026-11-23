<?php

declare(strict_types=1);

namespace Core;

class Core
{
    public function run(): void
    {
        require_once dirname(__DIR__) . '/src/routes.php';

        $url = $_SERVER['REQUEST_URI'] ?? '/';
        $route = Router::get($url);
        $controllerClass = $route['controller'];
        $actionMethod = $route['action'] . 'Action';

        if (!class_exists($controllerClass)) {
            $this->notFound();
            return;
        }

        $controller = new $controllerClass();
        if (!is_callable([$controller, $actionMethod])) {
            $this->notFound();
            return;
        }

        $controller->{$actionMethod}();
    }

    private function notFound(): void
    {
        http_response_code(404);
        echo '404 - Page introuvable';
    }
}
