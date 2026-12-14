<?php

namespace App\Models;

use PDO;

class Product
{
    public function __construct(private PDO $db) {}

    // Tous les produits, avec le nom de leur catégorie (jointure)
    public function all(): array
    {
        return $this->db->query(
            'SELECT p.id, p.name, p.type, p.price, p.stock, p.is_active,
                    c.name AS category_name
             FROM products p
             JOIN categories c ON c.id = p.category_id
             ORDER BY c.name COLLATE NOCASE, p.name COLLATE NOCASE'
        )->fetchAll();
    }

        // Un produit avec sa catégorie, ou null s'il n'existe pas
    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT p.*, c.name AS category_name
             FROM products p
             JOIN categories c ON c.id = p.category_id
             WHERE p.id = ?'
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

        // Catégories pour la liste déroulante du formulaire
    public function categories(): array
    {
        return $this->db->query(
            'SELECT id, name FROM categories ORDER BY name COLLATE NOCASE'
        )->fetchAll();
    }

    // Vrai si la catégorie existe
    public function categoryExists(int $id): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM categories WHERE id = ?');
        $stmt->execute([$id]);
        return (int) $stmt->fetchColumn() > 0;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO products (category_id, name, description, type, price, stock, is_active)
             VALUES (:category_id, :name, :description, :type, :price, :stock, :is_active)'
        );
        $stmt->execute($data);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $stmt = $this->db->prepare(
            'UPDATE products
             SET category_id = :category_id, name = :name, description = :description,
                 type = :type, price = :price, stock = :stock, is_active = :is_active,
                 updated_at = CURRENT_TIMESTAMP
             WHERE id = :id'
        );
        $stmt->execute($data + ['id' => $id]);
    }
}
