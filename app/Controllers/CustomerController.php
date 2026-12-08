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

    // GET /clients : liste des clients
    public function index(): void
    {
        Auth::requireLogin();

        // Tous les clients triés par nom (la pagination viendra au commit 3)
        $result = $this->customers()->paginate('', 'name', 'ASC', 1, 1000);

        View::render('clients/index', [
            'title' => 'Clients',
            'customers' => $result['items'],
            'total' => $result['total'],
        ]);
    }
}