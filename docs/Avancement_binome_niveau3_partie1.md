# Suivi d'avancement du binôme : niveau 3, partie 1 (sécurité du compte et traçabilité)

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (user git) | iraka5 |
| ETU 1 (numéro étudiant du membre 1) | ETU004194 |
| Membre 2 (user git) | Pitti-zone (commits : arifitia-zone) |
| ETU 2 (numéro étudiant du membre 2) | ETU004197 |
| Contexte choisi (gargote, papeterie, autre) | Autre : maison de design |
| Nom du projet | Pia Studio |
| Adresse du dépôt Git | https://github.com/Pitti-zone/pia-studio |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 2 validé

- [x] Produits, commandes et lignes de commande fonctionnent, avec le total recalculé
- [x] Tri, recherche et filtres fonctionnent côté serveur
- [x] La suppression logique (`deleted_at`) fonctionne
- [x] Le tableau de bord, le profil et les retours à l'utilisateur sont en place
- [x] Le `README` et les scripts `schema.sql` et `seed.sql` sont à jour

**Points du niveau 2 encore fragiles à corriger avant de continuer :** l'inscription utilisait sa propre connexion SQLite (blocage « database is locked » possible) : corrigé, elle passe maintenant par `Flight::db()`. Les filtres de la page produits n'étaient pas encore stylés : corrigé.

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Mot de passe oublié | Terminé | 10/12/2026 |
| 2 | Vérification de l'adresse e-mail | Terminé | 14/12/2026 |
| 3 | Journal des actions sensibles | Terminé | 14/12/2026 |
| 4 | Historique des changements de statut des commandes | Terminé | 14/12/2026 |
| 5 | Tests de sécurité de la partie 1 | Terminé | 14/12/2026 |
| 6 | Jalon de la partie 1 | En cours | … |

---

## Étape 1 : Mot de passe oublié

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Page de demande de réinitialisation | [x] | 10/12/2026 | ETU 2 |
| Jeton aléatoire stocké avec une date d'expiration | [x] | 10/12/2026 | ETU 2 |
| Lien de réinitialisation envoyé (envoi réel ou simulé) | [x] | 10/12/2026 | ETU 2 |
| Page de saisie du nouveau mot de passe | [x] | 10/12/2026 | ETU 2 |
| Jeton à usage unique, invalidé après emploi | [x] | 10/12/2026 | ETU 2 |
| Message identique que le compte existe ou non | [x] | 10/12/2026 | ETU 2 |
| Limite du nombre de demandes par adresse ou par période | [x] | 10/12/2026 | ETU 2 |

**Choix à justifier :**

- Durée de validité du jeton et raison de ce choix : 30 minutes (`PasswordReset::LIFETIME`). Assez pour ouvrir sa boîte mail et changer le mot de passe, assez court pour qu'un lien oublié dans une boîte mail ou un historique ne serve plus.
- Jeton stocké en clair ou haché, avec la raison : haché en SHA-256 (`token_hash`). Le jeton en clair n'existe que dans le lien envoyé : si la base fuite, les jetons qu'elle contient ne permettent pas de réinitialiser un compte. SHA-256 suffit (pas besoin de `password_hash`) car le jeton est un aléa de 64 caractères hexadécimaux (`random_bytes(32)`), impossible à deviner.
- Envoi réel d'e-mail ou envoi simulé (fichier de log, outil de test) : simulé. `App\Support\Mailer` écrit chaque message dans `storage/mails.log` (dossier ignoré par Git) : pas de compte de messagerie ni de mot de passe SMTP dans le dépôt.

**Explication en 3 lignes : pourquoi le jeton doit expirer et ne servir qu'une fois :**

Le lien donne le droit de changer le mot de passe sans connaître l'ancien : c'est une clé du compte.
S'il restait valable, toute personne qui le retrouve plus tard (boîte mail partagée, historique, capture d'écran) prendrait le compte.
L'expiration limite cette fenêtre dans le temps, l'usage unique empêche de rejouer un lien déjà utilisé (tous les jetons du compte sont invalidés après un changement).

---

## Étape 2 : Vérification de l'adresse e-mail

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Champ de suivi de la vérification (par exemple `email_verified_at`) | [x] | 14/12/2026 | ETU 2 |
| Lien de vérification envoyé à l'inscription | [x] | 14/12/2026 | ETU 2 |
| Renvoi possible du lien | [x] | 14/12/2026 | ETU 2 |
| Accès limité tant que l'adresse n'est pas vérifiée | [x] | 14/12/2026 | ETU 2 |
| Changement d'adresse : nouvelle adresse vérifiée avant remplacement | [x] | 14/12/2026 | ETU 2 |
| Ancienne adresse conservée jusqu'à la confirmation | [x] | 14/12/2026 | ETU 2 |

