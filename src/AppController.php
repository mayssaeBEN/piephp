<?php

declare(strict_types=1);

class AppController
{
    public function indexAction(): void
    {
        echo '<!doctype html>';
        echo '<html lang="fr">';
        echo '<head><meta charset="UTF-8"><title>PiePHP</title></head>';
        echo '<body><main><h1>PiePHP fonctionne !</h1>';
        echo '<p>Le routeur a appelé AppController::indexAction().</p>';
        echo '</main></body></html>';
    }
}
