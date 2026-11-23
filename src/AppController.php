<?php

declare(strict_types=1);

class AppController extends Core\Controller
{
    public function indexAction(): void
    {
        $this->render('index');
    }
}
