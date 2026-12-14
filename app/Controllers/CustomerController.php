<?php

namespace App\Controllers;

use App\Models\Customer;
use App\Support\Audit;
use App\Support\Auth;
use App\Support\BackUrl;
use App\Support\View;
use Flight;
use App\Support\Csrf;
use App\Support\Flash;
use App\Support\FormToken;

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


        // Retient l'adresse de la liste pour le lien « Retour à la liste »
        BackUrl::remember('/clients');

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
            'canDelete' => Auth::canDelete(),
        ]);
    }
        // GET /clients/nouveau : formulaire vide
    public function create(): void
    {
        Auth::requireLogin();

        View::render('clients/form', [
            'title' => 'Nouveau client',
            'customer' => $this->emptyCustomer(),
            'errors' => [],
            'action' => '/clients',
        ]);
    }

    // POST /clients : enregistre le nouveau client
    public function store(): void
    {
        $user = Auth::requireLogin();
        Csrf::check();

        
        // Double envoi : ce formulaire a déjà été traité
        if (!FormToken::consume()) {
            Flash::set('error', 'Ce formulaire a déjà été envoyé.');
            Flight::redirect('/clients');
            return;
        }

        $data = $this->input();
        $errors = $this->validate($data);

        // Erreurs : on réaffiche le formulaire avec les valeurs saisies
        if ($errors) {
            View::render('clients/form', [
                'title' => 'Nouveau client',
                'customer' => $data,
                'errors' => $errors,
                'action' => '/clients',
            ], 422);
            return;
        }

        $id = $this->customers()->create($data, (int) $user['id']);
        Flash::set('success', 'Client créé avec succès.');
        Flight::redirect('/clients/' . $id); // POST, redirection, GET : pas de double envoi
    }

        // GET /clients/@id/modifier : formulaire prérempli
    public function edit(string $id): void
    {
        Auth::requireLogin();
        $customer = $this->findOr404((int) $id);

        View::render('clients/form', [
            'title' => 'Modifier ' . $customer['name'],
            'customer' => $customer,
            'errors' => [],
            'action' => '/clients/' . $customer['id'] . '/modifier',
        ]);
    }

    // POST /clients/@id/modifier : enregistre les changements
    public function update(string $id): void
    {
        Auth::requireLogin();
        Csrf::check();
        $customer = $this->findOr404((int) $id);

        $data = $this->input();
        // On passe l'id pour que l'email du client lui-même ne compte pas comme « déjà pris »
        $errors = $this->validate($data, (int) $customer['id']);

        if ($errors) {
            View::render('clients/form', [
                'title' => 'Modifier ' . $customer['name'],
                'customer' => $data + ['id' => $customer['id']],
                'errors' => $errors,
                'action' => '/clients/' . $customer['id'] . '/modifier',
            ], 422);
            return;
        }

        $this->customers()->update((int) $customer['id'], $data);
        Flash::set('success', 'Client modifié avec succès.');
        Flight::redirect('/clients/' . $customer['id']);
    }

        // GET /clients/@id/supprimer : page de confirmation
    public function confirmDelete(string $id): void
    {
        Auth::requireLogin();
        $this->requireDeleteRight();
        $customer = $this->findOr404((int) $id);

        View::render('clients/delete', [
            'title' => 'Supprimer ' . $customer['name'],
            'customer' => $customer,
        ]);
    }

    // POST /clients/@id/supprimer : suppression logique
    public function destroy(string $id): void
    {
        Auth::requireLogin();
        Csrf::check();
        $this->requireDeleteRight();
        $customer = $this->findOr404((int) $id);

        $this->customers()->softDelete((int) $customer['id']);
        Audit::log('client.delete', 'customer', (int) $customer['id'], ['nom' => $customer['name']]);
        Flash::set('success', 'Client « ' . $customer['name'] . ' » supprimé.');
        Flight::redirect('/clients');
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
        // Récupère et nettoie les champs du formulaire
    private function input(): array
    {
        $fields = ['name', 'email', 'phone', 'company', 'address', 'notes'];
        $data = [];
        foreach ($fields as $field) {
            $value = trim((string) ($_POST[$field] ?? ''));
            // Champ vide => NULL en base (sauf le nom, obligatoire)
            $data[$field] = ($value === '' && $field !== 'name') ? null : $value;
        }
        return $data;
    }

    // Validation côté serveur. Renvoie [champ => message]
    private function validate(array $data, ?int $exceptId = null): array
    {
        $errors = [];

        if ($data['name'] === '') {
            $errors['name'] = 'Le nom est obligatoire.';
        } elseif (mb_strlen($data['name']) > 150) {
            $errors['name'] = 'Le nom ne doit pas dépasser 150 caractères.';
        }

        if ($data['email'] !== null) {
            if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
                $errors['email'] = 'Adresse email invalide.';
            } elseif ($this->customers()->emailTaken($data['email'], $exceptId)) {
                $errors['email'] = 'Un autre client utilise déjà cet email.';
            }
        }

        if ($data['phone'] !== null && !preg_match('/^\+?[0-9 .\-]{7,20}$/', $data['phone'])) {
            $errors['phone'] = 'Téléphone invalide (7 à 20 chiffres, espaces, + . -).';
        }

        if ($data['company'] !== null && mb_strlen($data['company']) > 150) {
            $errors['company'] = 'Le nom de l’entreprise ne doit pas dépasser 150 caractères.';
        }
        if ($data['address'] !== null && mb_strlen($data['address']) > 255) {
            $errors['address'] = 'L’adresse ne doit pas dépasser 255 caractères.';
        }
        if ($data['notes'] !== null && mb_strlen($data['notes']) > 2000) {
            $errors['notes'] = 'Les notes ne doivent pas dépasser 2000 caractères.';
        }

        return $errors;
    }

    private function emptyCustomer(): array
    {
        return ['name' => '', 'email' => null, 'phone' => null, 'company' => null, 'address' => null, 'notes' => null];
    }

        // Bloque l'action si le rôle n'a pas le droit de supprimer (403)
    private function requireDeleteRight(): void
    {
        if (!Auth::canDelete()) {
            View::render('errors/403', ['title' => 'Accès refusé'], 403);
            exit;
        }
    }
}