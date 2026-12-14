# Suivi d'avancement du binôme : niveau 3, partie 2 (confort et robustesse)

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (nom, prénom) | RAKOTONDRATSIMBA Iraka Nomen' Andresy (iraka5) |
| ETU 1 (numéro étudiant du membre 1) | ETU004194 |
| Membre 2 (nom, prénom) | … Arifitia (Pitti-zone) |
| ETU 2 (numéro étudiant du membre 2) | ETU004197 |
| Contexte choisi (gargote, papeterie, autre) | Autre : maison de design |
| Nom du projet | Pia Studio |
| Adresse du dépôt Git | https://github.com/Pitti-zone/pia-studio |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 3, partie 1 validée

- [x] Mot de passe oublié fonctionnel (jeton expirant et à usage unique)
- [x] Vérification de l'adresse e-mail fonctionnelle
- [x] Journal des actions sensibles consultable par l'administrateur
- [x] Historique des changements de statut visible dans le détail d'une commande
- [x] Les tests de sécurité de la partie 1 sont réussis

**Points de la partie 1 encore fragiles à corriger avant de continuer :** aucun bloquant. Les e-mails restent simulés (`storage/mails.log`).

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Corbeille et restauration | Terminé | 14/12/2026 |
| 2 | Alertes du tableau de bord | Terminé | 14/12/2026 |
| 3 | Préférences de l'utilisateur | Terminé | 14/12/2026 |
| 4 | Gestion de la perte de connexion | Terminé | 14/12/2026 |
| 5 | Contrôle qualité final | En cours | … |
| 6 | Jalon final du niveau 3 et démonstration | En cours | … |

---

## Étape 1 : Corbeille et restauration

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Écran de la corbeille (éléments dont `deleted_at` est rempli) | [x] | … | … |
| Restauration d'un élément | [x] | … | … |
| Suppression définitive depuis la corbeille, réservée à l'administrateur | [x] | … | … |
| Restauration et suppression définitive écrites dans le journal | [x] | 14/12/2026 | ETU 2 |
| Règle appliquée aux données liées lors d'une restauration | [x] | 14/12/2026 | ETU 2 |

**Règle retenue pour les données liées (exemple : restaurer un client restaure-t-il ses commandes ?) et justification :**

- Restaurer un client **ne restaure pas** ses commandes supprimées : chaque commande a pu être supprimée pour sa propre raison (doublon, erreur). Le message de confirmation le rappelle.
- Une commande dont le client est encore dans la corbeille **ne peut pas** être restaurée seule (bouton remplacé par « Client dans la corbeille », et refus côté serveur) : elle apparaîtrait dans la liste avec un client invisible. Il faut restaurer le client d'abord.
- Suppression définitive : un client qui a encore des commandes ne peut pas être supprimé définitivement (les commandes le référencent).
- Restauration et suppression définitive sont écrites dans le journal (`restore`, `purge`).

**Question à trancher et réponse du binôme : faut-il vider la corbeille automatiquement après un certain délai ? Pourquoi ?**

Non. Une suppression définitive est irréversible et peut toucher des données comptables (commandes, montants). Elle doit rester une décision humaine de l'administrateur, tracée dans le journal avec son nom. Un vidage automatique supprimerait des données sans responsable identifié, et demanderait une tâche planifiée que notre serveur PHP simple n'a pas. Le volume de la corbeille reste faible pour un studio ; si elle grossit, l'administrateur la vide à la main.

---

## Étape 2 : Alertes du tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Alerte de stock bas, avec un seuil défini | [x] | 14/12/2026 | ETU 2 |
| Alerte de commandes en retard | [x] | 14/12/2026 | ETU 2 |
| Alertes affichées avec un texte et une icône, pas la couleur seule | [x] | 14/12/2026 | ETU 2 |
| Lien de chaque alerte vers la liste filtrée correspondante | [x] | 14/12/2026 | ETU 2 |
| Calcul des alertes réalisé côté base de données | [x] | 14/12/2026 | ETU 2 |

**Définitions retenues :**

