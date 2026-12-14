<?php

require_once __DIR__ . '/../config/database.php';

$db = require __DIR__ . '/../config/database.php';

$name = readline('Nom : ');
$email = readline('Email : ');
$password = readline('Mot de passe : ');

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    exit("Email invalide.\n");
}

if (strlen($password) < 8) {
    exit("Le mot de passe doit contenir au moins 8 caractères.\n");
}

$check = $db->prepare('SELECT COUNT(*) FROM users WHERE role = ?');
$check->execute(['administrator']);

if ($check->fetchColumn() > 0) {
    exit("Un administrateur existe déjà.\n");
}

$hash = password_hash($password, PASSWORD_DEFAULT);

$stmt = $db->prepare(
    // Compte créé par l'administrateur système : adresse considérée comme vérifiée
    "INSERT INTO users (name, email, password, role, email_verified_at)
     VALUES (?, ?, ?, ?, datetime('now'))"
);

try {
    $stmt->execute([$name, $email, $hash, 'administrator']);
    echo "Administrateur créé avec succès !\n";
} catch (PDOException $e) {
    echo "Erreur : cet email existe peut-être déjà.\n";
}
