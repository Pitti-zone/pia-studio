<?php

namespace App\Controllers;

use App\Models\Product;
use App\Support\Auth;
use App\Support\View;
use Flight;

class ProductController
{
    private function products(): Product
    {
        return new Product(Flight::db());
    }

    // GET /produits : liste des produits avec leur catégorie
    public function index(): void
    {
        Auth::requireLogin();

        View::render('produits/index', [
            'title' => 'Produits',
            'products' => $this->products()->all(),
        ]);
    }
}
