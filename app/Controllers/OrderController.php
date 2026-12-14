<?php

namespace App\Controllers;

use App\Models\Order;
use App\Support\Auth;
use App\Support\Csrf;
use App\Support\Flash;
use App\Support\View;
use Flight;

class OrderController
{
        // Nombre de lignes proposées dans le formulaire
    private const LINE_ROWS = 5;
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

        // GET /commandes/nouveau : formulaire vide
    public function create(): void
    {
        Auth::requireLogin();
        $this->renderForm(['customer_id' => '', 'notes' => '', 'lines' => []], []);
    }

    // POST /commandes : enregistre la commande et ses lignes
    public function store(): void
    {
        $user = Auth::requireLogin();
        Csrf::check();

        $data = $this->input();
        $errors = $this->validate($data);

        if ($errors) {
            $this->renderForm($data, $errors, 422);
            return;
        }

        $id = $this->orders()->create(
            (int) $data['customer_id'],
            (int) $user['id'],
            $data['notes'] === '' ? null : $data['notes'],
            $data['lines']
        );

        Flash::set('success', 'Commande créée (brouillon).');
        Flight::redirect('/commandes/' . $id);
    }

    private function renderForm(array $order, array $errors, int $status = 200): void
    {
        View::render('commandes/form', [
            'title' => 'Nouvelle commande',
            'order' => $order,
            'errors' => $errors,
            'customers' => $this->orders()->customers(),
            'products' => $this->orders()->products(),
            'rows' => self::LINE_ROWS,
        ], $status);
    }

    // Lit le formulaire. Les lignes sans produit sont ignorées.
    private function input(): array
    {
        $productIds = (array) ($_POST['product_id'] ?? []);
        $quantities = (array) ($_POST['quantity'] ?? []);

        $lines = [];
        for ($i = 0; $i < self::LINE_ROWS; $i++) {
            $productId = trim((string) ($productIds[$i] ?? ''));
            $quantity = trim((string) ($quantities[$i] ?? ''));
            if ($productId === '') {
                continue;
            }
            $lines[] = ['product_id' => $productId, 'quantity' => $quantity === '' ? '1' : $quantity];
        }

        return [
            'customer_id' => trim((string) ($_POST['customer_id'] ?? '')),
            'notes' => trim((string) ($_POST['notes'] ?? '')),
            'lines' => $lines,
        ];
    }

    // Validation côté serveur. Convertit les nombres si tout est bon.
    private function validate(array &$data): array
    {
        $errors = [];

        if (!ctype_digit($data['customer_id']) || !$this->orders()->customerExists((int) $data['customer_id'])) {
            $errors['customer_id'] = 'Choisissez un client dans la liste.';
        }

        if (mb_strlen($data['notes']) > 2000) {
            $errors['notes'] = 'Les notes ne doivent pas dépasser 2000 caractères.';
        }

        if (!$data['lines']) {
            $errors['lines'] = 'Ajoutez au moins une ligne (un produit).';
        }

        foreach ($data['lines'] as $line) {
            if (!ctype_digit($line['product_id']) || $this->orders()->findProduct((int) $line['product_id']) === null) {
                $errors['lines'] = 'Une ligne contient un produit inconnu ou inactif.';
                break;
            }
            if (!ctype_digit($line['quantity']) || (int) $line['quantity'] < 1 || (int) $line['quantity'] > 10000) {
                $errors['lines'] = 'Chaque quantité doit être un nombre entier entre 1 et 10 000.';
                break;
            }
        }

        if (!$errors) {
            foreach ($data['lines'] as &$line) {
                $line['product_id'] = (int) $line['product_id'];
                $line['quantity'] = (int) $line['quantity'];
            }
            unset($line);
        }

        return $errors;
    }
}
