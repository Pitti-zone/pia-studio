<?php

namespace App\Models;

use PDO;

class User
{
    public function __construct(private PDO $db) {}

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT id, name, email, role, password FROM users WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    // Vrai si un AUTRE compte utilise déjà cet email
    public function emailTaken(string $email, int $exceptId): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM users WHERE LOWER(email) = LOWER(?) AND id != ?');
        $stmt->execute([$email, $exceptId]);
        return (int) $stmt->fetchColumn() > 0;
    }

    // Met à jour UNIQUEMENT le nom et l'email : le rôle n'est jamais modifiable ici
    public function updateProfile(int $id, string $name, string $email): void
    {
        $stmt = $this->db->prepare(
            'UPDATE users SET name = ?, email = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?'
        );
        $stmt->execute([$name, $email, $id]);
    }

    public function updatePassword(int $id, string $password): void
    {
        $stmt = $this->db->prepare(
            'UPDATE users SET password = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?'
        );
        $stmt->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
    }
}
