<?php

namespace App\Models;

use PDO;

/**
 * Liens de vérification d'adresse e-mail.
 * - À l'inscription : email = adresse du compte. Le lien remplit users.email_verified_at.
 * - Changement d'adresse : email = nouvelle adresse. L'ancienne reste active
 *   jusqu'au clic sur le lien ; ensuite seulement users.email est remplacée.
 */
class EmailVerification
{
    public const LIFETIME_HOURS = 24;

    // Renvoi du lien : au plus 3 liens par heure et par compte
    public const MAX_PER_HOUR = 3;

    public function __construct(private PDO $db) {}

    // Crée un lien et renvoie le jeton en clair (pour l'e-mail). Les anciens liens du compte sont invalidés.
    public function create(int $userId, string $email): string
    {
        $this->db->prepare('UPDATE email_verifications SET used_at = CURRENT_TIMESTAMP WHERE user_id = ? AND used_at IS NULL')
            ->execute([$userId]);

        $token = bin2hex(random_bytes(32));
        $stmt = $this->db->prepare(
            "INSERT INTO email_verifications (user_id, email, token_hash, expires_at)
             VALUES (?, ?, ?, datetime('now', '+" . self::LIFETIME_HOURS . " hours'))"
        );
        $stmt->execute([$userId, mb_strtolower($email), hash('sha256', $token)]);

        return $token;
    }

    public function tooManyRequests(int $userId): bool
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM email_verifications WHERE user_id = ? AND created_at >= datetime('now', '-1 hour')"
        );
        $stmt->execute([$userId]);
        return (int) $stmt->fetchColumn() >= self::MAX_PER_HOUR;
    }

    // Lien valide (non utilisé, non expiré) avec l'utilisateur concerné, ou null
    public function findValid(string $token): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT v.*, u.email AS current_email, u.name AS user_name
             FROM email_verifications v
             JOIN users u ON u.id = v.user_id
             WHERE v.token_hash = ? AND v.used_at IS NULL AND v.expires_at > datetime('now')"
        );
        $stmt->execute([hash('sha256', $token)]);
        return $stmt->fetch() ?: null;
    }

    // Nouvelle adresse en attente de confirmation pour ce compte, ou null
    public function pendingEmail(int $userId): ?string
    {
        $stmt = $this->db->prepare(
            "SELECT v.email FROM email_verifications v
             JOIN users u ON u.id = v.user_id
             WHERE v.user_id = ? AND v.used_at IS NULL AND v.expires_at > datetime('now')
               AND LOWER(v.email) != LOWER(u.email)
             ORDER BY v.id DESC LIMIT 1"
        );
        $stmt->execute([$userId]);
        $email = $stmt->fetchColumn();
        return $email === false ? null : $email;
    }

    // Vrai si un AUTRE compte utilise déjà cette adresse
    public function emailTaken(string $email, int $exceptUserId): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM users WHERE LOWER(email) = LOWER(?) AND id != ?');
        $stmt->execute([$email, $exceptUserId]);
        return (int) $stmt->fetchColumn() > 0;
    }

    // Valide le lien : marque l'adresse comme vérifiée (et la remplace si c'est un changement)
    public function confirm(array $verification): void
    {
        $this->db->beginTransaction();

        $this->db->prepare(
            'UPDATE users SET email = ?, email_verified_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP WHERE id = ?'
        )->execute([$verification['email'], $verification['user_id']]);

        $this->db->prepare('UPDATE email_verifications SET used_at = CURRENT_TIMESTAMP WHERE user_id = ? AND used_at IS NULL')
            ->execute([$verification['user_id']]);

        $this->db->commit();
    }
}
