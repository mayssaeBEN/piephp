<?php

declare(strict_types=1);

use Model\UserModel;

class UserController extends Core\Controller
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

                if (!is_string($email) || !is_string($password)) {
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
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('/user/login');
        }

        $this->render('show', [
            'email' => (string) ($_SESSION['user_email'] ?? ''),
            'csrfToken' => $this->csrfToken(),
        ]);
    }

    public function logoutAction(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            http_response_code(405);
            echo 'Méthode non autorisée';
            return;
        }

        if (!$this->hasValidCsrfToken()) {
            http_response_code(403);
            echo 'Formulaire invalide';
            return;
        }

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
        session_destroy();
        $this->redirect('/user/login');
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

    private function redirect(string $path): void
    {
        header('Location: ' . BASE_URI . $path);
        exit;
    }
}
