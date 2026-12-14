<?php

namespace App\Controllers;

use App\Models\Order;
use App\Support\Auth;
use App\Support\View;
use Flight;

class OrderController
{
    private function orders(): Order
    {
        return new Order(Flight::db());
    }

    // GET /commandes : liste des commandes
    public function index(): void
    {
        Auth::requireLogin();

        View::render('commandes/index', [
            'title' => 'Commandes',
            'orders' => $this->orders()->all(),
        ]);
    }

    // GET /commandes/@id : détail d'une commande avec ses lignes
    public function show(string $id): void
    {
        Auth::requireLogin();
        $order = $this->findOr404((int) $id);

        View::render('commandes/show', [
            'title' => 'Commande ' . $order['order_number'],
            'order' => $order,
            'lines' => $this->orders()->lines((int) $order['id']),
        ]);
    }

    // Cherche la commande, ou affiche une page 404 si elle n'existe pas
    private function findOr404(int $id): array
    {
        $order = $this->orders()->find($id);

        if ($order === null) {
            View::render('errors/404', [
                'title' => 'Introuvable',
                'message' => 'Cette commande n’existe pas.',
            ], 404);
            exit;
        }

        return $order;
    }
}
