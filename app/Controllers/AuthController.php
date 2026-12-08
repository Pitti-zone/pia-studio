<?php

namespace App\Controllers;

use App\Support\Csrf;

class AuthController
{
    public function showLogin(): void
    {
        if (isset($_SESSION['user'])) {
            header('Location: ' . $this->homeFor($_SESSION['user']));
            exit;
        }
        require dirname(__DIR__) . '/Views/login.php';
    }

    public function login(): void
    {
        Csrf::check();

        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($email === '' || $password === '') {
            $_SESSION['error'] = 'Veuillez remplir tous les champs.';
            header('Location: /login');
            exit;
        }

        $db = require dirname(__DIR__, 2) . '/config/database.php';

        $stmt = $db->prepare(
            'SELECT id, name, email, password, role
             FROM users
             WHERE email = ?
             LIMIT 1'
        );
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password'])) {
            $_SESSION['error'] = 'Email ou mot de passe incorrect.';
            header('Location: /login');
            exit;
        }

        session_regenerate_id(true);
        unset($_SESSION['csrf_token']);
        unset($user['password']);

        $_SESSION['user'] = $user;

        header('Location: ' . $this->homeFor($user));
        exit;
    }

    public function logout(): void
    {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();

            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }

        session_destroy();

        header('Location: /login');
        exit;
    }

    // Page d'accueil selon le rôle
    private function homeFor(array $user): string
    {
        return in_array($user['role'], ['manager', 'administrator'], true) ? '/dashboard' : '/clients';
    }
}