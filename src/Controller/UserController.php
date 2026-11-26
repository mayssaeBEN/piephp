<?php

declare(strict_types=1);

namespace Controller;

use Core\Controller as BaseController;
use Model\UserModel;

class UserController extends BaseController
{
    public function indexAction(): void
    {
        $this->render('index', [
            'isLoggedIn' => isset($_SESSION['user_id']),
        ]);
    }

    public function registerAction(): void
    {
        $message = null;

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            if (!$this->hasValidCsrfToken()) {
                http_response_code(403);
                $message = 'Le formulaire a expiré. Recharge la page puis réessaie.';
            } else {
                $email = $this->request->getPost('email');
                $password = $this->request->getPostRaw('password');

                if (!is_string($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $message = 'Entre une adresse e-mail valide.';
                } elseif (!is_string($password) || strlen($password) < 8) {
                    $message = 'Le mot de passe doit contenir au moins 8 caractères.';
                } elseif (strlen($password) > 72 || str_contains($password, "\0")) {
                    $message = 'Le mot de passe ne doit pas dépasser 72 octets ni contenir de caractère nul.';
                } else {
                    try {
                        $users = new UserModel();
                        $userId = $users->create(
                            strtolower($email),
                            password_hash($password, PASSWORD_DEFAULT)
                        );
                        $this->startUserSession($userId, strtolower($email));
                        $this->redirect('/user/show');
                    } catch (\PDOException $exception) {
                        $message = $exception->getCode() === '23000'
                            ? 'Cette adresse e-mail possède déjà un compte.'
                            : 'Connexion à la base impossible. Vérifie sa configuration.';
                    }
                }
            }
        }

        $this->render('register', [
            'message' => $message,
            'csrfToken' => $this->csrfToken(),
        ]);
    }

    public function loginAction(): void
    {
        $message = null;

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            if (!$this->hasValidCsrfToken()) {
                http_response_code(403);
                $message = 'Le formulaire a expiré. Recharge la page puis réessaie.';
            } else {
                $email = $this->request->getPost('email');
                $password = $this->request->getPostRaw('password');

                if (
                    !is_string($email)
                    || !is_string($password)
                    || strlen($password) > 72
                    || str_contains($password, "\0")
                ) {
                    $message = 'Adresse e-mail ou mot de passe incorrect.';
                } else {
                    try {
                        $user = (new UserModel())->findByEmail(strtolower($email));

                        if ($user === null || !password_verify($password, $user['password'])) {
                            $message = 'Adresse e-mail ou mot de passe incorrect.';
                        } else {
                            $this->startUserSession((int) $user['id'], $user['email']);
                            $this->redirect('/user/show');
                        }
                    } catch (\PDOException $exception) {
                        $message = 'Connexion à la base impossible. Vérifie sa configuration.';
                    }
                }
            }
        }

