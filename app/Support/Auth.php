<?php

namespace App\Support;

class Auth
{
    private const DELETE_ROLES = ['manager', 'administrator'];

    public static function user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    // Redirige vers /login si personne n'est connecté
    public static function requireLogin(): array
    {
        $user = self::user();
        if ($user === null) {
            Flash::set('error', 'Veuillez vous connecter.');
            header('Location: /login');
            exit;
        }
        return $user;
    }

    public static function canDelete(): bool
    {
        $user = self::user();
        return $user !== null && in_array($user['role'], self::DELETE_ROLES, true);
    }
}