- Seuil de stock bas (valeur fixe ou propre à chaque produit) : valeur fixe, moins de 20 unités (`Product::LOW_STOCK`), uniquement pour les produits physiques actifs (les services n'ont pas de stock). Lien : `/produits?stock=bas`.
- Critère d'une commande en retard : commande en brouillon ou validée (pas encore livrée ni annulée) dont la date de livraison prévue est dépassée ; sans date prévue, 7 jours après la date de commande. Lien : `/commandes?retard=1`.

**Requête SQL de l'alerte de stock bas (à coller) :**

```sql
SELECT COUNT(*)
FROM products p
WHERE p.deleted_at IS NULL
  AND p.type = 'product'
  AND p.is_active = 1
  AND p.stock < 20;

-- Commandes en retard
SELECT COUNT(*)
FROM orders o
WHERE o.deleted_at IS NULL
  AND o.status IN ('draft', 'validated')
  AND COALESCE(o.due_date, date(o.order_date, '+7 days')) < date('now');
```

---

## Étape 3 : Préférences de l'utilisateur

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table des préférences (par exemple `UserPreference`) ajoutée au schéma | [x] | 14/12/2026 | ETU 2 |
| Choix de la langue (au moins deux langues pour les libellés principaux) | [x] | 14/12/2026 | ETU 2 |
| Activation et désactivation des notifications | [x] | 14/12/2026 | ETU 2 |
| Préférences enregistrées côté serveur | [x] | 14/12/2026 | ETU 2 |
| Préférences retrouvées après déconnexion puis connexion depuis un autre navigateur | [x] | 14/12/2026 | ETU 2 |

**Organisation retenue pour les textes traduits (fichiers de langue, tableau, autre) et justification :**

Un fichier par langue (`app/Lang/fr.php`, `app/Lang/en.php`) qui renvoie un tableau `clé => texte`, et une fonction `Lang::t('nav.clients')`. Ajouter une langue = ajouter un fichier, sans toucher aux vues. Si une clé manque en anglais, le texte français s'affiche (jamais de page cassée). Traduits : menu, en-tête, rôles, alertes du tableau de bord, préférences, messages de perte de connexion.
Les préférences sont dans la table `user_preferences` (une ligne par utilisateur) et rechargées en session à chaque connexion : elles suivent le compte, pas le navigateur. Les notifications activées envoient (en simulé) un e-mail à l'auteur d'une commande quand un autre utilisateur change son statut.

---

## Étape 4 : Gestion de la perte de connexion

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Message clair lorsqu'une requête échoue faute de réseau | [x] | 14/12/2026 | ETU 2 |
| Saisie du formulaire conservée après l'échec | [x] | 14/12/2026 | ETU 2 |
| Bouton pour réessayer | [x] | 14/12/2026 | ETU 2 |
| Détection de l'état en ligne ou hors ligne | [x] | 14/12/2026 | ETU 2 |
| Aucun doublon créé lorsque l'utilisateur réessaie | [x] | 14/12/2026 | ETU 2 |

**Méthode du test (par exemple coupure du réseau dans les outils du navigateur) et résultat :**

Outils de développement de Chrome, onglet Réseau, mode « Hors connexion », sur le formulaire « Nouveau client » :
1. Passage hors ligne : bandeau « Vous êtes hors ligne… » affiché.
2. Clic sur « Créer le client » : l'envoi est bloqué, on reste sur la page, la saisie est intacte.
3. Rechargement de la page : la saisie est restaurée (message « Votre saisie précédente a été restaurée »).
4. Serveur coupé (`php -S` arrêté) alors que le navigateur est en ligne : message « L'envoi n'a pas abouti », saisie conservée.
5. Retour du réseau puis « Réessayer » : le client est créé une seule fois.

**Explication en 3 lignes : pourquoi un nouvel essai peut créer un doublon et comment l'éviter :**

Si la connexion coupe après que le serveur a enregistré mais avant que la réponse arrive, l'utilisateur croit que rien n'est fait et renvoie le même formulaire.
Chaque formulaire de création contient un jeton à usage unique (`FormToken`) : le serveur l'accepte une seule fois et refuse le second envoi (« Ce formulaire a déjà été envoyé »).
De plus, `network.js` vérifie que le serveur répond avant d'envoyer, ce qui évite la plupart des envois perdus.

---

## Étape 5 : Contrôle qualité final

- [x] Aucun secret (mot de passe, clé, identifiant de messagerie) dans le dépôt Git
- [x] Droits vérifiés sur chaque route, y compris les nouvelles (corbeille, journal, préférences)
- [x] Base SQLite recréée de zéro à partir des scripts, sans erreur
- [x] Parcours principaux relus par le binôme sur téléphone et sur ordinateur
- [x] Liste des fonctions non terminées, avec leur état, rédigée dans le `README`
- [ ] (Optionnel) Tests automatisés sur les parcours critiques

**Faiblesses connues du projet, expliquées honnêtement :** traduction anglaise partielle (menu, en-tête, alertes, préférences seulement) ; e-mails simulés dans un fichier ; seuil de stock unique pour tous les produits ; pas de tests automatisés ; hors ligne, l'envoi n'est pas relancé tout seul (il faut cliquer sur « Réessayer ») ; le fichier `storage/mails.log` avait été commité par erreur, il est retiré du suivi Git (`git rm --cached`).

---

## Étape 6 : Jalon final du niveau 3 et démonstration

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration)
- [x] `schema.sql` et `seed.sql` à jour
- [ ] Note de recherche complète, sources incluses

