<?php

namespace App\Controllers;

use App\Models\User;
use App\Support\Auth;
use App\Support\Csrf;
use App\Support\Flash;
use App\Support\View;
use Flight;

class ProfileController
{
    private function users(): User
    {
        return new User(Flight::db());
    }

    // Utilisateur connecté, relu en base (et déconnexion propre s'il n'existe plus)
    private function currentUser(): array
    {
        $session = Auth::requireLogin();
        $user = $this->users()->find((int) $session['id']);

        if ($user === null) {
            $_SESSION = [];
            Flash::set('error', 'Votre compte n’existe plus, veuillez vous reconnecter.');
            Flight::redirect('/login');
            exit;
        }

        return $user;
    }

    // GET /profil
    public function show(): void
    {
        $user = $this->currentUser();
        $this->render(['name' => $user['name'], 'email' => $user['email']], $user['role'], [], []);
    }

    // POST /profil : nom et email. Seuls ces deux champs sont lus :
    // un champ « role » ajouté à la main dans la requête est ignoré.
    public function update(): void
    {
        $user = $this->currentUser();
        Csrf::check();

        $data = [
            'name' => trim((string) ($_POST['name'] ?? '')),
            'email' => trim((string) ($_POST['email'] ?? '')),
        ];

        $errors = [];
        if ($data['name'] === '') {
            $errors['name'] = 'Le nom est obligatoire.';
        } elseif (mb_strlen($data['name']) > 100) {
            $errors['name'] = 'Le nom ne doit pas dépasser 100 caractères.';
        }
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Adresse email invalide.';
        } elseif ($this->users()->emailTaken($data['email'], (int) $user['id'])) {
            $errors['email'] = 'Un autre compte utilise déjà cet email.';
        }

        if ($errors) {
            $this->render($data, $user['role'], $errors, [], 422);
            return;
        }

        $this->users()->updateProfile((int) $user['id'], $data['name'], $data['email']);

        // La session garde le nom affiché dans le menu : on la met à jour (sans toucher au rôle)
        $_SESSION['user']['name'] = $data['name'];
        $_SESSION['user']['email'] = $data['email'];

        Flash::set('success', 'Profil mis à jour.');
        Flight::redirect('/profil');
    }

    // POST /profil/mot-de-passe : l'ancien mot de passe est obligatoire
    public function updatePassword(): void
    {
        $user = $this->currentUser();
        Csrf::check();

        $current = (string) ($_POST['current_password'] ?? '');
        $new = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['new_password_confirm'] ?? '');

        $errors = [];
        if (!password_verify($current, $user['password'])) {
            $errors['current_password'] = 'Le mot de passe actuel est incorrect.';
        }
        if (mb_strlen($new) < 8) {
            $errors['new_password'] = 'Le nouveau mot de passe doit contenir au moins 8 caractères.';
        } elseif ($new !== $confirm) {
            $errors['new_password_confirm'] = 'Les deux mots de passe ne sont pas identiques.';
        }

        if ($errors) {
            $this->render(['name' => $user['name'], 'email' => $user['email']], $user['role'], [], $errors, 422);
            return;
        }

        $this->users()->updatePassword((int) $user['id'], $new);
        session_regenerate_id(true);

        Flash::set('success', 'Mot de passe modifié.');
        Flight::redirect('/profil');
    }

    private function render(array $profile, string $role, array $errors, array $passwordErrors, int $status = 200): void
    {
        View::render('profil', [
            'title' => 'Mon profil',
            'profile' => $profile,
            'role' => $role,
            'errors' => $errors,
            'passwordErrors' => $passwordErrors,
        ], $status);
    }
}
