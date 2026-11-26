<?php

declare(strict_types=1);

namespace Core;

class Controller
{
    protected Request $request;

    public function __construct()
    {
        $this->request = new Request();
    }

    protected function render(string $view, array $scope = []): void
    {
        $controller = (new \ReflectionClass($this))->getShortName();
        $controller = str_replace('Controller', '', $controller);
        $viewPath = dirname(__DIR__) . '/src/View/' . $controller . '/' . $view . '.php';

        if (!is_file($viewPath)) {
            http_response_code(404);
            echo '404 - Vue introuvable';
            return;
        }

        extract($scope);

        ob_start();
        include $viewPath;
        $view = ob_get_clean();

        include dirname(__DIR__) . '/src/View/index.php';
    }
}
