<?php

use App\Controllers\AuthController;
use App\Controllers\CustomerController;



$auth = new AuthController();
$customers = new CustomerController();
// Accueil
Flight::route('GET /', function () {
    header('Location: /login');
    exit;
});

// Connexion
Flight::route('GET /login', [$auth, 'showLogin']);
Flight::route('POST /login', [$auth, 'login']);

// Tableau de bord
Flight::route('GET /dashboard', function () {
    if (!isset($_SESSION['user'])) {
        header('Location: /login');
        exit;
    }

    $user = $_SESSION['user'];

    echo '<h1>Bienvenue sur Pia Studio !</h1>';
    echo '<p>Bonjour, ' . htmlspecialchars($user['name'], ENT_QUOTES, 'UTF-8') . '</p>';
    echo '<p>Rôle : ' . htmlspecialchars($user['role'], ENT_QUOTES, 'UTF-8') . '</p>';
    echo '<a href="/logout">Se déconnecter</a>';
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

// Page 404 pour toute adresse inconnue (ex. /clients/abc ou /nimporte)
Flight::map('notFound', function () {
    App\Support\View::render('errors/404', ['title' => 'Introuvable'], 404);
});

// Déconnexion
Flight::route('GET /logout', [$auth, 'logout']);
