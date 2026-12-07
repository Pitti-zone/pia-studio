<?php

require dirname(__DIR__) . '/vendor/autoload.php';

session_start();

Flight::register('db', 'PDO', [
    'sqlite:' . dirname(__DIR__) . '/database/pia_studio.sqlite',
    null,
    null,
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]
]);

require dirname(__DIR__) . '/routes/web.php';

Flight::start();