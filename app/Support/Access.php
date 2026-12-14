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
        ['GET',  '#^/email/verifier/[a-f0-9]{64}$#', null],

        // Vérification de l'adresse : tout utilisateur connecté
        ['GET',  '#^/email/a-verifier$#',         self::ALL],
        ['POST', '#^/email/renvoyer$#',           self::ALL],

                // Journal : administrateur seulement
        ['GET',  '#^/admin(/.*)?$#',              ['administrator']],
        ['POST', '#^/admin(/.*)?$#',              ['administrator']],
        
        // Corbeille et suppression définitive : administrateur seulement
        ['GET',  '#^/corbeille(/.*)?$#',          ['administrator']],
        ['POST', '#^/corbeille(/.*)?$#',          ['administrator']],

        // Profil : tout utilisateur connecté (nom, email, mot de passe ; jamais le rôle)
        ['GET',  '#^/profil$#',                   self::ALL],
        ['POST', '#^/profil(/mot-de-passe|/preferences)?$#', self::ALL],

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

    // Pages encore accessibles tant que l'adresse e-mail n'est pas vérifiée
    private const UNVERIFIED_ALLOWED = '#^/(email/|profil|logout$|login$|$)#';

    // Appelé avant chaque requête
    public static function check(): void
    {
        $method = $_SERVER['REQUEST_METHOD'];
        $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

        self::refreshSessionUser();

        // Adresse non vérifiée : accès limité (voir VerificationController)
        $user = Auth::user();
        if ($user !== null && array_key_exists('email_verified_at', $user) && $user['email_verified_at'] === null
            && !preg_match(self::UNVERIFIED_ALLOWED, $path)) {
            Flash::set('error', 'Vérifiez d’abord votre adresse e-mail pour accéder à cette page.');
            header('Location: /email/a-verifier');
            exit;
        }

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

    /**
     * Relit le compte en base à chaque requête : un changement de rôle par l'administrateur
     * (ou une vérification d'adresse faite dans un autre navigateur) s'applique tout de suite.
     * Compte supprimé entre-temps : la session est vidée.
     */
    private static function refreshSessionUser(): void
    {
        $user = Auth::user();
        if ($user === null) {
            return;
        }

        $stmt = \Flight::db()->prepare('SELECT id, name, email, role, email_verified_at FROM users WHERE id = ?');
        $stmt->execute([(int) $user['id']]);
        $fresh = $stmt->fetch();

        if ($fresh === false) {
            unset($_SESSION['user'], $_SESSION['prefs']);
            return;
        }
        $_SESSION['user'] = $fresh;
    }
}