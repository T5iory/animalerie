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
    -- NULL = adresse pas encore vérifiée (ventes et mot de passe bloqués)
    email_verified_at TEXT,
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
    -- « Stock bas » quand stock <= seuil_alerte
    seuil_alerte INTEGER NOT NULL DEFAULT 5 CHECK (seuil_alerte >= 0),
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

-- ---------- Mot de passe oublié ----------
-- Seul le haché du jeton est gardé ; used_at rempli = jeton déjà utilisé ou annulé.
CREATE TABLE IF NOT EXISTS password_resets (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id    INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    token_hash TEXT NOT NULL UNIQUE,
    expires_at TEXT NOT NULL,
    used_at    TEXT,
    created_at TEXT NOT NULL DEFAULT (datetime('now','localtime'))
);
CREATE INDEX IF NOT EXISTS idx_password_resets_user ON password_resets(user_id, created_at);

-- ---------- Vérification de l'adresse e-mail ----------
CREATE TABLE IF NOT EXISTS email_verifications (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id    INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    -- NULL = vérifier l'adresse actuelle ; sinon, adresse demandée, pas encore active
    nouvelle_adresse TEXT,
    token_hash TEXT NOT NULL UNIQUE,
    expires_at TEXT NOT NULL,
    used_at    TEXT,
    created_at TEXT NOT NULL DEFAULT (datetime('now','localtime'))
);
CREATE INDEX IF NOT EXISTS idx_email_verifications_user ON email_verifications(user_id, created_at);

-- ---------- Journal des actions sensibles ----------
CREATE TABLE IF NOT EXISTS audit_log (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    -- NULL = personne non connectée (connexion échouée, mot de passe oublié)
    user_id    INTEGER REFERENCES users(id),
    action     TEXT NOT NULL,
    cible_type TEXT,
    cible_id   INTEGER,
    details    TEXT,
    ip         TEXT,
    created_at TEXT NOT NULL DEFAULT (datetime('now','localtime'))
);
CREATE INDEX IF NOT EXISTS idx_audit_log_created_at ON audit_log(created_at);
CREATE INDEX IF NOT EXISTS idx_audit_log_action ON audit_log(action, created_at);
CREATE INDEX IF NOT EXISTS idx_audit_log_user ON audit_log(user_id, created_at);

-- ---------- Historique des statuts de vente ----------
CREATE TABLE IF NOT EXISTS order_status_history (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    order_id       INTEGER NOT NULL REFERENCES orders(id) ON DELETE CASCADE,
    -- NULL = création de la vente
    ancien_statut  TEXT CHECK (ancien_statut IN ('en_cours','payee','annulee')),
    nouveau_statut TEXT NOT NULL CHECK (nouveau_statut IN ('en_cours','payee','annulee')),
    -- NULL = commande passée en ligne par le client
    user_id        INTEGER REFERENCES users(id),
    created_at     TEXT NOT NULL DEFAULT (datetime('now','localtime'))
);
CREATE INDEX IF NOT EXISTS idx_order_status_history_order ON order_status_history(order_id, created_at);

-- ---------- Préférences de l'utilisateur ----------
CREATE TABLE IF NOT EXISTS user_preferences (
    user_id         INTEGER PRIMARY KEY REFERENCES users(id) ON DELETE CASCADE,
    langue          TEXT NOT NULL DEFAULT 'fr' CHECK (langue IN ('fr','mg')),
    notifications   INTEGER NOT NULL DEFAULT 0 CHECK (notifications IN (0,1)),
    -- Jour du dernier e-mail d'alertes : un par jour au plus
    derniere_alerte TEXT,
    updated_at      TEXT NOT NULL DEFAULT (datetime('now','localtime'))
);

-- ---------- Jetons de formulaire (protection contre les doublons) ----------
CREATE TABLE IF NOT EXISTS submission_tokens (
    jeton       TEXT PRIMARY KEY,
    user_id     INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    route       TEXT NOT NULL,
    -- Vente ou client créé par le premier envoi
    resultat_id INTEGER NOT NULL,
    created_at  TEXT NOT NULL DEFAULT (datetime('now','localtime'))
);
CREATE INDEX IF NOT EXISTS idx_submission_tokens_created_at ON submission_tokens(created_at);

-- ---------- Index des alertes ----------
CREATE INDEX IF NOT EXISTS idx_orders_statut_date ON orders(statut, created_at);
CREATE INDEX IF NOT EXISTS idx_products_stock ON products(stock);
