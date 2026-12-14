<?php

namespace App\Controllers;

use App\Models\PasswordReset;
use App\Support\Audit;
use App\Support\Csrf;
use App\Support\Flash;
use App\Support\Mailer;
use App\Support\View;
use Flight;

class PasswordController
{
    // Message affiché après une demande, que le compte existe ou non
    private const SENT_MESSAGE = 'Si un compte existe avec cette adresse, un lien de réinitialisation vient d’être envoyé. Il est valable 30 minutes.';

    private function resets(): PasswordReset
    {
        return new PasswordReset(Flight::db());
    }

    // GET /mot-de-passe-oublie
    public function showForgot(): void
    {
        View::render('password/forgot', ['title' => 'Mot de passe oublié', 'email' => '', 'error' => null]);
    }

    // POST /mot-de-passe-oublie
    public function sendLink(): void
    {
        Csrf::check();

        $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'inconnue';

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            View::render('password/forgot', [
                'title' => 'Mot de passe oublié', 'email' => $email,
                'error' => 'Adresse email invalide.',
            ], 422);
            return;
        }

        $resets = $this->resets();

        // Limite : même réponse pour une adresse connue ou inconnue
        if ($resets->tooManyRequests($email, $ip)) {
            View::render('password/forgot', [
                'title' => 'Mot de passe oublié', 'email' => $email,
                'error' => 'Trop de demandes. Réessayez dans ' . PasswordReset::WINDOW . ' minutes.',
            ], 429);
            return;
        }

        $user = $resets->findUser($email);
        $token = $resets->create($email, $ip, $user);

        
        // Journal : on note l'adresse demandée (jamais le jeton)
        Audit::log('password.reset_request', 'user', $user['id'] ?? null, ['email' => $email, 'compte_existant' => $user ? 'oui' : 'non']);

        if ($token !== null) {
            $link = Mailer::baseUrl() . '/reinitialiser/' . $token;
            Mailer::send(
                $user['email'],
                'Réinitialisation de votre mot de passe Pia Studio',
                "Bonjour {$user['name']},\n\n"
                . "Pour choisir un nouveau mot de passe, ouvrez ce lien :\n{$link}\n\n"
                . 'Il est valable ' . PasswordReset::LIFETIME . " minutes et ne fonctionne qu'une seule fois.\n"
                . "Si vous n'êtes pas à l'origine de cette demande, ignorez ce message."
            );
        }

        Flash::set('success', self::SENT_MESSAGE);
        Flight::redirect('/login');
    }

    // GET /reinitialiser/@token
    public function showReset(string $token): void
    {
        $reset = $this->resets()->findValid($token);

        View::render('password/reset', [
            'title' => 'Nouveau mot de passe',
            'token' => $token,
            'valid' => $reset !== null,
            'errors' => [],
        ], $reset ? 200 : 410);
    }

    // POST /reinitialiser/@token
    public function reset(string $token): void
    {
        Csrf::check();

        $resets = $this->resets();
        $reset = $resets->findValid($token);

        if ($reset === null) {
            View::render('password/reset', [
                'title' => 'Nouveau mot de passe', 'token' => $token, 'valid' => false, 'errors' => [],
            ], 410);
            return;
        }

        $password = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['password_confirm'] ?? '');

        $errors = [];
        if (mb_strlen($password) < 8) {
            $errors['password'] = 'Le mot de passe doit contenir au moins 8 caractères.';
        } elseif ($password !== $confirm) {
            $errors['password_confirm'] = 'Les deux mots de passe ne sont pas identiques.';
        }

        if ($errors) {
            View::render('password/reset', [
                'title' => 'Nouveau mot de passe', 'token' => $token, 'valid' => true, 'errors' => $errors,
            ], 422);
            return;
        }

        $resets->resetPassword($reset, $password);

                Audit::log('password.reset_done', 'user', (int) $reset['user_id'], [], (int) $reset['user_id']);

        Flash::set('success', 'Mot de passe modifié. Vous pouvez vous connecter.');
        Flight::redirect('/login');
    }
}