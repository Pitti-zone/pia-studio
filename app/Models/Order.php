<?php

namespace App\Models;

use PDO;

class Order
{
    // Statuts du sujet et leur libellé en français
    public const STATUSES = [
        'draft' => 'Brouillon',
        'validated' => 'Validée',
        'delivered' => 'Livrée',
        'cancelled' => 'Annulée',
    ];

    public function __construct(private PDO $db) {}

    // Toutes les commandes avec le nom du client et de l'auteur (plus récentes d'abord)
    public function all(): array
    {
        return $this->db->query(
            'SELECT o.id, o.order_number, o.status, o.total, o.order_date,
                    c.name AS customer_name, u.name AS user_name
             FROM orders o
             JOIN customers c ON c.id = o.customer_id
             LEFT JOIN users u ON u.id = o.user_id
             ORDER BY o.order_date DESC, o.id DESC'
        )->fetchAll();
    }

    // Une commande avec son client et son auteur, ou null
    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT o.*, c.name AS customer_name, c.email AS customer_email,
                    c.phone AS customer_phone, u.name AS user_name
             FROM orders o
             JOIN customers c ON c.id = o.customer_id
             LEFT JOIN users u ON u.id = o.user_id
             WHERE o.id = ?'
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    // Lignes d'une commande
    public function lines(int $orderId): array
    {
        $stmt = $this->db->prepare(
            'SELECT id, product_id, description, quantity, unit_price, subtotal
             FROM order_lines
             WHERE order_id = ?
             ORDER BY id'
        );
        $stmt->execute([$orderId]);
        return $stmt->fetchAll();
    }
}