**Règle retenue pour l'accès avant vérification (fonctions bloquées ou non) et justification :**

Le compte non vérifié peut se connecter, mais n'accède qu'à la page « Vérifiez votre adresse » (avec le bouton « Renvoyer le lien », limité à 3 envois par heure), à son profil (pour corriger une adresse mal saisie) et à la déconnexion. Toute autre page redirige vers `/email/a-verifier` (contrôle central dans `Access::check`, donc aucune route oubliée). Raison : n'importe qui peut s'inscrire avec n'importe quelle adresse ; tant qu'on ne sait pas que l'adresse appartient à la personne, elle ne doit pas voir ni modifier les données du studio. La laisser se connecter évite le blocage total si le premier e-mail est perdu.
Les comptes de démonstration et ceux créés par `create-admin.php` sont marqués vérifiés. Le lien expire après 24 heures, ne sert qu'une fois et est haché en base (table `email_verifications`).

---

## Étape 3 : Journal des actions sensibles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table `AuditLog` ajoutée au schéma | [x] | 11/12/2026 | ETU 2 |
| Connexions échouées enregistrées | [x] | 11/12/2026 | ETU 2 |
| Suppressions (logiques et définitives) enregistrées | [x] | 14/12/2026 | ETU 2 |
| Changements de rôle enregistrés | [x] | 14/12/2026 | ETU 2 |
| Écran `/admin/journal` réservé à l'administrateur | [x] | 11/12/2026 | ETU 2 |
| Liste paginée avec filtre par action, utilisateur et date | [x] | 11/12/2026 | ETU 2 |
| Aucune donnée sensible écrite dans le journal (mots de passe, jetons) | [x] | 11/12/2026 | ETU 2 |

**Liste des actions journalisées et justification de chacune :**

| Action | Raison de la journaliser |
|---|---|
| `login.failed` | Repérer une attaque par essais de mots de passe (adresse et IP, jamais le mot de passe) |
| `password.reset_request` / `password.reset_done` | Un mot de passe changé sans connaître l'ancien : savoir quand et depuis quelle IP |
| `email.verify_sent` / `email.verified` | Suivre l'activation des nouveaux comptes |
| `email.change_request` / `email.changed` | L'adresse sert à récupérer le compte : un changement doit pouvoir être retrouvé |
| `client.delete` / `product.delete` / `order.delete` | Savoir qui a mis un élément à la corbeille si on le cherche ensuite |
| `order.cancel` / `order.status` | Une annulation ou une livraison change le chiffre d'affaires : savoir qui l'a fait |
| `restore` | Une donnée supprimée qui revient doit être explicable |
| `purge` | Suppression définitive, irréversible : la trace est la seule chose qui reste |
| `role.change` | Donner plus de droits à un compte est l'action la plus sensible de l'application |

---

## Étape 4 : Historique des changements de statut des commandes

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table d'historique (commande, ancien statut, nouveau statut, utilisateur, date) | [x] | 14/12/2026 | ETU 2 |
| Enregistrement automatique à chaque changement de statut | [x] | 14/12/2026 | ETU 2 |
| Affichage chronologique dans le détail d'une commande | [x] | 14/12/2026 | ETU 2 |
| Transitions de statut autorisées définies et contrôlées côté serveur | [x] | 14/12/2026 | ETU 2 |

**Transitions autorisées (à compléter) :**

| Statut de départ | Statuts possibles ensuite | Rôle autorisé |
|---|---|---|
| (création) | Brouillon | Tout utilisateur connecté |
| Brouillon | Validée | L'auteur de la commande, gestionnaire, administrateur |
| Brouillon | Annulée | Gestionnaire, administrateur |
| Validée | Livrée | Gestionnaire, administrateur |
| Validée | Annulée | Gestionnaire, administrateur |
| Livrée | (aucun) | — |
| Annulée | (aucun) | — |

Règles dans `Order::TRANSITIONS` et `Order::TRANSITION_RIGHTS`, vérifiées par `Order::canChangeStatus` dans le contrôleur (les boutons masqués ne suffisent pas : une requête forgée reçoit un 403). Le changement de statut et la ligne d'historique sont écrits dans la même transaction, avec `UPDATE … WHERE status = ancien` pour éviter deux changements simultanés.

---

## Étape 5 : Tests de sécurité de la partie 1

