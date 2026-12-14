<?php

namespace App\Controllers;

use App\Models\Product;
use App\Support\Audit;
use App\Support\Auth;
use App\Support\BackUrl;
use App\Support\Csrf;
use App\Support\Flash;
use App\Support\FormToken;
use App\Support\View;
use Flight;

class ProductController
{
        // Rôles autorisés à créer et modifier un produit
    private const WRITE_ROLES = ['manager', 'administrator'];

    private function products(): Product
    {
        return new Product(Flight::db());
    }

    // GET /produits : liste des produits avec leur catégorie
    public function index(): void
    {
        Auth::requireLogin();
        
        // Filtre ?categorie=3 dans l'adresse (ignoré s'il n'est pas un nombre)
        $category = ctype_digit($_GET['categorie'] ?? '') ? (int) $_GET['categorie'] : null;
        // Filtre ?stock=bas : lien de l'alerte du tableau de bord
        $lowStock = ($_GET['stock'] ?? '') === 'bas';

        // Retient l'adresse de la liste pour le lien « Retour à la liste »
        BackUrl::remember('/produits');

        View::render('produits/index', [
            'title' => 'Produits',
            'products' => $this->products()->all($category, $lowStock),
            'lowStock' => $lowStock,
            'lowStockThreshold' => Product::LOW_STOCK,
            'categories' => $this->products()->categories(),
            'category' => $category,
            'canWrite' => Auth::hasRole(...self::WRITE_ROLES),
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
            'canWrite' => Auth::hasRole(...self::WRITE_ROLES),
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

        // GET /produits/nouveau : formulaire vide
    public function create(): void
    {
        Auth::requireRole(...self::WRITE_ROLES);
        $this->renderForm('Nouveau produit', $this->emptyProduct(), [], '/produits');
    }

    // POST /produits : enregistre le nouveau produit
    public function store(): void
    {
        Auth::requireRole(...self::WRITE_ROLES);
        Csrf::check();

        
        // Double envoi : ce formulaire a déjà été traité
        if (!FormToken::consume()) {
            Flash::set('error', 'Ce formulaire a déjà été envoyé.');
            Flight::redirect('/produits');
            return;
        }

        $data = $this->input();
        $errors = $this->validate($data);

        // Erreurs : on réaffiche le formulaire avec les valeurs saisies
        if ($errors) {
            $this->renderForm('Nouveau produit', $data, $errors, '/produits', 422);
            return;
        }

        $id = $this->products()->create($data);
        Flash::set('success', 'Produit créé avec succès.');
        Flight::redirect('/produits/' . $id); // POST, redirection, GET : pas de double envoi
    }

    // GET /produits/@id/modifier : formulaire prérempli
    public function edit(string $id): void
    {
        Auth::requireRole(...self::WRITE_ROLES);
        $product = $this->findOr404((int) $id);
        $action = '/produits/' . $product['id'] . '/modifier';

        $this->renderForm('Modifier ' . $product['name'], $product, [], $action);
    }

    // POST /produits/@id/modifier : enregistre les changements
    public function update(string $id): void
    {
        Auth::requireRole(...self::WRITE_ROLES);
        Csrf::check();
        $product = $this->findOr404((int) $id);
        $action = '/produits/' . $product['id'] . '/modifier';

        $data = $this->input();
        $errors = $this->validate($data);

        if ($errors) {
            $this->renderForm('Modifier ' . $product['name'], $data + ['id' => $product['id']], $errors, $action, 422);
            return;
        }

        $this->products()->update((int) $product['id'], $data);
        Flash::set('success', 'Produit modifié avec succès.');
        Flight::redirect('/produits/' . $product['id']);
    }

    // Affiche le formulaire (création ou modification)
    private function renderForm(string $title, array $product, array $errors, string $action, int $status = 200): void
    {
        View::render('produits/form', [
            'title' => $title,
            'product' => $product,
            'categories' => $this->products()->categories(),
            'errors' => $errors,
            'action' => $action,
        ], $status);
    }

    // Récupère et nettoie les champs du formulaire
    private function input(): array
    {
        $description = trim((string) ($_POST['description'] ?? ''));

        return [
            'category_id' => trim((string) ($_POST['category_id'] ?? '')),
            'name' => trim((string) ($_POST['name'] ?? '')),
            'description' => $description === '' ? null : $description,
            'type' => (string) ($_POST['type'] ?? ''),
            'price' => trim((string) ($_POST['price'] ?? '')),
            'stock' => trim((string) ($_POST['stock'] ?? '0')),
            'is_active' => isset($_POST['is_active']) ? 1 : 0,
        ];
    }

    // Validation côté serveur. Renvoie [champ => message] et convertit les nombres
    private function validate(array &$data): array
    {
        $errors = [];

        if ($data['name'] === '') {
            $errors['name'] = 'Le nom est obligatoire.';
        } elseif (mb_strlen($data['name']) > 150) {
            $errors['name'] = 'Le nom ne doit pas dépasser 150 caractères.';
        }

        if (!ctype_digit($data['category_id']) || !$this->products()->categoryExists((int) $data['category_id'])) {
            $errors['category_id'] = 'Choisissez une catégorie dans la liste.';
        }

        if (!in_array($data['type'], ['product', 'service'], true)) {
            $errors['type'] = 'Choisissez « Produit » ou « Service ».';
        }

        // Prix en Ariary : nombre entier, positif ou nul
        if (!ctype_digit($data['price'])) {
            $errors['price'] = 'Le prix doit être un nombre entier positif (en Ariary).';
        } elseif ((int) $data['price'] > 100000000) {
            $errors['price'] = 'Le prix ne doit pas dépasser 100 000 000 Ar.';
        }

        // Un service ne se stocke pas : stock forcé à 0
        if ($data['type'] === 'service') {
            $data['stock'] = '0';
        } elseif (!ctype_digit($data['stock'])) {
            $errors['stock'] = 'Le stock doit être un nombre entier positif ou nul.';
        }

        if ($data['description'] !== null && mb_strlen($data['description']) > 2000) {
            $errors['description'] = 'La description ne doit pas dépasser 2000 caractères.';
        }

        // Pas d'erreur : on convertit les nombres pour la base
        if (!$errors) {
            $data['category_id'] = (int) $data['category_id'];
            $data['price'] = (int) $data['price'];
            $data['stock'] = (int) $data['stock'];
        }

        return $errors;
    }

    private function emptyProduct(): array
    {
        return [
            'category_id' => '', 'name' => '', 'description' => null,
            'type' => 'service', 'price' => '', 'stock' => '0', 'is_active' => 1,
        ];
    }

        // GET /produits/@id/supprimer : page de confirmation
    public function confirmDelete(string $id): void
    {
        Auth::requireRole(...self::WRITE_ROLES);
        $product = $this->findOr404((int) $id);

        View::render('produits/delete', [
            'title' => 'Supprimer ' . $product['name'],
            'product' => $product,
        ]);
    }

    // POST /produits/@id/supprimer : suppression logique
    public function destroy(string $id): void
    {
        Auth::requireRole(...self::WRITE_ROLES);
        Csrf::check();
        $product = $this->findOr404((int) $id);

        $this->products()->softDelete((int) $product['id']);
        Audit::log('product.delete', 'product', (int) $product['id'], ['nom' => $product['name']]);
        Flash::set('success', 'Produit « ' . $product['name'] . ' » supprimé.');
        Flight::redirect('/produits');
    }
}
