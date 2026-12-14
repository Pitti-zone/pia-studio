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
}
