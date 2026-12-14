<?php

require dirname(__DIR__) . '/vendor/autoload.php';
Flight::set('flight.log_errors', true);

session_start();

Flight::register('db', 'PDO', [
    'sqlite:' . dirname(__DIR__) . '/database/pia_studio.sqlite',
    null,
    null,
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]
], function (PDO $db) {
    // SQLite n'applique les clés étrangères que si on l'active à chaque connexion
    $db->exec('PRAGMA foreign_keys = ON');
});

require dirname(__DIR__) . '/routes/web.php';

Flight::start();