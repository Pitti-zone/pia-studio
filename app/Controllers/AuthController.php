<?php

namespace App\Controllers;

class AuthController
{
    public function showLogin(): void
    {
        if (isset($_SESSION['user'])) {
            header('Location: /dashboard');
            exit;
        }
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        require dirname(__DIR__) . '/Views/login.php';
    }

    public function login(): void
    {
        \App\Support\Csrf::check();
        $token = $_POST['csrf_token'] ?? '';
        if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
            $_SESSION['error'] = 'Session expirée, veuillez réessayer.';
            header('Location: /login');
            exit;
        }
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

        header('Location: /dashboard');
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
}
