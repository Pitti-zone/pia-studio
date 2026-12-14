<?php

namespace App\Support;

// Tableau des droits : quelle route demande quels rôles.
// [méthode, motif de l'adresse, rôles autorisés]. null = tout le monde, même non connecté.
class Access
{
    private const ALL = ['user', 'manager', 'administrator'];
    private const MANAGERS = ['manager', 'administrator'];

    private const RULES = [
        // Pages publiques
        ['GET',  '#^/$#',                         null],
        ['GET',  '#^/login$#',                    null],
        ['POST', '#^/login$#',                    null],
        ['GET',  '#^/inscription$#',              null],
        ['POST', '#^/inscription$#',              null],
        ['GET',  '#^/logout$#',                   null],
        ['GET',  '#^/mot-de-passe-oublie$#',      null],
        ['POST', '#^/mot-de-passe-oublie$#',      null],
        ['GET',  '#^/reinitialiser/[a-f0-9]{64}$#', null],
        ['POST', '#^/reinitialiser/[a-f0-9]{64}$#', null],

                // Journal : administrateur seulement
        ['GET',  '#^/admin(/.*)?$#',              ['administrator']],
        
        // Corbeille et suppression définitive : administrateur seulement
        ['GET',  '#^/corbeille(/.*)?$#',          ['administrator']],
        ['POST', '#^/corbeille(/.*)?$#',          ['administrator']],

        // Profil : tout utilisateur connecté (nom, email, mot de passe ; jamais le rôle)
        ['GET',  '#^/profil$#',                   self::ALL],
        ['POST', '#^/profil(/mot-de-passe)?$#',   self::ALL],

        // Tableau de bord : gestionnaire et administrateur
        ['GET',  '#^/dashboard$#',                self::MANAGERS],

        // Clients : supprimer = gestionnaire et administrateur
        ['GET',  '#^/clients/\d+/supprimer$#',    self::MANAGERS],
        ['POST', '#^/clients/\d+/supprimer$#',    self::MANAGERS],

        // Commandes : annuler = gestionnaire et administrateur
        ['POST', '#^/commandes/\d+/annuler$#',   self::MANAGERS],
        ['GET',  '#^/commandes/\d+/supprimer$#', self::MANAGERS],
        ['POST', '#^/commandes/\d+/supprimer$#', self::MANAGERS],

        // Clients : voir, créer, modifier = tous les connectés
        ['GET',  '#^/clients(/.*)?$#',            self::ALL],
        ['POST', '#^/clients(/.*)?$#',            self::ALL],

                // Produits : lecture pour tous les connectés
                // Produits : créer et modifier = gestionnaire et administrateur
        ['GET',  '#^/produits/nouveau$#',         self::MANAGERS],
        ['GET',  '#^/produits/\d+/modifier$#',    self::MANAGERS],
        ['GET',  '#^/produits/\d+/supprimer$#',   self::MANAGERS],
        ['POST', '#^/produits(/.*)?$#',           self::MANAGERS],

        // Produits : lecture pour tous les connectés
        ['GET',  '#^/produits(/.*)?$#',           self::ALL],

                // Commandes : lecture pour tous les connectés
        ['GET',  '#^/commandes(/.*)?$#',          self::ALL],
        ['POST', '#^/commandes(/.*)?$#',          self::ALL],
    ];

    // Appelé avant chaque requête
    public static function check(): void
    {
        $method = $_SERVER['REQUEST_METHOD'];
        $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

        foreach (self::RULES as [$ruleMethod, $pattern, $roles]) {
            if ($ruleMethod === $method && preg_match($pattern, $path)) {
                if ($roles !== null) {
                    Auth::requireRole(...$roles);
                }
                return;
            }
        }

        // Route absente du tableau : on refuse par défaut si personne n'est connecté
        Auth::requireLogin();
    }
}