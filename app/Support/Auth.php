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

        // Vrai si l'utilisateur connecté a un des rôles donnés
    public static function hasRole(string ...$roles): bool
    {
        $user = self::user();
        return $user !== null && in_array($user['role'], $roles, true);
    }

    // Exige la connexion ET un des rôles donnés, sinon page 403
    public static function requireRole(string ...$roles): array
    {
        $user = self::requireLogin();

        if (!in_array($user['role'], $roles, true)) {
            View::render('errors/403', ['title' => 'Accès refusé'], 403);
            exit;
        }

        return $user;
    }
}