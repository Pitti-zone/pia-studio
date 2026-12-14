<?php

namespace App\Support;

/**
 * Envoi d'e-mails SIMULÉ : le message est écrit dans storage/mails.log
 * au lieu d'être envoyé. Ouvrir ce fichier pour récupérer les liens.
 */
class Mailer
{
    public static function send(string $to, string $subject, string $body): void
    {
        $dir = dirname(__DIR__, 2) . '/storage';
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $mail = str_repeat('=', 60) . "\n"
            . 'Date  : ' . date('Y-m-d H:i:s') . "\n"
            . 'À     : ' . $to . "\n"
            . 'Objet : ' . $subject . "\n\n"
            . $body . "\n\n";

        file_put_contents($dir . '/mails.log', $mail, FILE_APPEND | LOCK_EX);
    }

    // Adresse complète du site (ex. http://localhost:8000), pour construire les liens
    public static function baseUrl(): string
    {
        $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        return ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost:8000');
    }
}