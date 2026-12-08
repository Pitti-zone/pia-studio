<?php

namespace App\Controllers;

use App\Models\Customer;
use App\Support\Auth;
use App\Support\View;
use Flight;

class CustomerController
{
    private function customers(): Customer
    {
        return new Customer(Flight::db());
    }

     private const PER_PAGE = 10;

    public function index(): void
    {
        Auth::requireLogin();

        // Paramètres lus dans l'adresse : ?q=...&sort=...&dir=...&page=...
        $search = trim($_GET['q'] ?? '');
        $sort = array_key_exists($_GET['sort'] ?? '', Customer::SORTABLE) ? $_GET['sort'] : 'name';
        $direction = strtolower($_GET['dir'] ?? '') === 'desc' ? 'DESC' : 'ASC';
        $page = max(1, (int) ($_GET['page'] ?? 1));

        $result = $this->customers()->paginate($search, $sort, $direction, $page, self::PER_PAGE);
        $pages = max(1, (int) ceil($result['total'] / self::PER_PAGE));

        // Page trop grande : on revient à la dernière
        if ($page > $pages) {
            $page = $pages;
            $result = $this->customers()->paginate($search, $sort, $direction, $page, self::PER_PAGE);
        }

        View::render('clients/index', [
            'title' => 'Clients',
            'customers' => $result['items'],
            'total' => $result['total'],
            'search' => $search,
            'sort' => $sort,
            'direction' => $direction,
            'page' => $page,
            'pages' => $pages,
        ]);
    }

        // GET /clients/@id : fiche d'un client
    public function show(string $id): void
    {
        Auth::requireLogin();
        $customer = $this->findOr404((int) $id);

        View::render('clients/show', [
            'title' => $customer['name'],
            'customer' => $customer,
        ]);
    }

        // Cherche le client, ou affiche une page 404 s'il n'existe pas
    private function findOr404(int $id): array
    {
        $customer = $this->customers()->find($id);

        if ($customer === null) {
            View::render('errors/404', [
                'title' => 'Introuvable',
                'message' => 'Ce client n’existe pas ou a été supprimé.',
            ], 404);
            exit;
        }

        return $customer;
    }
}