| Test | Résultat attendu | Résultat constaté |
|---|---|---|
| Jeton de réinitialisation expiré | Refusé avec un message clair | OK : page « lien expiré », code 410 |
| Jeton de réinitialisation déjà utilisé | Refusé | OK : 410 au second clic |
| Demande de réinitialisation pour une adresse inconnue | Même message que pour une adresse connue | OK : message identique, aucun e-mail écrit |
| Plusieurs demandes rapprochées | Limite appliquée | OK : 4e demande en 15 min refusée (429 « Trop de demandes ») |
| Accès au journal avec un compte non administrateur | Refus (403) | OK : utilisateur et gestionnaire 403, visiteur renvoyé vers la connexion |
| Changement de statut non autorisé par un utilisateur | Refus | OK : « Livrée » forcé par un utilisateur → 403 ; annulation par un utilisateur → 403 ; transition impossible (brouillon → livrée) refusée |

**Autres tests réalisés :** compte non vérifié redirigé vers `/email/a-verifier` (GET et POST) ; 3e renvoi du lien de vérification refusé ; ancien lien de vérification invalidé par un renvoi ; changement d'adresse : ancienne adresse conservée jusqu'au clic, adresse déjà prise refusée (422) ; champ `role` ajouté à la main dans le formulaire de profil ignoré ; un administrateur ne peut pas changer son propre rôle ; un gestionnaire n'accède pas à `/admin/utilisateurs` (403) ; rôle inconnu refusé ; nouveau rôle appliqué dès la requête suivante ; aucune ligne du journal ne contient de mot de passe ni de jeton (requête SQL `LIKE '%password%'` : 0) ; double envoi d'un formulaire de commande refusé (FormToken).

---

## Étape 6 : Jalon de la partie 1

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration, méthode d'envoi des e-mails)
- [x] `schema.sql` et `seed.sql` à jour
- [x] Les trois fonctions (mot de passe oublié, vérification de l'e-mail, journal) présentables en démonstration

**Adresse du dernier commit : …**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| 1 | Claude (Anthropic) | Table des jetons, hachage, limite de demandes, envoi simulé | Lien expiré, lien réutilisé, adresse inconnue, 4e demande testés à la main | Messages adaptés, durée fixée à 30 min |
| 2 | Claude (Anthropic) | Vérification de l'adresse à l'inscription et au changement d'adresse, accès limité | Inscription, accès bloqué, renvoi limité, lien réutilisé, changement d'adresse testés | Liste des pages autorisées avant vérification choisie par le binôme |
| 3 | Claude (Anthropic) | Table `audit_logs`, écran `/admin/journal`, page de gestion des rôles | Accès refusé aux non-administrateurs, filtres, absence de mot de passe dans le journal | Libellés et couleurs des actions |
| 4 | Claude (Anthropic) | Table d'historique, droits par transition, frise chronologique | Transitions interdites forcées par requête, historique affiché | Choix : l'auteur peut valider son brouillon, seul le gestionnaire livre |
| Correction | Claude (Anthropic) | Erreur « database is locked » à la connexion échouée | Connexion échouée relancée sans blocage | `AuthController` passe par `Flight::db()` |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

Pour retirer « claude » de la liste des contributeurs GitHub, une IA proposait `git reset --hard` puis `git push --force` sur `main`. C'était inadapté : cela réécrit l'historique partagé et peut effacer le travail de l'autre membre. En vérifiant l'historique (`git log --format="%an %ae"`), aucun commit n'avait Claude comme auteur : l'affichage venait du cache de GitHub. Nous n'avons rien forcé.

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 10/12/2026 | … | Mot de passe oublié | Journal | Table `password_resets` absente d'une ancienne base : base recréée |
| 11/12/2026 | … | Journal des actions sensibles, écran `/admin/journal` | Vérification e-mail, historique | « database is locked » à la connexion échouée : corrigé |
| 14/12/2026 | … | Vérification e-mail, rôles, historique des statuts, tests de sécurité | Dernier commit et démonstration | — |

---

## Répartition du travail pour la partie 1

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | … (à compléter par iraka5) |
| Membre 2 (ETU 2) | Mot de passe oublié, journal, vérification de l'adresse e-mail, gestion des rôles, historique des statuts, intégration du design |

---

## Bilan de la partie 1

**Points réussis :** les droits sont vérifiés à un seul endroit (`Access.php`) et côté serveur ; aucune donnée secrète en clair (jetons hachés, journal filtré) ; l'historique et le statut sont toujours cohérents (même transaction).

**Difficultés principales :** les conflits de fusion entre nos deux branches sur les mêmes vues ; les erreurs de base SQLite verrouillée quand deux connexions écrivaient en même temps ; garder l'ancienne adresse active pendant un changement d'e-mail.

**Notion de sécurité mieux comprise après cette partie, expliquée avec les mots du binôme :** … (à rédiger par le binôme)

**Points à reprendre avec l'enseignant :** …
