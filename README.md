# Animalerie Patte & Compagnie

Application web de gestion d’une animalerie réalisée avec PHP, FlightPHP, SQLite et PDO.

## Fonctionnalités

Répartition du binôme (détail dans `docs/todo-A.md` et `docs/todo-B.md`) :

**Membre A (Tsiory)** : base de données, authentification, lecture des clients, ventes, tableau de bord (requêtes), administration, README.

- Schéma SQLite (`database/schema.sql`) : contraintes `NOT NULL`, `UNIQUE`, `CHECK`, clés étrangères (activées à chaque connexion).
- Inscription avec e-mail unique, mot de passe haché et rôle imposé (`vendeur`).
- Connexion avec message générique et limite de tentatives (5 échecs → 15 min de blocage).
- Déconnexion avec destruction de la session.
- Liste paginée des clients, détail avec ses ventes et leurs lignes (une seule requête jointe, pas de N+1), page 404.
- Ventes : création avec plusieurs lignes, prix unitaire figé, total calculé côté serveur, **transaction PDO** (vente + lignes + baisse du stock, ou rien), refus clair si le stock est insuffisant.
- Liste des ventes filtrée par statut, période et client, triable par colonne (n°, date, client, statut, total ; liste blanche côté serveur), avec pagination ; détail avec ses lignes ; annulation qui remet le stock.
- Requêtes du tableau de bord (`DashboardModel`) : CA et ventes du jour, CA de la période, ventes en attente (« en cours »), article le plus vendu, CA par jour. Mêmes règles que la liste des ventes, donc les totaux se recoupent (chaque chiffre a un lien « vérifier » vers la liste filtrée).
- Administration des comptes : changement de rôle (admin), sans pouvoir retirer le dernier administrateur.
- Niveau 3 : mot de passe oublié, vérification de l'e-mail, enregistrement du journal, historique des statuts, alertes, préférences, protection contre les doublons.

**Membre B (Sanda)** : écriture des clients, articles et filtres, profil, design, droits par rôle, données de démo.

- Création, modification, suppression logique et restauration des clients (corbeille).
- Articles et catégories : liste, détail, formulaires, suppression logique, stock.
- Tri, recherche et filtres conservés sur les listes.
- Protection de chaque route selon le rôle (`exigerDroit()`, matrice `DROITS` dans `app/utils/helpers.php`), menu construit depuis la même matrice.
- Profil : modification des informations et du mot de passe (ancien mot de passe exigé, rôle non modifiable).
- Tableau de bord (affichage et graphique), catalogue public, panier et comptes clients du site.
- Niveau 3 : écrans et droits des fonctions ci-dessus, corbeille, traductions (français, malgache), envoi des formulaires malgré une coupure de réseau.
- Charte graphique, données de démonstration (`database/seed.sql`), script `scripts/init_db.php`.

## Droits par rôle

| Action | Vendeur | Gestionnaire | Admin |
|---|:-:|:-:|:-:|
| Voir, créer, modifier les clients | ✔ | ✔ | ✔ |
| Supprimer / restaurer un client | | ✔ | ✔ |
| Mot de passe web d'un client | | ✔ | ✔ |
| Voir les ventes | ✔ | ✔ | ✔ |
| Enregistrer une vente | ✔ | ✔ | |
| Changer le statut d'une vente (payée, annulée) | | ✔ | |
| Voir les articles | ✔ | ✔ | ✔ |
| Gérer articles et catégories | | ✔ | |
| Tableau de bord | | ✔ | ✔ |
| Comptes et rôles | | | ✔ |
| Supprimer définitivement (corbeille) | | | ✔ |
| Journal des actions | | | ✔ |

Tant que son adresse e-mail n'est pas vérifiée, un compte peut se connecter et consulter, mais pas enregistrer de vente ni changer son mot de passe.

Le rôle est relu en base à chaque requête : un changement fait par l'administrateur s'applique immédiatement.

## Prérequis

- PHP 8.2 ou compatible, avec l’extension `pdo_sqlite`
- Composer

```bash
php -v
composer --version
php -m | grep -i pdo_sqlite
```

Sur Ubuntu, si nécessaire :

```bash
sudo apt-get install -y php-cli php-mbstring php-xml php-sqlite3 composer unzip
```

## Installation

```bash
cd /chemin/vers/animalerie
composer install
cp app/config/config_sample.php app/config/config.php
php scripts/init_db.php
```

