<?php

use App\Controllers\AuthController;
use App\Controllers\PasswordController;
use App\Controllers\AuditController;
use App\Controllers\CustomerController;
use App\Controllers\ProductController;
use App\Controllers\OrderController;
use App\Support\Auth;
use App\Support\View;
use App\Support\Access;

$auth = new AuthController();
$customers = new CustomerController();
$products = new ProductController();
$orders = new OrderController();


// Contrôle des droits avant chaque route
Flight::before('start', function () {
    Access::check();
});


// Accueil
Flight::route('GET /', function () {
    header('Location: /login');
    exit;
});

// Connexion
Flight::route('GET /login', [$auth, 'showLogin']);
Flight::route('POST /login', [$auth, 'login']);

Flight::route('GET /inscription', [$auth, 'showRegister']);
Flight::route('POST /inscription', [$auth, 'register']);

// Tableau de bord
Flight::route('GET /dashboard', function () {
    $user = Auth::requireRole('manager', 'administrator');
    View::render('dashboard', ['title' => 'Tableau de bord', 'user' => $user]);
});

// Clients
Flight::route('GET /clients', [$customers, 'index']);

Flight::route('GET /clients/nouveau', [$customers, 'create']);
Flight::route('POST /clients', [$customers, 'store']);

Flight::route('GET /clients/@id:[0-9]+', [$customers, 'show']);

Flight::route('GET /clients/@id:[0-9]+/modifier', [$customers, 'edit']);
Flight::route('POST /clients/@id:[0-9]+/modifier', [$customers, 'update']);

Flight::route('GET /clients/@id:[0-9]+/supprimer', [$customers, 'confirmDelete']);
Flight::route('POST /clients/@id:[0-9]+/supprimer', [$customers, 'destroy']);

// Produits
Flight::route('GET /produits', [$products, 'index']);

Flight::route('GET /produits/nouveau', [$products, 'create']);
Flight::route('POST /produits', [$products, 'store']);

Flight::route('GET /produits/@id:[0-9]+', [$products, 'show']);

Flight::route('GET /produits/@id:[0-9]+/modifier', [$products, 'edit']);
Flight::route('POST /produits/@id:[0-9]+/modifier', [$products, 'update']);

// Commandes
Flight::route('GET /commandes', [$orders, 'index']);
Flight::route('GET /commandes/nouveau', [$orders, 'create']);
Flight::route('POST /commandes', [$orders, 'store']);
Flight::route('GET /commandes/@id:[0-9]+', [$orders, 'show']);
Flight::route('POST /commandes/@id:[0-9]+/statut', [$orders, 'changeStatus']);
Flight::route('POST /commandes/@id:[0-9]+/annuler', [$orders, 'cancel']);
Flight::route('POST /commandes/@id:[0-9]+/lignes', [$orders, 'addLine']);
Flight::route('POST /commandes/@id:[0-9]+/lignes/@line:[0-9]+/modifier', [$orders, 'updateLine']);
Flight::route('POST /commandes/@id:[0-9]+/lignes/@line:[0-9]+/supprimer', [$orders, 'deleteLine']);

// Page 404 pour toute adresse inconnue (ex. /clients/abc ou /nimporte)
Flight::map('notFound', function () {
    App\Support\View::render('errors/404', ['title' => 'Introuvable'], 404);
});

// Déconnexion
Flight::route('GET /logout', [$auth, 'logout']);


// Mot de passe oublié
$password = new PasswordController();
Flight::route('GET /mot-de-passe-oublie', [$password, 'showForgot']);
Flight::route('POST /mot-de-passe-oublie', [$password, 'sendLink']);
Flight::route('GET /reinitialiser/@token:[a-f0-9]{64}', [$password, 'showReset']);
Flight::route('POST /reinitialiser/@token:[a-f0-9]{64}', [$password, 'reset']);


// Journal des actions sensibles (administrateur)
Flight::route('GET /admin/journal', [new AuditController(), 'index']);

// Page 500 pour toute erreur inattendue (exception PHP, erreur SQL…)
Flight::map('error', function (Throwable $e) {
    error_log((string) $e); // l'erreur complète reste dans la console du serveur

    // En local (php -S), on affiche aussi le message pour pouvoir corriger
    $isLocal = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);

    App\Support\View::render('errors/500', [
        'title' => 'Erreur serveur',
        'detail' => $isLocal ? $e->getMessage() : null,
    ], 500);
});