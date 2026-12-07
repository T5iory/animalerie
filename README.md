# Animalerie Patte & Compagnie

Application web de gestion d’une animalerie réalisée avec PHP, FlightPHP, SQLite et PDO.

## Fonctionnalités actuelles

- Inscription avec e-mail unique et mot de passe haché.
- Connexion avec messages génériques et limite simple des tentatives.
- Déconnexion avec destruction de la session.
- Liste paginée des produits.
- Produits filtrés par catégorie.
- Liste paginée des clients.
- Page de détail d’un client avec ses ventes.
- Page 404 personnalisée pour un identifiant de client inexistant.
- Messages flash de succès et d’erreur.
- États explicites pour les listes vides.

## Prérequis

- Linux Ubuntu 24.04 ou environnement compatible
- PHP 8.2 ou compatible
- Extensions PHP : `pdo_sqlite`, `sqlite3`
- Composer
- SQLite CLI

Vérifier l’installation :

```bash
php -v
composer --version
php -m | grep -iE '^PDO$|^pdo_sqlite$|^sqlite3$'
```

Installer les dépendances sur Ubuntu si nécessaire :

```bash
sudo apt-get update
sudo apt-get install -y php-cli php-mbstring php-xml php-curl php-sqlite3 composer unzip sqlite3
```

## Installation du projet

```bash
cd /chemin/vers/animalerie
composer install
```

Le dossier `vendor/` est ignoré par Git et est recréé avec Composer.

## Configuration SQLite

La connexion est définie dans `app/config/config.php` :

```php
'database' => [
    'file_path' => __DIR__ . $ds . '..' . $ds . 'database.sqlite',
],
```

La configuration doit correspondre au chemin attendu par `app/config/services.php` :

```php
$dsn = 'sqlite:' . $config['database']['file_path'];
```

## Création de la base SQLite

Depuis la racine du projet :

```bash
rm -f app/database.sqlite
sqlite3 app/database.sqlite < schema.sql
sqlite3 app/database.sqlite < seed.sql
```

La première commande supprime une ancienne base locale si elle existe. Elle est utile pour repartir avec des données propres.

Pour vérifier les tables :

```bash
sqlite3 app/database.sqlite '.tables'
```

Pour vérifier les données principales :

```bash
sqlite3 app/database.sqlite "SELECT count(*) FROM users;"
sqlite3 app/database.sqlite "SELECT count(*) FROM customers;"
sqlite3 app/database.sqlite "SELECT count(*) FROM products;"
sqlite3 app/database.sqlite "SELECT count(*) FROM orders;"
```

## Lancement de l’application

Depuis la racine du projet :

```bash
composer start
```

Ou directement :

```bash
php -S localhost:8000 -t public
```

Puis ouvrir :

```text
http://localhost:8000
```

Si le port `8000` est déjà utilisé :

```bash
php -S localhost:8080 -t public
```

Puis ouvrir `http://localhost:8080`.

## Comptes de démonstration

Les mots de passe sont présents dans `seed.sql` uniquement sous forme de hachages. Les mots de passe de démonstration sont :

| Rôle | E-mail | Mot de passe |
|---|---|---|
| Vendeur | `mialy@patte.fr` | `motdepasse` |
| Gestionnaire | `hery@patte.fr` | `motdepasse` |
| Administrateur | `admin@patte.fr` | `motdepasse` |
| Visiteur test | `visiteur@patte.fr` | `test1234` |

Pour ajouter un autre utilisateur, utiliser la page :

```text
/inscription
```

Les nouveaux comptes sont créés avec le rôle `vendeur`.

## Routes principales

| URL | Description |
|---|---|
| `/` | Accueil et catégories |
| `/inscription` | Inscription |
| `/connexion` | Connexion |
| `/deconnexion` | Déconnexion |
| `/produit?page=1` | Liste paginée des produits |
| `/categorie/1?page=1` | Produits d’une catégorie |
| `/clients?page=1` | Liste paginée des clients |
| `/client/1` | Détails et ventes d’un client |

## Structure utile

```text
app/
├── controllers/  Contrôle des routes
├── models/       Accès à la base SQLite
├── views/        Pages HTML
└── config/       Configuration, routes et services

public/           Document racine du serveur
schema.sql        Création des tables
seed.sql          Données de démonstration
app/database.sqlite Base SQLite locale
```

## Sécurité

- Requêtes préparées avec PDO pour éviter les injections SQL.
- Mots de passe enregistrés avec `password_hash()`.
- Vérification avec `password_verify()`.
- E-mail unique en base de données.
- Jeton CSRF sur les formulaires d’authentification.
- Messages de connexion génériques.
- Limite simple de tentatives de connexion.
- Session PHP détruite lors de la déconnexion.
- Sorties HTML échappées avec `htmlspecialchars()`.

## Réinitialiser les données

Pour recréer une base complètement propre :

```bash
rm -f app/database.sqlite
sqlite3 app/database.sqlite < schema.sql
sqlite3 app/database.sqlite < seed.sql
```

## Dépannage

### `could not find driver`

Vérifier :

```bash
php -m | grep -i sqlite
```

Réinstaller si nécessaire :

```bash
sudo apt-get install -y php-sqlite3
```

### `Address already in use`

Un autre serveur utilise le port demandé :

```bash
php -S localhost:8080 -t public
```

### `database is locked`

Fermer les autres accès SQLite encore ouverts, puis relancer l’application.
