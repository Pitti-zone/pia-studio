# Suivi d'avancement du binôme

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (nom, prénom) | Iraka5 |
| ETU 1 (numéro étudiant du membre 1) | ETU004194 |
| Membre 2 (nom, prénom) | Pitti-zone |
| ETU 2 (numéro étudiant du membre 2) | ETU004197 |
| Contexte choisi (gargote, papeterie, autre) | Maison de design |
| Nom du projet | Pia Studio |
| Adresse du dépôt Git | https://github.com/Pitti-zone/pia-studio |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Organisation du binôme | Terminé | 07/12/2026 |
| 2 | Environnement installé | Terminé | 07/12/2026 |
| 3 | Premier « Hello » avec Flight | Terminé | 07/12/2026 |
| 4 | Cahier des charges lu et note de recherche commencée | Terminé | 07/12/2026 |
| 5 | Modèle de données et base SQLite | Terminé | 07/12/2026 |
| 6 | Première entité de bout en bout (clients) | Terminé | 07/12/2026 |
| 7 | Authentification et rôles | Terminé | 07/12/2026 |
| 8 | Maquettes et retours visuels | Terminé | 07/12/2026 |
| 9 | Jalon de fin de séance | Terminé | 07/12/2026 |

---

## Étape 1 : Organisation du binôme

- [x] Contexte et nom du projet choisis
- [x] Dépôt Git partagé créé, les deux membres y ont accès
- [x] `.gitignore` en place (au minimum `vendor/`)
- [x] Règles de travail écrites (branches, messages de commit)

**Répartition du travail pour cette étape :**
- Contexte et nom du projet choisis [ iraka5 ]
- Dépôt Git partagé créé, les deux membres y ont accès [ pitti-zone ]
- `.gitignore` en place (au minimum `vendor/`) [ pitti-zone ]
- Règles de travail écrites (branches, messages de commit) [ iraka5 ]

**Difficultés rencontrées :** au premier push git voulait pas, parce que le main sur github avait deja un commit (le readme). on a du fusionner les deux historiques, on a cherché un moment avant de trouver.



## Étape 2 : Environnement

- [x] PHP installé (version : 8.2)
- [x] Composer installé (version : 2.11)
- [x] Extension `pdo_sqlite` présente (vérifiée avec `php -m`)
- [x] Environnement identique ou comparable chez les deux membres

**Difficultés rencontrées et solutions trouvées :** pdo_sqlite apparaissait pas dans `php -m` sur un pc (xampp). fallait enlever le `;` devant la ligne dans le php.ini.


## Étape 3 : Premier « Hello » avec Flight

- [x] FlightPHP installé
- [x] Une première route répond dans le navigateur
- [x] Choix de départ : minimal / ~~squelette~~ (barrer la mention inutile)
- [x] Le rôle de chaque dossier ou fichier principal est compris

**Explication, en 3 lignes, du chemin parcouru par une requête (navigateur, route, réponse) :**

- Navigateur : l'utilisateur tape une adresse, le navigateur envoie une requete HTTP au serveur PHP.
- Route : Flight compare l'adresse aux routes de `routes/web.php` et execute le controleur qui correspond.
- Reponse : le controleur renvoie une page HTML ou une redirection, et le navigateur l'affiche.



## Étape 4 : Cahier des charges et note de recherche

- [x] Cahier des charges lu par les deux membres
- [x] Rôles et droits de chaque rôle définis (tableau ci-dessous)
- [x] Réponses aux pistes de recherche commencées

**Droits par rôle :**

| Action | Visiteur | Utilisateur | Gestionnaire | Administrateur |
|---|---|---|---|---|
| S'inscrire, se connecter | Oui | - | - | - |
| Gerer son profil et son mot de passe | Non | Oui | Oui | Oui |
| Voir et modifier les clients | Non | Oui | Oui | Oui |
| Supprimer un client | Non | Non | Oui | Oui |
| Voir les produits et categories | Non | Oui | Oui | Oui |
| Gerer les produits et categories | Non | Non | Oui | Oui |
| Voir et modifier les commandes | Non | Les siennes | Toutes | Toutes |
| Creer une commande | Non | Oui | Oui | Oui |
| Supprimer une commande | Non | Non | Oui | Oui |
| Tableau de bord | Non | Non | Oui | Oui |
| Historique et corbeille | Non | Non | Oui | Oui |
| Journal des actions | Non | Non | Non | Oui |
| Gerer les comptes et les roles | Non | Non | Non | Oui |

**Pistes de recherche traitées :**

| Piste | Réponse en 3 à 5 lignes | Source consultée |
|---|---|---|
| Stocker un mot de passe | faut pas le mettre en clair dans la base. on utilise `password_hash()` pour l'enregistrer et `password_verify()` pour verifier a la connexion. | php.net |
| Eviter l'injection SQL | utiliser des requetes preparées avec PDO (les `?`), comme ca ce que tape l'utilisateur est pas mélangé direct dans la requete. | php.net, un peu openclassrooms |
| Rester connecté | avec les sessions php, on met l'utilisateur dans `$_SESSION` quand il se connecte et on vide tout a la deconnexion. | php.net |
| Proteger les pages selon le role | avant d'afficher une page on regarde si il est connecté et si son role a le droit, sinon on le renvoie. cacher le bouton suffit pas. | doc flightphp, youtube |
| Pagination | avec `LIMIT` et `OFFSET` en sql, et le numero de page dans l'url (`?page=2`). | sqlite.org |
| Suppression logique | au lieu de supprimer la ligne on remplit `deleted_at`, comme ca on perd pas les données liées et on peut restaurer. | demandé a un camarade + google |

