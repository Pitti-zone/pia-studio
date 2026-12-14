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

    // Filtre spécial de la liste : brouillons + validées (pas encore livrées)
    public const PENDING = 'pending';

    // Statuts comptés dans le chiffre d'affaires (commande confirmée)
    public const REVENUE_STATUSES = ['validated', 'delivered'];
    // Changements de statut autorisés : statut actuel => statuts suivants possibles
    // (l'annulation est gérée à part, réservée au gestionnaire)
    public const TRANSITIONS = [
        'draft' => ['validated'],
        'validated' => ['delivered'],
        'delivered' => [],
        'cancelled' => [],
    ];

    public const ACTIONS = [
        'validated' => 'Valider la commande',
        'delivered' => 'Marquer comme livrée',
    ];

    // Statuts depuis lesquels le gestionnaire peut annuler
    public const CANCELLABLE = ['draft', 'validated'];


    public function __construct(private PDO $db) {}

    // Colonnes triables : clé dans l'adresse => colonne SQL (liste blanche contre l'injection)
    public const SORTABLE = [
        'number' => 'o.order_number',
        'date' => 'o.order_date',
        'customer' => 'c.name',
        'status' => 'o.status',
        'total' => 'o.total',
    ];

    // Liste paginée et triée côté serveur, sur TOUTES les commandes (pas seulement la page affichée).
    // $filters['user_id'] : seulement les commandes de cet utilisateur.
    public function paginate(array $filters, string $sort, string $direction, int $page, int $perPage): array
    {
        $params = [];
        $where = $this->where($filters, $params);
        $from = 'FROM orders o
                 JOIN customers c ON c.id = o.customer_id
                 LEFT JOIN users u ON u.id = o.user_id';

        $count = $this->db->prepare("SELECT COUNT(*) $from $where");
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        // $sort et $direction sont vérifiés par le contrôleur
        $column = self::SORTABLE[$sort];
        $stmt = $this->db->prepare(
            "SELECT o.id, o.order_number, o.status, o.total, o.order_date,
                    c.name AS customer_name, u.name AS user_name
             $from
             $where
             ORDER BY $column $direction, o.id $direction
             LIMIT :limit OFFSET :offset"
        );
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue('limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue('offset', ($page - 1) * $perPage, PDO::PARAM_INT);
        $stmt->execute();

        return ['items' => $stmt->fetchAll(), 'total' => $total];
    }

    // Construit le WHERE à partir des filtres (les valeurs passent par des paramètres)
    private function where(array $filters, array &$params): string
    {
        // Les commandes supprimées (deleted_at rempli) n'apparaissent jamais
        $conditions = ['o.deleted_at IS NULL'];

        if (!empty($filters['user_id'])) {
            $conditions[] = 'o.user_id = :user';
            $params['user'] = $filters['user_id'];
        }
        
        // Recherche textuelle : numéro de commande ou nom du client
        if (($filters['q'] ?? '') !== '') {
            $conditions[] = '(o.order_number LIKE :q OR c.name LIKE :q)';
            $params['q'] = '%' . $filters['q'] . '%';
        }

        
        // Filtre par statut
        // « pending » (en attente) = brouillons et validées pas encore livrées
        if (($filters['status'] ?? '') === 'pending') {
            $conditions[] = "o.status IN ('draft', 'validated')";
        } elseif (($filters['status'] ?? '') !== '') {
            $conditions[] = 'o.status = :status';
            $params['status'] = $filters['status'];
        }

        // Filtre par période (dates au format AAAA-MM-JJ, bornes incluses)
        if (($filters['from'] ?? '') !== '') {
            $conditions[] = 'date(o.order_date) >= :from';
            $params['from'] = $filters['from'];
        }
        if (($filters['to'] ?? '') !== '') {
            $conditions[] = 'date(o.order_date) <= :to';
            $params['to'] = $filters['to'];
        }

        return 'WHERE ' . implode(' AND ', $conditions);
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
             WHERE o.id = ? AND o.deleted_at IS NULL'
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

        // Clients actifs, pour la liste déroulante du formulaire
    public function customers(): array
    {
        return $this->db->query(
            'SELECT id, name FROM customers WHERE deleted_at IS NULL ORDER BY name COLLATE NOCASE'
        )->fetchAll();
    }

    // Produits actifs, pour les listes déroulantes des lignes
    public function products(): array
    {
        return $this->db->query(
            'SELECT id, name, price FROM products
             WHERE is_active = 1 AND deleted_at IS NULL ORDER BY name COLLATE NOCASE'
        )->fetchAll();
    }

    // Un produit actif (nom et prix actuels), ou null
    public function findProduct(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, name, price FROM products WHERE id = ? AND is_active = 1 AND deleted_at IS NULL'
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    // Vrai si le client existe et n'est pas supprimé
    public function customerExists(int $id): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM customers WHERE id = ? AND deleted_at IS NULL');
        $stmt->execute([$id]);
        return (int) $stmt->fetchColumn() > 0;
    }

    // Crée la commande et ses lignes en une seule transaction. Renvoie l'id.
    // $lines = [['product_id' => 3, 'quantity' => 2], ...]
    public function create(int $customerId, int $userId, ?string $notes, array $lines): int
    {
        $this->db->beginTransaction();
        try {
            // Numéro lisible : PIA-2026-002
            $next = (int) $this->db->query('SELECT COALESCE(MAX(id), 0) + 1 FROM orders')->fetchColumn();
            $number = sprintf('PIA-%s-%03d', date('Y'), $next);

            $stmt = $this->db->prepare(
                "INSERT INTO orders (customer_id, user_id, order_number, status, notes)
                 VALUES (?, ?, ?, 'draft', ?)"
            );
            $stmt->execute([$customerId, $userId, $number, $notes]);
            $orderId = (int) $this->db->lastInsertId();

            foreach ($lines as $line) {
                $this->addLine($orderId, $line['product_id'], $line['quantity']);
            }

            $this->recalculateTotal($orderId);
            $this->db->commit();
            return $orderId;
        } catch (\Throwable $e) {
            $this->db->rollBack(); // rien n'est enregistré si une ligne échoue
            throw $e;
        }
    }

    // Ajoute une ligne en COPIANT le nom et le prix actuels du produit
    private function addLine(int $orderId, int $productId, int $quantity): void
    {
        $product = $this->findProduct($productId);

        $stmt = $this->db->prepare(
            'INSERT INTO order_lines (order_id, product_id, description, quantity, unit_price, subtotal)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $orderId,
            $productId,
            $product['name'],
            $quantity,
            (int) $product['price'],
            $quantity * (int) $product['price'],
        ]);
    }

    // Total = somme des sous-totaux des lignes, calculé par la base
    private function recalculateTotal(int $orderId): void
    {
        $stmt = $this->db->prepare(
            'UPDATE orders
             SET total = (SELECT COALESCE(SUM(subtotal), 0) FROM order_lines WHERE order_id = :id),
                 updated_at = CURRENT_TIMESTAMP
             WHERE id = :id'
        );
        $stmt->execute(['id' => $orderId]);
    }

        // Ajoute une ligne à une commande existante, puis recalcule le total
    public function addProductLine(int $orderId, int $productId, int $quantity): void
    {
        $this->db->beginTransaction();
        $this->addLine($orderId, $productId, $quantity);
        $this->recalculateTotal($orderId);
        $this->db->commit();
    }

    // Change la quantité d'une ligne (le prix copié ne change pas), puis recalcule le total
    public function updateLineQuantity(int $orderId, int $lineId, int $quantity): void
    {
        $this->db->beginTransaction();
        $stmt = $this->db->prepare(
            'UPDATE order_lines
             SET quantity = :quantity, subtotal = :quantity * unit_price
             WHERE id = :line AND order_id = :order'
        );
        $stmt->execute(['quantity' => $quantity, 'line' => $lineId, 'order' => $orderId]);
        $this->recalculateTotal($orderId);
        $this->db->commit();
    }

    // Retire une ligne, puis recalcule le total
    public function deleteLine(int $orderId, int $lineId): void
    {
        $this->db->beginTransaction();
        $stmt = $this->db->prepare('DELETE FROM order_lines WHERE id = ? AND order_id = ?');
        $stmt->execute([$lineId, $orderId]);
        $this->recalculateTotal($orderId);
        $this->db->commit();
    }

    // Vrai si la ligne appartient bien à cette commande
    public function lineBelongsTo(int $orderId, int $lineId): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM order_lines WHERE id = ? AND order_id = ?');
        $stmt->execute([$lineId, $orderId]);
        return (int) $stmt->fetchColumn() > 0;
    }

        // Change le statut seulement si la commande est toujours dans le statut attendu.
    // Renvoie false si quelqu'un l'a changé entre-temps.
    public function changeStatus(int $id, string $from, string $to): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE orders SET status = ?, updated_at = CURRENT_TIMESTAMP
             WHERE id = ? AND status = ?'
        );
        $stmt->execute([$to, $id, $from]);
        return $stmt->rowCount() === 1;
    }

        // Suppression logique : on remplit deleted_at au lieu d'effacer la ligne
    public function softDelete(int $id): void
    {
        $stmt = $this->db->prepare(
            'UPDATE orders SET deleted_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP
             WHERE id = ? AND deleted_at IS NULL'
        );
        $stmt->execute([$id]);
    }

    // Chiffres clés calculés en SQL sur TOUTES les commandes qui passent les filtres
    // (et pas seulement la page affichée). Utilisé par la liste ET le tableau de bord :
    // les totaux sont donc forcément identiques des deux côtés.
    public function stats(array $filters): array
    {
        $params = [];
        $where = $this->where($filters, $params);

        $stmt = $this->db->prepare(
            "SELECT COUNT(*) AS orders,
                    COALESCE(SUM(CASE WHEN o.status IN ('validated', 'delivered') THEN o.total END), 0) AS revenue,
                    COALESCE(SUM(CASE WHEN o.status IN ('draft', 'validated') THEN 1 END), 0) AS pending,
                    COALESCE(SUM(CASE WHEN o.status = 'delivered' THEN 1 END), 0) AS delivered
             FROM orders o
             JOIN customers c ON c.id = o.customer_id
             $where"
        );
        $stmt->execute($params);
        $row = $stmt->fetch();

        return array_map('intval', $row);
    }

    // Chiffre d'affaires par jour (ou par mois si $byMonth) entre deux dates incluses,
    // pour le graphique du tableau de bord. Renvoie [période => montant].
    public function revenueByPeriod(string $from, string $to, bool $byMonth, ?int $userId = null): array
    {
        $format = $byMonth ? '%Y-%m' : '%Y-%m-%d';
        $params = ['from' => $from, 'to' => $to];
        $userCondition = '';
        if ($userId !== null) {
            $userCondition = 'AND o.user_id = :user';
            $params['user'] = $userId;
        }

        $stmt = $this->db->prepare(
            "SELECT strftime('$format', o.order_date) AS period, SUM(o.total) AS revenue
             FROM orders o
             WHERE o.deleted_at IS NULL
               AND o.status IN ('validated', 'delivered')
               AND date(o.order_date) BETWEEN :from AND :to
               $userCondition
             GROUP BY period
             ORDER BY period"
        );
        $stmt->execute($params);

        return array_map('intval', $stmt->fetchAll(PDO::FETCH_KEY_PAIR));
    }
}
