<?php

namespace App\Models;

use PDO;

class PasswordReset
{
    // Durée de validité d'un lien, en minutes
    public const LIFETIME = 30;

    // Limites : nombre de demandes autorisées sur la période (en minutes)
    public const MAX_PER_EMAIL = 3;
    public const MAX_PER_IP = 10;
    public const WINDOW = 15;

    public function __construct(private PDO $db) {}

    // Vrai si l'adresse ou l'IP a déjà fait trop de demandes récemment
    public function tooManyRequests(string $email, string $ip): bool
    {
        $since = "datetime('now', '-" . self::WINDOW . " minutes')";

        $byEmail = $this->db->prepare("SELECT COUNT(*) FROM password_resets WHERE email = ? AND created_at >= $since");
        $byEmail->execute([$email]);

        $byIp = $this->db->prepare("SELECT COUNT(*) FROM password_resets WHERE ip = ? AND created_at >= $since");
        $byIp->execute([$ip]);

        return (int) $byEmail->fetchColumn() >= self::MAX_PER_EMAIL
            || (int) $byIp->fetchColumn() >= self::MAX_PER_IP;
    }

    // Utilisateur correspondant à l'adresse (sans tenir compte des majuscules), ou null
    public function findUser(string $email): ?array
    {
        $stmt = $this->db->prepare('SELECT id, name, email FROM users WHERE LOWER(email) = LOWER(?) LIMIT 1');
        $stmt->execute([$email]);
        return $stmt->fetch() ?: null;
    }

    // Enregistre une demande. Si l'utilisateur existe, crée un jeton et le renvoie (en clair, pour l'e-mail).
    public function create(string $email, string $ip, ?array $user): ?string
    {
        if ($user === null) {
            // Adresse inconnue : on garde la trace pour la limite, sans jeton
            $stmt = $this->db->prepare('INSERT INTO password_resets (email, ip) VALUES (?, ?)');
            $stmt->execute([$email, $ip]);
            return null;
        }

        $token = bin2hex(random_bytes(32)); // 64 caractères imprévisibles

        $stmt = $this->db->prepare(
            "INSERT INTO password_resets (email, user_id, token_hash, ip, expires_at)
             VALUES (?, ?, ?, ?, datetime('now', '+" . self::LIFETIME . " minutes'))"
        );
        $stmt->execute([$email, $user['id'], hash('sha256', $token), $ip]);

        return $token;
    }

    // Demande valide pour ce jeton (non utilisée, non expirée), ou null
    public function findValid(string $token): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM password_resets
             WHERE token_hash = ? AND used_at IS NULL AND expires_at > datetime('now')"
        );
        $stmt->execute([hash('sha256', $token)]);
        return $stmt->fetch() ?: null;
    }

    // Change le mot de passe et invalide tous les liens encore ouverts de cet utilisateur
    public function resetPassword(array $reset, string $password): void
    {
        $this->db->beginTransaction();

        $stmt = $this->db->prepare('UPDATE users SET password = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?');
        $stmt->execute([password_hash($password, PASSWORD_DEFAULT), $reset['user_id']]);

        $stmt = $this->db->prepare(
            'UPDATE password_resets SET used_at = CURRENT_TIMESTAMP WHERE user_id = ? AND used_at IS NULL'
        );
        $stmt->execute([$reset['user_id']]);

        $this->db->commit();
    }
}