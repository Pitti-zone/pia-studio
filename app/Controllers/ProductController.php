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

        // GET /produits/@id : fiche d'un produit
    public function show(string $id): void
    {
        Auth::requireLogin();
        $product = $this->findOr404((int) $id);

        View::render('produits/show', [
            'title' => $product['name'],
            'product' => $product,
        ]);
    }

    // Cherche le produit, ou affiche une page 404 s'il n'existe pas
    private function findOr404(int $id): array
    {
        $product = $this->products()->find($id);

        if ($product === null) {
            View::render('errors/404', [
                'title' => 'Introuvable',
                'message' => 'Ce produit n’existe pas.',
            ], 404);
            exit;
        }

        return $product;
    }
}
