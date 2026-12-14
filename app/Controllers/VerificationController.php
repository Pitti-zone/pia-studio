<?php

namespace App\Controllers;

use App\Models\EmailVerification;
use App\Support\AccountMail;
use App\Support\Audit;
use App\Support\Auth;
use App\Support\Csrf;
use App\Support\Flash;
use App\Support\View;
use Flight;

/**
 * Vérification de l'adresse e-mail.
 * Règle : tant que l'adresse n'est pas vérifiée, le compte peut se connecter
 * mais n'accède qu'à cette page, à son profil et à la déconnexion (voir Access::check).
 */
class VerificationController
{
    private function verifications(): EmailVerification
    {
        return new EmailVerification(Flight::db());
    }

    // GET /email/a-verifier
    public function notice(): void
    {
        $user = Auth::requireLogin();

        if (!empty($user['email_verified_at'])) {
            Flight::redirect('/clients');
            return;
        }

        View::render('email/notice', ['title' => 'Vérifiez votre adresse', 'email' => $user['email']]);
    }

    // POST /email/renvoyer
    public function resend(): void
    {
        $user = Auth::requireLogin();
        Csrf::check();

        if (!empty($user['email_verified_at'])) {
            Flight::redirect('/clients');
            return;
        }

        if ($this->verifications()->tooManyRequests((int) $user['id'])) {
            Flash::set('error', 'Trop de demandes. Réessayez dans une heure.');
        } else {
            AccountMail::verification((int) $user['id'], $user['name'], $user['email']);
            Flash::set('success', 'Un nouveau lien a été envoyé à ' . $user['email'] . '.');
        }

        Flight::redirect('/email/a-verifier');
    }

    // GET /email/verifier/@token (accessible même sans être connecté)
    public function verify(string $token): void
    {
        $verifications = $this->verifications();
        $verification = $verifications->findValid($token);

        if ($verification === null) {
            View::render('email/invalid', [
                'title' => 'Lien expiré',
                'message' => 'Ce lien n’est plus valable : il a expiré ou a déjà été utilisé.',
            ], 410);
            return;
        }

        $isChange = mb_strtolower($verification['email']) !== mb_strtolower($verification['current_email']);

        // Changement d'adresse : la nouvelle adresse a pu être prise entre-temps
        if ($isChange && $verifications->emailTaken($verification['email'], (int) $verification['user_id'])) {
            View::render('email/invalid', [
                'title' => 'Adresse déjà utilisée',
                'message' => 'Cette adresse est déjà utilisée par un autre compte. Votre ancienne adresse reste active.',
            ], 409);
            return;
        }

        $verifications->confirm($verification);

        Audit::log(
            $isChange ? 'email.changed' : 'email.verified',
            'user',
            (int) $verification['user_id'],
            $isChange ? ['ancienne' => $verification['current_email'], 'nouvelle' => $verification['email']] : ['email' => $verification['email']],
            (int) $verification['user_id']
        );

        // Même personne connectée dans ce navigateur : on met la session à jour
        $user = Auth::user();
        if ($user !== null && (int) $user['id'] === (int) $verification['user_id']) {
            $_SESSION['user']['email'] = $verification['email'];
            $_SESSION['user']['email_verified_at'] = date('Y-m-d H:i:s');
            Flash::set('success', $isChange ? 'Nouvelle adresse confirmée.' : 'Adresse vérifiée, bienvenue !');
            Flight::redirect($isChange ? '/profil' : '/clients');
            return;
        }

        Flash::set('success', $isChange ? 'Nouvelle adresse confirmée. Vous pouvez vous connecter avec.' : 'Adresse vérifiée. Vous pouvez vous connecter.');
        Flight::redirect('/login');
    }
}