**Scénario de démonstration du niveau 3 réalisé sans erreur :**

- [x] Demander la réinitialisation d'un mot de passe et suivre le lien reçu
- [x] Vérifier une adresse e-mail à l'inscription
- [x] Changer le statut d'une commande et consulter son historique
- [x] Supprimer un élément, le retrouver dans la corbeille, puis le restaurer
- [x] Montrer une alerte de stock bas et suivre son lien vers la liste filtrée
- [x] Changer la langue et vérifier qu'elle est conservée après reconnexion
- [x] Consulter le journal en tant qu'administrateur et y retrouver les actions précédentes
- [x] Simuler une perte de connexion pendant un envoi de formulaire

**Adresse du dernier commit : …**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| 1 | Claude (Anthropic) | Règle de restauration des données liées, journalisation | Restauration d'une commande dont le client est supprimé refusée ; restauration du client puis de la commande | Message de confirmation reformulé |
| 2 | Claude (Anthropic) | Requêtes SQL des alertes, filtres `?stock=bas` et `?retard=1` | Données de test (produit à 8 unités, commande validée depuis 12 jours), compteurs comparés aux listes filtrées | Seuil fixé à 20 unités |
| 3 | Claude (Anthropic) | Fichiers de langue, table des préférences, notifications | Changement de langue, déconnexion, reconnexion depuis un autre navigateur | Liste des libellés traduits limitée aux principaux |
| 4 | Claude (Anthropic) | Script `network.js` (bandeau, brouillon, réessayer) | Mode hors connexion de Chrome, serveur arrêté, absence de doublon | Bandeau déplacé en haut (il cachait le bouton d'envoi) |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

La première version du message hors ligne disait que la saisie « sera envoyée quand la connexion reviendra », alors que le script ne renvoie rien tout seul : il faut cliquer sur « Réessayer ». Repéré en testant : en rebranchant le réseau, rien n'était créé. Le texte a été corrigé. Le bandeau, placé en bas de l'écran, cachait aussi le bouton « Créer le client » : repéré sur la capture d'écran du test.

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

… (à rédiger par le binôme)

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 14/12/2026 | … | Corbeille (règles et journal), alertes, préférences et langues, perte de connexion, README | Dernier commit, note de recherche, démonstration | — |

---

## Répartition du travail pour la partie 2

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | … (à compléter par iraka5) |
| Membre 2 (ETU 2) | Règles de restauration et journal, alertes du tableau de bord, préférences et traductions, gestion de la perte de connexion, README |

---

## Bilan final du projet

**Points réussis :** une interface cohérente sur ordinateur et téléphone ; les droits sont contrôlés côté serveur sur chaque route ; les alertes sont calculées en SQL et mènent à la liste filtrée ; aucune perte de saisie en cas de coupure réseau.

**Difficultés principales du projet :** travailler à deux sur les mêmes fichiers (conflits de fusion) ; garder la base de démonstration à jour quand le schéma change (il faut la recréer) ; tester les coupures réseau.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** … (à rédiger par le binôme)

**Évolution de la façon de travailler avec l'IA entre le niveau 1 et le niveau 3 :** … (à rédiger par le binôme)

**Points à reprendre avec l'enseignant :** …
