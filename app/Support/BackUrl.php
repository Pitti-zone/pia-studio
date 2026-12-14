<?php

namespace App\Support;

// Retient l'adresse complète d'une liste (avec recherche, filtres, tri et page)
// pour que le lien « Retour à la liste » ramène exactement au même endroit.
class BackUrl
{
    // À appeler dans l'action qui affiche la liste
    public static function remember(string $listPath): void
    {
        $_SESSION['back_url'][$listPath] = $_SERVER['REQUEST_URI'] ?? $listPath;
    }

    // Adresse de retour : la dernière liste vue, sinon la liste sans paramètre
    public static function get(string $listPath): string
    {
        $url = $_SESSION['back_url'][$listPath] ?? $listPath;

        // Sécurité : on n'accepte qu'une adresse qui commence par la liste attendue
        return str_starts_with($url, $listPath) ? $url : $listPath;
    }
}