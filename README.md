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

**Membre B (Sanda)** : écriture des clients, articles et filtres, profil, design, droits par rôle, données de démo.

- Création, modification, suppression logique et restauration des clients (corbeille).
- Articles et catégories : liste, détail, formulaires, suppression logique, stock.
- Tri, recherche et filtres conservés sur les listes.
- Protection de chaque route selon le rôle (`exigerDroit()`, matrice `DROITS` dans `app/utils/helpers.php`), menu construit depuis la même matrice.
- Profil : modification des informations et du mot de passe (ancien mot de passe exigé, rôle non modifiable).
- Tableau de bord (affichage et graphique), catalogue public, panier et comptes clients du site.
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
| Voir les articles | ✔ | ✔ | |
| Gérer articles et catégories | | ✔ | |
| Tableau de bord | | ✔ | |
| Comptes et rôles | | | ✔ |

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
- `scripts/init_db.php` recrée la base depuis `database/schema.sql` et `database/seed.sql`. L’ancienne base est d’abord copiée dans `database/database.sqlite.bak`.
- Base déjà existante, créée avant le niveau 2 (sans la colonne `products.image`) et dont on veut garder les données : appliquer une fois `database/migration_001_niveau2.sql` (`sqlite3 database/database.sqlite < database/migration_001_niveau2.sql`, après une copie de sauvegarde). Le détail des changements est en tête du fichier.

## Lancement

```bash
composer start
```

Puis ouvrir `http://localhost:8000`. Si le port est pris : `php -S localhost:8080 -t public`.

## Comptes de démonstration

Les mots de passe ne sont présents dans `database/seed.sql` que sous forme de hachages.

| Compte | E-mail | Mot de passe | Page de connexion |
|---|---|---|---|
| Vendeur | `mialy@patte.fr` | `motdepasse` | `/connexion` |
| Gestionnaire | `hery@patte.fr` | `motdepasse` | `/connexion` |
| Administrateur | `admin@patte.fr` | `motdepasse` | `/connexion` |
| Vendeur de test | `visiteur@patte.fr` | `test1234` | `/connexion` |
| Client du site | `mialy.rabe@mail.mg` | `motdepasse` | `/client/connexion` |

Les comptes de l’équipe (`users`) et les comptes clients du site (`customers`) sont séparés : un compte de l’équipe ne peut pas se connecter comme client, et inversement.

## Routes principales

| URL | Description |
|---|---|
| `/` | Accueil et catalogue public |
| `/inscription`, `/connexion` | Inscription et connexion de l’équipe |
| `/clients` | Clients (liste, détail, formulaires) |
| `/ventes` | Ventes (liste filtrée, détail, `/ventes/nouvelle`) |
| `/articles`, `/categories` | Articles et catégories |
| `/tableau-de-bord` | Tableau de bord (gestionnaire) |
| `/comptes` | Comptes de l’équipe (admin) |
| `/profil` | Profil de l’utilisateur connecté |
| `/corbeille` | Clients et articles supprimés |
| `/panier` | Panier du site public |
| `/client/connexion`, `/client/inscription`, `/client/mon-compte` | Espace client du site |
| `/bonjour/@nom` | Route de test de l’étape 3 |

## Règles métier

- **Stock** : baisse à l’enregistrement d’une vente, dans la même transaction ; la baisse est conditionnelle (`stock >= quantité`), donc le stock ne devient jamais négatif, même avec deux ventes simultanées. Une annulation remet les articles en stock.
- **Statuts** : `en cours → payée`, `en cours → annulée`, `payée → annulée`. Une vente annulée ne change plus.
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
- Un client ne voit que ses propres commandes (changer l’id dans l’URL renvoie une 404).
- Redirections limitées aux chemins internes du site (pas de redirection ouverte).
- Sorties HTML échappées avec `e()` ; erreurs techniques jamais affichées à l’utilisateur.

## Dépannage

- **`could not find driver`** : installer `php-sqlite3`, puis vérifier avec `php -m | grep -i sqlite`.
- **`no such table`** : la base est vide ou absente, lancer `php scripts/init_db.php`.
- **`Config file not found`** : copier `app/config/config_sample.php` vers `app/config/config.php`.
- **`Address already in use`** : changer de port, `php -S localhost:8080 -t public`.
