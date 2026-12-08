-- ============================================================
-- Animalerie « Patte & Compagnie » — Schéma SQLite
-- ============================================================
-- Choix :
--  * Suppression logique (deleted_at) pour customers et products
--    afin de ne pas casser l'historique des ventes.
--  * Prix unitaire figé dans order_lines au moment de la vente.
--  * Contraintes CHECK pour garantir stock >= 0 et prix >= 0.
-- ============================================================

PRAGMA foreign_keys = ON;

-- ---------- Utilisateurs (rôles) ----------
CREATE TABLE IF NOT EXISTS users (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    nom           TEXT NOT NULL,
    email         TEXT NOT NULL UNIQUE,
    password_hash TEXT NOT NULL,
    role          TEXT NOT NULL CHECK (role IN ('vendeur','gestionnaire','admin')),
    created_at    TEXT NOT NULL DEFAULT (datetime('now','localtime'))
);

-- ---------- Clients ----------
CREATE TABLE IF NOT EXISTS customers (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    nom        TEXT NOT NULL,
    prenom     TEXT NOT NULL,
    telephone  TEXT NOT NULL,
    email      TEXT,
    adresse    TEXT,
    -- Mot de passe du compte client sur le site (facultatif : panier / commandes en ligne)
    password_hash TEXT,
    created_at TEXT NOT NULL DEFAULT (datetime('now','localtime')),
    deleted_at TEXT
);

-- ---------- Catégories ----------
CREATE TABLE IF NOT EXISTS categories (
    id   INTEGER PRIMARY KEY AUTOINCREMENT,
    nom  TEXT NOT NULL UNIQUE
);

-- ---------- Articles ----------
CREATE TABLE IF NOT EXISTS products (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    nom          TEXT NOT NULL,
    description  TEXT,
    prix         REAL NOT NULL CHECK (prix >= 0),
    stock        INTEGER NOT NULL DEFAULT 0 CHECK (stock >= 0),
    disponible   INTEGER NOT NULL DEFAULT 1 CHECK (disponible IN (0,1)),
    category_id  INTEGER NOT NULL REFERENCES categories(id),
    -- Nom du fichier photo dans public/images/produits/ (facultatif : sinon photo de la catégorie)
    image        TEXT,
    created_at   TEXT NOT NULL DEFAULT (datetime('now','localtime')),
    deleted_at   TEXT
);

-- ---------- Ventes ----------
CREATE TABLE IF NOT EXISTS orders (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    customer_id INTEGER NOT NULL REFERENCES customers(id),
    -- Vendeur qui a saisi la vente ; NULL = commande passée en ligne par le client
    user_id    INTEGER REFERENCES users(id),
    statut     TEXT NOT NULL DEFAULT 'en_cours'
               CHECK (statut IN ('en_cours','payee','annulee')),
    total      REAL NOT NULL DEFAULT 0 CHECK (total >= 0),
    created_at TEXT NOT NULL DEFAULT (datetime('now','localtime')),
    deleted_at TEXT
);
CREATE INDEX IF NOT EXISTS idx_orders_created_at ON orders(created_at);
CREATE INDEX IF NOT EXISTS idx_orders_customer ON orders(customer_id);

-- ---------- Lignes de vente ----------
CREATE TABLE IF NOT EXISTS order_lines (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    order_id    INTEGER NOT NULL REFERENCES orders(id) ON DELETE CASCADE,
    product_id  INTEGER NOT NULL REFERENCES products(id),
    quantite    INTEGER NOT NULL CHECK (quantite > 0),
    prix_unitaire REAL NOT NULL CHECK (prix_unitaire >= 0)
);
CREATE INDEX IF NOT EXISTS idx_order_lines_order ON order_lines(order_id);