        $this->render('login', [
            'message' => $message,
            'csrfToken' => $this->csrfToken(),
        ]);
    }

    public function showAction(): void
    {
        $userId = $this->requireUserId();
        $message = null;
        $email = null;

        try {
            $user = $this->readCurrentUser(new UserModel(), $userId);
            $email = $user['email'];
            $_SESSION['user_email'] = $email;
        } catch (\PDOException $exception) {
            http_response_code(503);
            $message = 'Le compte est temporairement indisponible. Réessaie plus tard.';
        }

        $this->render('show', [
            'email' => $email,
            'message' => $message,
            'csrfToken' => $this->csrfToken(),
        ]);
    }

    public function editAction(): void
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        if (!in_array($method, ['GET', 'POST'], true)) {
            header('Allow: GET, POST');
            http_response_code(405);
            echo 'Méthode non autorisée';
            return;
        }

        $userId = $this->requireUserId();
        $message = null;
        $email = (string) ($_SESSION['user_email'] ?? '');

        try {
            $users = new UserModel();
            $user = $this->readCurrentUser($users, $userId);
            $email = $user['email'];

            if ($method === 'POST') {
                if (!$this->hasValidCsrfToken()) {
                    http_response_code(403);
                    $message = 'Le formulaire a expiré. Recharge la page puis réessaie.';
                } else {
                    $submittedEmail = $this->request->getPost('email');
                    $email = is_string($submittedEmail) ? strtolower(trim($submittedEmail)) : '';

                    if (strlen($email) > 255 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        http_response_code(422);
                        $message = 'Entre une adresse e-mail valide.';
                    } elseif (!$users->update($userId, ['email' => $email])) {
                        http_response_code(503);
                        $message = 'Modification impossible. Réessaie plus tard.';
                    } else {
                        $_SESSION['user_email'] = $email;
                        $this->redirect('/user/show', 303);
                    }
                }
            }
        } catch (\PDOException $exception) {
            $duplicateEmail = $exception->getCode() === '23000';
            http_response_code($duplicateEmail ? 409 : 503);
            $message = $duplicateEmail
                ? 'Cette adresse e-mail possède déjà un compte.'
                : 'Le compte est temporairement indisponible. Réessaie plus tard.';
        }

        $this->render('edit', [
            'email' => $email,
            'message' => $message,
            'csrfToken' => $this->csrfToken(),
        ]);
    }

    public function deleteAction(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            header('Allow: POST');
            http_response_code(405);
            echo 'Méthode non autorisée';
            return;
        }

        $userId = $this->requireUserId();
        if (!$this->hasValidCsrfToken()) {
            http_response_code(403);
            echo 'Formulaire invalide';
            return;
        }

        if ($this->request->getPost('confirm_delete') !== '1') {
            http_response_code(422);
            echo 'Confirme la suppression de ton compte.';
            return;
        }

        try {
            $users = new UserModel();
            $this->readCurrentUser($users, $userId);

            if (!$users->delete($userId)) {
                http_response_code(503);
                echo 'Suppression impossible. Réessaie plus tard.';
                return;
            }
        } catch (\PDOException $exception) {
            http_response_code(503);
            echo 'Suppression impossible. Réessaie plus tard.';
            return;
        }

        $this->clearUserSession();
        $this->redirect('/user/login', 303);
    }

    public function logoutAction(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            header('Allow: POST');
            http_response_code(405);
            echo 'Méthode non autorisée';
            return;
        }

        if (!$this->hasValidCsrfToken()) {
            http_response_code(403);
            echo 'Formulaire invalide';
            return;
        }

        $this->clearUserSession();
        $this->redirect('/user/login');
    }

    private function requireUserId(): int
    {
        $userId = filter_var(
            $_SESSION['user_id'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if ($userId === false) {
            $this->clearUserSession();
            $this->redirect('/user/login');
        }

        return $userId;
    }

    private function readCurrentUser(UserModel $users, int $userId): array
    {
        $user = $users->read($userId);
        if ($user === null) {
            $this->clearUserSession();
            $this->redirect('/user/login');
        }

        return $user;
    }

    private function clearUserSession(): void
    {
        $_SESSION = [];
        $cookie = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => $cookie['path'],
            'domain' => $cookie['domain'],
            'secure' => $cookie['secure'],
            'httponly' => $cookie['httponly'],
            'samesite' => $cookie['samesite'] ?? 'Lax',
        ]);

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }

    private function csrfToken(): string
    {
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }

    private function hasValidCsrfToken(): bool
    {
        $token = $this->request->getPost('csrf_token');

        return is_string($token)
            && isset($_SESSION['csrf_token'])
            && hash_equals($_SESSION['csrf_token'], $token);
    }

    private function startUserSession(int $userId, string $email): void
    {
        session_regenerate_id(true);
        unset($_SESSION['csrf_token']);
        $_SESSION['user_id'] = $userId;
        $_SESSION['user_email'] = $email;
    }

    private function redirect(string $path, int $status = 302): void
    {
        header('Location: ' . BASE_URI . $path, true, $status);
        exit;
    }
}
