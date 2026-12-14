<?php

// Libellés en français (langue par défaut).
// Clé « zone.nom » => texte. Ajouter la même clé dans en.php.
return [
    // Menu
    'nav.studio'         => 'Studio',
    'nav.dashboard'      => 'Tableau de bord',
    'nav.clients'        => 'Clients',
    'nav.products'       => 'Produits & services',
    'nav.orders'         => 'Commandes',
    'nav.admin'          => 'Administration',
    'nav.journal'        => 'Journal',
    'nav.users'          => 'Utilisateurs',
    'nav.trash'          => 'Corbeille',
    'nav.account'        => 'Compte',
    'nav.profile'        => 'Mon profil',
    'nav.logout'         => 'Déconnexion',
    'nav.new_client'     => 'Nouveau client',
    'nav.search'         => 'Rechercher un client…',
    'nav.open_menu'      => 'Ouvrir le menu',
    'nav.close_menu'     => 'Fermer le menu',

    // Rôles
    'role.user'          => 'Utilisateur',
    'role.manager'       => 'Gestionnaire',
    'role.administrator' => 'Administrateur',

    // Tableau de bord : alertes
    'alerts.title'       => 'Alertes',
    'alerts.none'        => 'Aucune alerte : le stock est suffisant et aucune commande n’est en retard.',
    'alerts.low_stock'   => ':count produit(s) en stock bas (moins de :threshold unités)',
    'alerts.late'        => ':count commande(s) en retard de livraison',
    'alerts.see'         => 'Voir la liste',

    // Préférences
    'prefs.title'        => 'Préférences',
    'prefs.subtitle'     => 'Langue de l’interface et notifications par e-mail.',
    'prefs.language'     => 'Langue',
    'prefs.notifications' => 'Recevoir un e-mail quand le statut de mes commandes change',
    'prefs.save'         => 'Enregistrer les préférences',
    'prefs.saved'        => 'Préférences enregistrées.',

    // Réseau
    'net.offline'        => 'Vous êtes hors ligne. Votre saisie est conservée : renvoyez-la avec « Réessayer » quand la connexion revient.',
    'net.failed'         => 'L’envoi n’a pas abouti (connexion perdue). Votre saisie est conservée.',
    'net.retry'          => 'Réessayer',
    'net.back'           => 'Connexion rétablie.',
    'net.restored'       => 'Votre saisie précédente a été restaurée.',
];
