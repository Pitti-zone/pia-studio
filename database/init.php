<?php

/*
 * Initialise la base SQLite à partir de schema.sql.
 *
 * Usage :
 *   php database/init.php          crée les tables
 *   php database/init.php --seed   crée les tables et insère les données de démonstration
 */

if (PHP_SAPI !== 'cli') {
    exit("Ce script doit être lancé en ligne de commande.\n");
}

$db = require __DIR__ . '/../config/database.php';

$db->exec(file_get_contents(__DIR__ . '/schema.sql'));
echo "Tables créées.\n";

if (in_array('--seed', $argv, true)) {
    $alreadySeeded = (int) $db->query('SELECT COUNT(*) FROM customers')->fetchColumn() > 0;

    if ($alreadySeeded) {
        echo "Données de démonstration déjà présentes, insertion ignorée.\n";
    } else {
        $db->exec(file_get_contents(__DIR__ . '/seed.sql'));
        echo "Données de démonstration insérées.\n";
    }
}

echo "Base prête : " . realpath(__DIR__ . '/pia_studio.sqlite') . "\n";