---

## Étape 5 : Modèle de données et base SQLite

- [x] Attributs, types, clés et contraintes définis pour chaque entité
- [x] Schéma du modèle dessiné (image ou fichier ajouté au dépôt)
- [x] Fichier `schema.sql` écrit
- [x] Fichier `seed.sql` avec des données de démonstration
- [x] Base SQLite créée à partir des scripts
- [x] Connexion PDO fonctionnelle

**Entités retenues et choix importants (clés, contraintes, suppression logique ou non) :**

users, customers, categories, products, orders, order_lines. chaque table a un id auto-incrementé, l'email des users est unique et le role est limité a user / manager / administrator. les prix et quantités peuvent pas etre negatifs (CHECK). les clients ont une suppression logique (`deleted_at`) pour pas casser les commandes. le prix est recopié dans la ligne de commande au cas ou il change apres.

**Difficultés rencontrées :** on savait pas que sqlite verifie pas les clés etrangeres par defaut, on a ajouté `PRAGMA foreign_keys = ON`. et on a hésité longtemps entre supprimer vraiment un client ou pas.

---

## Étape 6 : Première entité de bout en bout (clients)

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Liste | [x] | 07/12/2026 | ETU 1 |
| Pagination | [x] | 07/12/2026 | ETU 1 |
| Détail | [x] | 07/12/2026 | ETU 1 |
| Page 404 pour un identifiant inexistant | [x] | 07/12/2026 | ETU 1 |
| Formulaire de création avec validation côté serveur | [x] | 07/12/2026 | les deux |
| Modification | [x] | 07/12/2026 | ETU 1 |
| Suppression avec confirmation | [x] | 07/12/2026 | les deux |

**Choix techniques justifiés (organisation du code, gestion des erreurs, validation) :**

les routes sont dans `routes/web.php`, le code dans un controleur `CustomerController` et le html dans les vues, pour pas tout melanger. si l'id existe pas on affiche une page 404 au lieu d'une erreur php. on verifie les champs coté serveur (nom obligatoire, email valide) et on remet ce que l'utilisateur avait tapé si il y a une erreur. la suppression demande une confirmation avant.

---

## Étape 7 : Authentification et rôles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Inscription | [x] | 07/12/2026 | ETU 1 |
| Connexion avec mot de passe haché | [x] | 07/12/2026 | ETU 1 |
| Déconnexion | [x] | 07/12/2026 | ETU 1 |
| Protection des pages selon le rôle | [x] | 07/12/2026 | les deux |
| Contrôle des droits sur chaque route | [x] | 07/12/2026 | les deux |

**Test de sécurité réalisé (exemple : changer l'identifiant dans l'adresse) et résultat :**

on a mis `/customers/999` dans l'adresse ça affiche bien la page 404. on a essayé d'aller sur `/customers` sans etre connecté et ça renvoie sur le login. avec un compte user on a essayé de supprimer un client et c'est refusé. et dans la base les mots de passe sont bien hachés.

---

## Étape 8 : Maquettes et retours visuels

- [x] Croquis ou maquettes des écrans principaux ajoutés au dépôt
- [x] Messages de succès et d'erreur présents
- [x] État « liste vide » présent
- [x] Indicateur de chargement ou retour après une action

**Décisions de design prises (couleurs, polices, composants) :** un truc simple et clair vu que c'est un studio de design : fond blanc, texte noir, une seule couleur pour les boutons. police Inter. messages en vert quand ça marche et en rouge pour les erreurs. les maquettes sont dans `docs/maquettes/`.

---

## Étape 9 : Jalon de fin de séance

- [x] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` expliquant comment installer et lancer le projet
- [x] Base SQLite créée par script
- [x] Liste des clients affichée depuis la base

**Adresse du dernier commit : https://github.com/Pitti-zone/pia-studio/commit/…**

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 07/12/2026 | ~3h | depot git, charte, installation php/composer/flight, premiere route | la base de donnée | pdo_sqlite, push git |
| 07/12/2026 | ~4h | droits par role, schema.sql et seed.sql, connexion/deconnexion | inscription, clients | clés etrangeres sqlite |
| 07/12/2026 | ~3h | inscription, crud clients, roles, maquettes, readme | niveau 2 | rien de special |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 | le code : flight, connexion/inscription, crud des clients, roles |
| Membre 2 | depot github, droits par role, recherches, tests, maquettes, readme et ce fichier |

---

## Bilan du binôme

**Points réussis :** la base se crée avec les scripts, la connexion marche et le crud des clients aussi. on s'est bien partagé le travail.

**Difficultés principales du projet :** surtout le debut (git et l'environnement). et comprendre qu'il faut verifier les droits sur chaque route et pas juste cacher les boutons.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** une route c'est une adresse + GET ou POST qui lance une fonction. les données du formulaire arrivent dans `$_POST` et faut les verifier avant de les mettre dans la base avec des requetes préparées. la session permet de rester connecté.

**Points à reprendre avec l'enseignant :** la meilleure façon de verifier les roles dans flight (middleware ou dans chaque controleur ?). et est-ce qu'il faut deja un token csrf pour les formulaires.
