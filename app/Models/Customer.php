<?php

namespace App\Models;

use PDO;

class Customer
{
    // Colonnes autorisées pour le tri (liste blanche contre l'injection SQL)
    public const SORTABLE = [
        'name' => 'Nom',
        'company' => 'Entreprise',
        'email' => 'Email',
        'created_at' => 'Date de création',
    ];

    public function __construct(private PDO $db) {}

    // Liste paginée avec recherche et tri
    public function paginate(string $search, string $sort, string $direction, int $page, int $perPage): array
    {
        $where = 'deleted_at IS NULL';
        $params = [];

        if ($search !== '') {
            $where .= ' AND (name LIKE :q OR email LIKE :q OR phone LIKE :q OR company LIKE :q)';
            $params['q'] = '%' . $search . '%';
        }

        $count = $this->db->prepare("SELECT COUNT(*) FROM customers WHERE $where");
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        // $sort et $direction sont vérifiés par le contrôleur
        $sql = "SELECT id, name, email, phone, company, created_at
                FROM customers
                WHERE $where
                ORDER BY $sort COLLATE NOCASE $direction, id $direction
                LIMIT :limit OFFSET :offset";

        $stmt = $this->db->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue('limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue('offset', ($page - 1) * $perPage, PDO::PARAM_INT);
        $stmt->execute();

        return ['items' => $stmt->fetchAll(), 'total' => $total];
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT c.*, u.name AS created_by_name
             FROM customers c
             LEFT JOIN users u ON u.id = c.created_by
             WHERE c.id = ? AND c.deleted_at IS NULL'
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    // Vrai si un autre client actif utilise déjà cet email
    public function emailTaken(string $email, ?int $exceptId = null): bool
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM customers
             WHERE LOWER(email) = LOWER(?) AND deleted_at IS NULL AND id != ?'
        );
        $stmt->execute([$email, $exceptId ?? 0]);
        return (int) $stmt->fetchColumn() > 0;
    }

    public function create(array $data, int $userId): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO customers (name, email, phone, company, address, notes, created_by)
             VALUES (:name, :email, :phone, :company, :address, :notes, :created_by)'
        );
        $stmt->execute($data + ['created_by' => $userId]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $stmt = $this->db->prepare(
            'UPDATE customers
             SET name = :name, email = :email, phone = :phone, company = :company,
                 address = :address, notes = :notes, updated_at = CURRENT_TIMESTAMP
             WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute($data + ['id' => $id]);
    }

    // Suppression douce : on remplit deleted_at au lieu d'effacer la ligne
    public function softDelete(int $id): void
    {
        $stmt = $this->db->prepare(
            'UPDATE customers SET deleted_at = CURRENT_TIMESTAMP
             WHERE id = ? AND deleted_at IS NULL'
        );
        $stmt->execute([$id]);
    }
}