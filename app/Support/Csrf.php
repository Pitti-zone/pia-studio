<?php

namespace App\Support;

/**
 * Protection CSRF pour les formulaires POST.
 */
class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }

    /** Champ caché à placer dans chaque formulaire. */
    public static function field(): string
    {
        return '<input type="hidden" name="csrf_token" value="' . View::e(self::token()) . '">';
    }

    /** Arrête la requête si le jeton envoyé n'est pas le bon. */
    public static function check(): void
    {
        $sent = $_POST['csrf_token'] ?? '';

        if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $sent)) {
            http_response_code(419);
            Flash::set('error', 'Session expirée, veuillez réessayer.');
            header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? '/clients'));
            exit;
        }
    }
}
