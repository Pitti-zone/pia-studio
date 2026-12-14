<?php

namespace App\Support;

/**
 * Traductions des libellés principaux.
 * Exemple : Lang::t('nav.clients') ; Lang::t('alerts.late', ['count' => 3])
 * La langue vient des préférences de l'utilisateur (chargées en session à la connexion).
 */
class Lang
{
    public const LOCALES = ['fr' => 'Français', 'en' => 'English'];

    private static array $cache = [];

    public static function locale(): string
    {
        $locale = $_SESSION['prefs']['locale'] ?? 'fr';
        return array_key_exists($locale, self::LOCALES) ? $locale : 'fr';
    }

    public static function t(string $key, array $replace = []): string
    {
        $locale = self::locale();
        self::$cache[$locale] ??= require dirname(__DIR__) . '/Lang/' . $locale . '.php';

        // Clé absente dans la langue choisie : on retombe sur le français, puis sur la clé
        $text = self::$cache[$locale][$key] ?? null;
        if ($text === null && $locale !== 'fr') {
            self::$cache['fr'] ??= require dirname(__DIR__) . '/Lang/fr.php';
            $text = self::$cache['fr'][$key] ?? null;
        }
        $text ??= $key;

        foreach ($replace as $name => $value) {
            $text = str_replace(':' . $name, (string) $value, $text);
        }
        return $text;
    }
}
