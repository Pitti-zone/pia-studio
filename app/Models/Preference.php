<?php

namespace App\Models;

use PDO;

/**
 * Préférences de l'utilisateur, enregistrées côté serveur (table user_preferences) :
 * elles suivent le compte, quel que soit le navigateur utilisé.
 */
class Preference
{
    public const DEFAULTS = ['locale' => 'fr', 'notifications' => 1];

    public function __construct(private PDO $db) {}

    // Préférences de l'utilisateur, ou les valeurs par défaut s'il n'en a jamais enregistré
    public function get(int $userId): array
    {
        $stmt = $this->db->prepare('SELECT locale, notifications FROM user_preferences WHERE user_id = ?');
        $stmt->execute([$userId]);
        $row = $stmt->fetch();

        return $row ? ['locale' => $row['locale'], 'notifications' => (int) $row['notifications']] : self::DEFAULTS;
    }

    // Crée ou met à jour la ligne de l'utilisateur
    public function save(int $userId, string $locale, bool $notifications): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO user_preferences (user_id, locale, notifications, updated_at)
             VALUES (?, ?, ?, CURRENT_TIMESTAMP)
             ON CONFLICT(user_id) DO UPDATE SET
                 locale = excluded.locale,
                 notifications = excluded.notifications,
                 updated_at = CURRENT_TIMESTAMP'
        );
        $stmt->execute([$userId, $locale, $notifications ? 1 : 0]);
    }
}
