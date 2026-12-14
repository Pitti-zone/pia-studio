<?php

namespace App\Models;

use PDO;

class Product
{
    public function __construct(private PDO $db) {}

    // Produits avec le nom de leur catégorie (jointure).
    // $categoryId donné : seulement les produits de cette catégorie.
    // Seuil d'alerte « stock bas » (produits physiques actifs uniquement : les services n'ont pas de stock)
    public const LOW_STOCK = 20;
    public const LOW_STOCK_SQL = "p.type = 'product' AND p.is_active = 1 AND p.stock < " . self::LOW_STOCK;

    public function all(?int $categoryId = null, bool $lowStockOnly = false): array
    {
        // Les produits supprimés (deleted_at rempli) n'apparaissent jamais
        $where = 'WHERE p.deleted_at IS NULL' . ($categoryId === null ? '' : ' AND p.category_id = :category');
        if ($lowStockOnly) {
            $where .= ' AND ' . self::LOW_STOCK_SQL;
        }

        $stmt = $this->db->prepare(
            "SELECT p.id, p.name, p.type, p.price, p.stock, p.is_active,
                    c.name AS category_name
             FROM products p
             JOIN categories c ON c.id = p.category_id
             $where
             ORDER BY c.name COLLATE NOCASE, p.name COLLATE NOCASE"
        );
        $stmt->execute($categoryId === null ? [] : ['category' => $categoryId]);
        return $stmt->fetchAll();
    }

    // Nombre de produits en stock bas (alerte du tableau de bord)
    public function lowStockCount(): int
    {
        return (int) $this->db->query(
            'SELECT COUNT(*) FROM products p WHERE p.deleted_at IS NULL AND ' . self::LOW_STOCK_SQL
        )->fetchColumn();
    }

    // Un produit avec sa catégorie, ou null s'il n'existe pas
    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT p.*, c.name AS category_name
             FROM products p
             JOIN categories c ON c.id = p.category_id
             WHERE p.id = ? AND p.deleted_at IS NULL'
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
        // Suppression logique : on remplit deleted_at au lieu d'effacer la ligne
    public function softDelete(int $id): void
    {
        $stmt = $this->db->prepare(
            'UPDATE products SET deleted_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP
             WHERE id = ? AND deleted_at IS NULL'
        );
        $stmt->execute([$id]);
    }
}
