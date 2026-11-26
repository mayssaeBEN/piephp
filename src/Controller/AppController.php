<?php

declare(strict_types=1);

namespace Controller;

use Core\Controller as BaseController;

class AppController extends BaseController
{
    public function indexAction(): void
    {
        $this->render('index');
    }
}
