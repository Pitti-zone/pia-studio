<?php

namespace App\Models;

use PDO;

/**
 * Corbeille : éléments supprimés logiquement (deleted_at rempli).
 * Seul l'administrateur peut les restaurer ou les supprimer définitivement.
 *
 * Règle pour les données liées (suppression définitive) :
 * - client : BLOQUÉE s'il a encore des commandes (même dans la corbeille),
 *   car une commande doit toujours avoir un client (clé étrangère RESTRICT) ;
 * - produit : autorisée ; les lignes de commande gardent leur description et
 *   leur prix copiés, seul le lien product_id passe à NULL (ON DELETE SET NULL) ;
 * - commande : autorisée ; ses lignes sont effacées avec elle (ON DELETE CASCADE).
 */
class Trash
{
    // Type dans l'adresse => [table, libellé]
    public const TYPES = [
        // type d'adresse => [table, libellé, type de cible dans le journal]
        'clients' => ['customers', 'client', 'customer'],
        'produits' => ['products', 'produit', 'product'],
        'commandes' => ['orders', 'commande', 'order'],
    ];

    public function __construct(private PDO $db) {}

    public function customers(): array
    {
        return $this->db->query(
            'SELECT c.id, c.name AS label, c.deleted_at,
                    (SELECT COUNT(*) FROM orders o WHERE o.customer_id = c.id) AS linked
             FROM customers c
             WHERE c.deleted_at IS NOT NULL
             ORDER BY c.deleted_at DESC'
        )->fetchAll();
    }

    public function products(): array
    {
        return $this->db->query(
            'SELECT p.id, p.name AS label, p.deleted_at,
                    (SELECT COUNT(*) FROM order_lines l WHERE l.product_id = p.id) AS linked
             FROM products p
             WHERE p.deleted_at IS NOT NULL
             ORDER BY p.deleted_at DESC'
        )->fetchAll();
    }

    public function orders(): array
    {
        return $this->db->query(
            "SELECT o.id, o.order_number || ' (' || c.name || ')' AS label, o.deleted_at,
                    c.deleted_at AS customer_deleted_at,
                    (SELECT COUNT(*) FROM order_lines l WHERE l.order_id = o.id) AS linked
             FROM orders o
             JOIN customers c ON c.id = o.customer_id
             WHERE o.deleted_at IS NOT NULL
             ORDER BY o.deleted_at DESC"
        )->fetchAll();
    }

    // Un élément de la corbeille (avec son nombre de données liées), ou null
    public function find(string $type, int $id): ?array
    {
        $method = ['clients' => 'customers', 'produits' => 'products', 'commandes' => 'orders'][$type];
        foreach ($this->$method() as $item) {
            if ((int) $item['id'] === $id) {
                return $item;
            }
        }
        return null;
    }

    // Remet l'élément dans les listes
    /**
     * Règle de restauration (message si refusée, null sinon) :
     * - une commande dont le client est encore dans la corbeille ne peut pas revenir seule
     *   (elle pointerait vers un client invisible) : restaurer d'abord le client ;
     * - restaurer un client NE restaure PAS ses commandes supprimées : chacune se restaure à part,
     *   car elles ont pu être supprimées volontairement, pour une autre raison.
     */
    public function restoreBlockingReason(string $type, array $item): ?string
    {
        if ($type === 'commandes' && !empty($item['customer_deleted_at'])) {
            return 'Le client de cette commande est dans la corbeille : restaurez d’abord le client.';
        }
        return null;
    }

    public function restore(string $type, int $id): void
    {
        $table = self::TYPES[$type][0];
        $stmt = $this->db->prepare("UPDATE $table SET deleted_at = NULL WHERE id = ? AND deleted_at IS NOT NULL");
        $stmt->execute([$id]);
    }

    // Raison qui empêche la suppression définitive, ou null si elle est permise
    public function blockingReason(string $type, array $item): ?string
    {
        if ($type === 'clients' && (int) $item['linked'] > 0) {
            return 'Ce client a encore ' . (int) $item['linked'] . ' commande(s). '
                . 'Supprimez d’abord ses commandes définitivement.';
        }
        return null;
    }

    // Efface vraiment la ligne (seulement si elle est déjà dans la corbeille)
    public function hardDelete(string $type, int $id): void
    {
        $table = self::TYPES[$type][0];
        $stmt = $this->db->prepare("DELETE FROM $table WHERE id = ? AND deleted_at IS NOT NULL");
        $stmt->execute([$id]);
    }
}
