<?php

namespace App\Controllers;

use App\Models\Preference;
use App\Support\AccountMail;
use App\Support\Csrf;
use App\Support\Audit;
use App\Support\Flash;
use App\Support\View;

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

        $db = \Flight::db(); // même connexion que le reste de l'application

        $stmt = $db->prepare(
            'SELECT id, name, email, password, role, email_verified_at
             FROM users
             WHERE LOWER(email) = LOWER(?)
             LIMIT 1'
        );
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password'])) {

            // Journal : connexion échouée (on note l'adresse tentée, jamais le mot de passe)
            Audit::log('login.failed', 'user', $user['id'] ?? null, ['email' => $email]);
            $_SESSION['error'] = 'Email ou mot de passe incorrect.';
            header('Location: /login');
            exit;
        }

        session_regenerate_id(true);
        unset($_SESSION['csrf_token']);
        unset($user['password']);

        $_SESSION['user'] = $user;
        // Préférences (langue, notifications) : enregistrées en base, rechargées à chaque connexion
        $_SESSION['prefs'] = (new Preference($db))->get((int) $user['id']);
        Flash::set('success', 'Bienvenue ' . $user['name'] . ', vous êtes connecté.');

        header('Location: ' . $this->homeFor($user));
        exit;
    }

        // GET /inscription
    public function showRegister(): void
    {
        if (isset($_SESSION['user'])) {
            header('Location: ' . $this->homeFor($_SESSION['user']));
            exit;
        }
        View::render('register', ['title' => 'Inscription', 'old' => [], 'errors' => []]);
    }

    // POST /inscription
    public function register(): void
    {
        Csrf::check();

        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm = $_POST['password_confirm'] ?? '';

        $db = \Flight::db(); // même connexion que le reste de l'application

        // Validation côté serveur
        $errors = [];
        if ($name === '') {
            $errors['name'] = 'Le nom est obligatoire.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Adresse email invalide.';
        } else {
            $stmt = $db->prepare('SELECT COUNT(*) FROM users WHERE LOWER(email) = LOWER(?)');
            $stmt->execute([$email]);
            if ((int) $stmt->fetchColumn() > 0) {
                $errors['email'] = 'Un compte existe déjà avec cet email.';
            }
        }
        if (mb_strlen($password) < 8) {
            $errors['password'] = 'Le mot de passe doit contenir au moins 8 caractères.';
        } elseif ($password !== $confirm) {
            $errors['password_confirm'] = 'Les deux mots de passe ne sont pas identiques.';
        }

        if ($errors) {
            View::render('register', [
                'title' => 'Inscription',
                'old' => ['name' => $name, 'email' => $email], // jamais le mot de passe
                'errors' => $errors,
            ], 422);
            return;
        }

        // Mot de passe haché, rôle user par défaut
        $stmt = $db->prepare('INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)');
        $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), 'user']);

        // Adresse pas encore vérifiée : on envoie le lien de vérification
        AccountMail::verification((int) $db->lastInsertId(), $name, $email);

        Flash::set('success', 'Compte créé. Un lien de vérification a été envoyé à ' . $email . '. Vous pouvez vous connecter.');
        header('Location: /login');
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

        // Nouvelle session vide, juste pour afficher le message sur la page de connexion
        session_start();
        session_regenerate_id(true);
        Flash::set('success', 'Vous êtes déconnecté.');

        header('Location: /login');
        exit;
    }

    // Page d'accueil selon le rôle
    private function homeFor(array $user): string
    {
        return in_array($user['role'], ['manager', 'administrator'], true) ? '/dashboard' : '/clients';
    }
}