<?php

namespace App\Support;

/**
 * Protection contre le double envoi, côté serveur.
 * Chaque affichage d'un formulaire de création reçoit un jeton à usage unique.
 * Au premier envoi le jeton est consommé : un deuxième envoi du même
 * formulaire (double clic, touche F5 sur la page POST…) est refusé.
 */
class FormToken
{
    private const MAX_TOKENS = 20; // on garde seulement les derniers formulaires ouverts

    /** Champ caché à placer dans le formulaire, à côté de Csrf::field(). */
    public static function field(): string
    {
        $token = bin2hex(random_bytes(16));
        $_SESSION['form_tokens'][$token] = time();

        // On ne garde pas des jetons à l'infini (onglets jamais envoyés)
        if (count($_SESSION['form_tokens']) > self::MAX_TOKENS) {
            array_shift($_SESSION['form_tokens']);
        }

        return '<input type="hidden" name="form_token" value="' . $token . '">';
    }

    /** Vrai la première fois qu'un jeton est envoyé, faux ensuite. */
    public static function consume(): bool
    {
        $token = (string) ($_POST['form_token'] ?? '');

        if ($token === '' || !isset($_SESSION['form_tokens'][$token])) {
            return false;
        }

        unset($_SESSION['form_tokens'][$token]);
        return true;
    }
}
