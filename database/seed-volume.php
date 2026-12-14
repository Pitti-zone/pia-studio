<?php

/*
 * Test de volume (étape 3) : ajoute beaucoup de commandes de test,
 * puis mesure le temps des requêtes de la liste (tri, recherche, filtres).
 *
 * Usage :
 *   php database/seed-volume.php 10000      ajoute 10 000 commandes puis mesure
 *   php database/seed-volume.php 0          mesure seulement, sans rien ajouter
 *
 * Les commandes ajoutées ont un numéro qui commence par VOL- :
 * pour revenir à une base propre, recréer la base (init.php --seed).
 */

if (PHP_SAPI !== 'cli') {
    exit("Ce script doit être lancé en ligne de commande.\n");
}

require __DIR__ . '/../vendor/autoload.php';

use App\Models\Order;

$db = require __DIR__ . '/../config/database.php';
$db->exec('PRAGMA foreign_keys = ON');

$count = (int) ($argv[1] ?? 10000);

$customers = $db->query('SELECT id FROM customers WHERE deleted_at IS NULL')->fetchAll(PDO::FETCH_COLUMN);
$products = $db->query('SELECT id, name, price FROM products')->fetchAll();
$userId = $db->query('SELECT id FROM users ORDER BY id LIMIT 1')->fetchColumn() ?: null;

if (!$customers || !$products) {
    exit("Il faut au moins un client et un produit (lancer d'abord init.php --seed).\n");
}

// 1. Insertion (une seule transaction : beaucoup plus rapide avec SQLite)
if ($count > 0) {
    $start = microtime(true);
    $statuses = array_keys(Order::STATUSES);
    $insertOrder = $db->prepare(
        'INSERT INTO orders (customer_id, user_id, order_number, status, total, order_date)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $insertLine = $db->prepare(
        'INSERT INTO order_lines (order_id, product_id, description, quantity, unit_price, subtotal)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $first = (int) $db->query('SELECT COALESCE(MAX(id), 0) + 1 FROM orders')->fetchColumn();

    $db->beginTransaction();
    for ($i = 0; $i < $count; $i++) {
        // 1 à 3 lignes par commande
        $lines = [];
        $total = 0;
        for ($l = 0, $n = random_int(1, 3); $l < $n; $l++) {
            $product = $products[array_rand($products)];
            $quantity = random_int(1, 5);
            $lines[] = [$product, $quantity];
            $total += $quantity * (int) $product['price'];
        }

        $date = date('Y-m-d H:i:s', time() - random_int(0, 365 * 24 * 3600)); // sur la dernière année
        $insertOrder->execute([
            $customers[array_rand($customers)],
            $userId,
            sprintf('VOL-%06d', $first + $i),
            $statuses[array_rand($statuses)],
            $total,
            $date,
        ]);
        $orderId = (int) $db->lastInsertId();

        foreach ($lines as [$product, $quantity]) {
            $insertLine->execute([
                $orderId, $product['id'], $product['name'],
                $quantity, (int) $product['price'], $quantity * (int) $product['price'],
            ]);
        }
    }
    $db->commit();
    printf("%d commandes ajoutées en %.2f s.\n", $count, microtime(true) - $start);
}

// 2. Mesure des requêtes de la liste (les mêmes que la page /commandes)
$orders = new Order($db);
$total = (int) $db->query('SELECT COUNT(*) FROM orders')->fetchColumn();
echo "Commandes en base : $total\n\n";

$cases = [
    'Liste par défaut (date décroissante)' => [[], 'date', 'DESC', 1],
    'Tri par total, page 50'               => [[], 'total', 'ASC', 50],
    'Tri par client'                       => [[], 'customer', 'ASC', 1],
    'Recherche « Sarah »'                  => [['q' => 'Sarah'], 'date', 'DESC', 1],
    'Filtre statut = validée'              => [['status' => 'validated'], 'date', 'DESC', 1],
    'Filtre période (30 derniers jours)'   => [['from' => date('Y-m-d', strtotime('-30 days')), 'to' => date('Y-m-d')], 'date', 'DESC', 1],
    'Recherche + statut + période'         => [['q' => 'a', 'status' => 'delivered', 'from' => date('Y-m-d', strtotime('-90 days'))], 'total', 'DESC', 1],
];

foreach ($cases as $label => [$filters, $sort, $direction, $page]) {
    $start = microtime(true);
    $result = $orders->paginate($filters, $sort, $direction, $page, 20);
    printf("%-38s %6d résultats  %7.1f ms\n", $label, $result['total'], (microtime(true) - $start) * 1000);
}
