
<?php

use App\Controllers\AuthController;

$auth = new AuthController();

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

// Déconnexion
Flight::route('GET /logout', [$auth, 'logout']);

// Test de la base de données
Flight::route('GET /test-db', function () {
    $customers = Flight::db()
        ->query('SELECT * FROM customers')
        ->fetchAll();

    Flight::json($customers);
});
