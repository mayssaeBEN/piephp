<?php

declare(strict_types=1);

class UserController extends Core\Controller
{
    public function indexAction(): void
    {
        $this->render('index');
    }

    public function registerAction(): void
    {
        $message = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $message = 'L’inscription sera disponible après la connexion à la base de données.';
        }

        $this->render('register', ['message' => $message]);
    }

    public function loginAction(): void
    {
        $message = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $message = 'La connexion sera disponible après la création du modèle utilisateur.';
        }

        $this->render('login', ['message' => $message]);
    }

    public function showAction(): void
    {
        $this->render('show');
    }
}