- `vendor/`, `app/config/config.php` et la base `database/database.sqlite` ne sont pas suivis par Git : chacun les recrée avec ces commandes.
- `scripts/init_db.php` recrée la base depuis `database/schema.sql` et les fichiers `database/seed*.sql`. L’ancienne base est d’abord copiée dans `database/database.sqlite.bak`.
- Base déjà existante, créée avant le niveau 2 (sans la colonne `products.image`) et dont on veut garder les données : appliquer une fois `database/migration_001_niveau2.sql` (`sqlite3 database/database.sqlite < database/migration_001_niveau2.sql`, après une copie de sauvegarde). Le détail des changements est en tête du fichier.
- Base du niveau 2 dont on veut garder les données : après une copie de sauvegarde, appliquer une fois les deux migrations du niveau 3, dans cet ordre :

```bash
cp database/database.sqlite database/database.sqlite.avant-migration
sqlite3 -bail database/database.sqlite < database/migration_002_niveau3.sql
sqlite3 -bail database/database.sqlite < database/migration_003_niveau3_p2.sql
```

## Lancement

```bash
composer start
```

Puis ouvrir `http://localhost:8000`. Si le port est pris : `php -S localhost:8080 -t public`, et mettre la même adresse dans `app.url` (`app/config/config.php`), car elle sert à écrire les liens des e-mails.

## E-mails simulés

Aucun e-mail ne part vraiment : chaque message est ajouté à la fin de `storage/mails.log`. C'est là qu'on trouve les liens de réinitialisation et de vérification.

```bash
tail -n 20 storage/mails.log
```

Le dossier `storage/` est créé au premier envoi. Il est hors de `public/` et ignoré par Git, car il contient des liens utilisables. Pour un envoi réel, seule la fonction `envoyerEmail()` (`app/utils/helpers.php`) serait à changer.

| Message | Quand | Validité du lien |
|---|---|---|
| Réinitialisation du mot de passe | demande sur `/mot-de-passe-oublie` | 30 minutes, une seule fois |
| Confirmation de l'adresse | inscription, renvoi, changement d'adresse | 24 heures, une seule fois |
| Alertes du jour | connexion, si les notifications sont activées | — |

Au maximum 3 liens par heure et par compte.

## Langues

Français et malgache, au choix dans `/profil` (menu, titres, boutons, messages, tableau de bord). Les textes sont dans `app/lang/fr.php` et `app/lang/mg.php` ; une traduction absente s'affiche en français.

## Comptes de démonstration

Les mots de passe ne sont présents dans `database/seed.sql` que sous forme de hachages.

| Compte | E-mail | Mot de passe | Page de connexion |
|---|---|---|---|
| Vendeur | `mialy@patte.fr` | `motdepasse` | `/connexion` |
| Gestionnaire | `hery@patte.fr` | `motdepasse` | `/connexion` |
| Administrateur | `admin@patte.fr` | `motdepasse` | `/connexion` |
| Vendeur de test (application en malgache) | `visiteur@patte.fr` | `test1234` | `/connexion` |
| Vendeur à l'adresse **non vérifiée** | `nouveau@patte.fr` | `motdepasse` | `/connexion` |
| Client du site | `mialy.rabe@mail.mg` | `motdepasse` | `/client/connexion` |

Les comptes de l’équipe (`users`) et les comptes clients du site (`customers`) sont séparés : un compte de l’équipe ne peut pas se connecter comme client, et inversement.

## Routes principales

| URL | Description |
|---|---|
| `/` | Accueil et catalogue public |
| `/inscription`, `/connexion` | Inscription et connexion de l’équipe |
| `/mot-de-passe-oublie`, `/reinitialiser/@jeton` | Réinitialisation du mot de passe |
| `/verifier-email/@jeton` | Confirmation d'une adresse e-mail |
| `/clients` | Clients (liste, détail, formulaires) |
| `/ventes` | Ventes (liste filtrée, détail, `/ventes/nouvelle`) |
| `/articles`, `/categories` | Articles et catégories |
| `/ventes?retard=1`, `/articles?stock=bas` | Listes ouvertes par les alertes |
| `/tableau-de-bord` | Tableau de bord et alertes (gestionnaire, admin) |
| `/comptes` | Comptes de l’équipe (admin) |
| `/admin/journal` | Journal des actions sensibles (admin) |
| `/profil` | Profil et préférences de l’utilisateur connecté |
| `/corbeille` | Clients et articles supprimés |
| `/panier` | Panier du site public |
| `/client/connexion`, `/client/inscription`, `/client/mon-compte` | Espace client du site |
| `/bonjour/@nom` | Route de test de l’étape 3 |

