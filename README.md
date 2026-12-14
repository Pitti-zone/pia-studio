# Pia Studio

Application web de gestion d'une maison de design (clients, produits et services, commandes),
réalisée en binôme pour ITUniversity.

- Framework : **Flight PHP 3** (imposé), vues PHP natives
- Base de données : **SQLite**
- Dépôt : https://github.com/Pitti-zone/pia-studio

## Installation (Windows, cmd)

```bat
composer install
php database/init.php --seed
php -S localhost:8000 -t public
```

Ouvrir ensuite http://localhost:8000

`php database/init.php --seed` crée `database/pia_studio.sqlite` à partir de `database/schema.sql`,
puis ajoute les données de démonstration de `database/seed.sql`.

### Repartir d'une base propre

Après une mise à jour du schéma (nouvelles colonnes ou tables), recréer la base :

```bat
del database\pia_studio.sqlite
php database/init.php --seed
```

### Créer un autre administrateur

```bat
php database/create-admin.php
```

## Comptes de démonstration

| Rôle | E-mail | Mot de passe |
|---|---|---|
| Administrateur | admin@pia.mg | admin1234 |
| Gestionnaire | manager@pia.mg | manager1234 |
| Utilisateur | user@pia.mg | user1234 |

Les trois adresses sont déjà vérifiées. Un compte créé par « Inscription » doit vérifier son adresse.

## Envoi des e-mails (simulé)

Aucun e-mail n'est réellement envoyé. Chaque message (lien de réinitialisation du mot de passe,
lien de vérification d'adresse, notification de changement de statut) est **ajouté à la fin de
`storage/mails.log`**. Pour suivre un lien : ouvrir ce fichier, copier l'adresse et la coller dans le navigateur.

Le dossier `storage/` est ignoré par Git (il ne doit jamais être commité).

## Rôles

| Rôle | Droits principaux |
|---|---|
| Utilisateur | Clients, catalogue (lecture), ses propres commandes ; valide ses brouillons |
| Gestionnaire | En plus : tableau de bord, gestion du catalogue, toutes les commandes, livraison, annulation, suppressions |
| Administrateur | En plus : journal (`/admin/journal`), rôles (`/admin/utilisateurs`), corbeille (`/corbeille`) |

Les droits de chaque route sont regroupés dans `app/Support/Access.php`.

## Fonctions du niveau 3

- Mot de passe oublié : jeton aléatoire haché, valable 30 minutes, à usage unique, demandes limitées
- Vérification de l'adresse e-mail : à l'inscription et à chaque changement d'adresse (l'ancienne reste active jusqu'à la confirmation)
- Journal des actions sensibles (`/admin/journal`) : connexions échouées, suppressions, restaurations, suppressions définitives, changements de rôle, de statut, d'adresse
- Historique des statuts dans le détail d'une commande, transitions contrôlées par rôle côté serveur
- Corbeille : restauration et suppression définitive (administrateur), journalisées
- Alertes du tableau de bord : stock bas (moins de 20 unités) et commandes en retard, avec lien vers la liste filtrée
- Préférences : langue (français / anglais) et notifications par e-mail, enregistrées en base
- Perte de connexion : bandeau, envoi bloqué, saisie conservée, bouton « Réessayer », pas de doublon (jeton de formulaire)

## Fonctions non terminées ou limites connues

| Fonction | État |
|---|---|
| Traduction anglaise | Partielle : menu, en-tête, alertes du tableau de bord et préférences. Les autres pages restent en français. |
| Envoi réel des e-mails | Non fait : envoi simulé dans `storage/mails.log` |
| Vidage automatique de la corbeille | Volontairement non fait (suppression définitive uniquement à la main, par l'administrateur) |
| Seuil de stock bas par produit | Non fait : seuil unique (`Product::LOW_STOCK = 20`) |
| Envoi différé hors ligne | Non fait : la saisie est conservée, l'envoi se relance avec « Réessayer » |
| Tests automatisés | Non faits : tests manuels (navigateur et requêtes curl) |
