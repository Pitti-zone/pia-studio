<?php

namespace App\Support;

class View
{
    public static function render(string $view, array $data = [], int $status = 200): void
    {
        \Flight::response()->status($status);
        http_response_code($status);

        $viewsDir = dirname(__DIR__) . '/Views';

        // Contenu de la page
        extract($data);
        ob_start();
        require $viewsDir . '/' . $view . '.php';
        $content = ob_get_clean();

        // Layout : menu et messages
        $title = $data['title'] ?? 'Pia Studio';
        $flash = Flash::pull();
        $user = Auth::user();
        require $viewsDir . '/layout.php';
    }

    // Échappe un texte pour l'afficher dans du HTML
    public static function e(?string $value): string
    {
        return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
    }
}