## Règles métier

- **Stock** : baisse à l’enregistrement d’une vente, dans la même transaction ; la baisse est conditionnelle (`stock >= quantité`), donc le stock ne devient jamais négatif, même avec deux ventes simultanées. Une annulation remet les articles en stock.
- **Statuts** : `en cours → payée`, `en cours → annulée`, `payée → annulée`. Une vente annulée ne change plus.
- **Historique des statuts** : la création et chaque changement sont enregistrés (qui, quand) dans la même transaction que le statut.
- **Alertes** : stock bas quand `stock <= seuil_alerte` (seuil propre à chaque article, 5 par défaut) ; vente en retard quand elle est « en cours » depuis plus de 48 heures.
- **Doublons** : le jeton du formulaire est enregistré avec la vente ou le client créé ; un deuxième envoi renvoie vers l’élément existant.
- **Commande en ligne** : créée par le client depuis le panier, statut « en cours » (payée au retrait), sans vendeur (`user_id` vide).
- **Chiffre d’affaires** : ventes « payée » uniquement. Nombre de ventes et article le plus vendu : toutes sauf « annulée ». Ventes en attente : statut « en cours » sur la période choisie (7, 14 ou 30 jours).
- **Pagination** : toutes les listes affichent 10 éléments par page (`PAR_PAGE` dans `app/utils/helpers.php`), calculés par la base (`LIMIT` / `OFFSET`) ; les filtres et le tri sont conservés en changeant de page, et une page hors limites est ramenée à la dernière.
- **Suppression** : logique (`deleted_at`) pour les clients et les articles, afin de garder l’historique des ventes ; une catégorie n’est supprimable que si aucun article n’y est rattaché.

## Structure

```text
app/
├── config/       Configuration, routes et services
├── controllers/  Contrôle des routes
├── middlewares/  En-têtes de sécurité (CSP, etc.)
├── models/       Accès à la base SQLite
├── utils/        Fonctions communes, droits par rôle
└── views/        Pages HTML
database/         Schéma, données de démonstration, migration, base locale
docs/             Charte, maquettes, note de recherche, TODO du binôme
public/           Document racine du serveur (CSS, JS, images)
scripts/          init_db.php
```

## Sécurité

- Requêtes préparées avec PDO ; colonnes de tri sur liste blanche.
- Mots de passe hachés (`password_hash()` / `password_verify()`), jamais en session.
- Jeton CSRF sur tous les formulaires POST, jeton à usage unique contre le double envoi.
- Messages de connexion génériques et limite de tentatives (équipe et clients).
- Identifiant de session régénéré à la connexion, session détruite à la déconnexion.
- Droits vérifiés côté serveur sur chaque route, GET comme POST ; le rôle ne vient jamais du formulaire.
- Jetons des e-mails tirés au hasard (256 bits), stockés hachés, à durée limitée et à usage unique ; même réponse (texte et durée) que l’adresse soit connue ou non.
- Adresse des liens fixée dans la configuration, jamais lue dans la requête.
- Journal sans mot de passe ni jeton : les clés sensibles sont retirées avant l’écriture.
- Un client ne voit que ses propres commandes (changer l’id dans l’URL renvoie une 404).
- Redirections limitées aux chemins internes du site (pas de redirection ouverte).
- Sorties HTML échappées avec `e()` ; erreurs techniques jamais affichées à l’utilisateur.

## Fonctions non terminées ou limitées

| Fonction | État |
|---|---|
| Envoi réel des e-mails | Simulé dans `storage/mails.log` |
| Mot de passe oublié pour les clients du site | Non fait : seulement pour l’équipe |
| Traduction | Partielle : les libellés des formulaires et le site public restent en français ; malgache à relire |
| Réinitialisation du mot de passe | Les sessions déjà ouvertes sur d’autres appareils ne sont pas fermées |
| Limite de tentatives de connexion | Par session : elle repart de zéro si on efface ses cookies |
| Alertes par e-mail | Envoyées à la connexion (pas de tâche planifiée) |

## Dépannage

- **`could not find driver`** : installer `php-sqlite3`, puis vérifier avec `php -m | grep -i sqlite`.
- **`no such table`** ou **`no such column`** : la base est absente ou ancienne. Lancer `php scripts/init_db.php` (base neuve) ou appliquer les migrations (voir Installation).
- **`Config file not found`** : copier `app/config/config_sample.php` vers `app/config/config.php`.
- **`Address already in use`** : changer de port, `php -S localhost:8080 -t public`.
