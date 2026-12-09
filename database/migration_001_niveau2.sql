-- ============================================================
-- Migration 001 — mise à jour d'une base existante (niveau 2)
-- ============================================================
-- À quoi sert ce fichier ?
--   schema.sql + seed.sql créent une base NEUVE déjà à jour (php scripts/init_db.php).
--   Ce fichier met à jour une base créée AVANT ces changements (schéma de la branche
--   development, commit 40ae500) SANS perdre ses clients, articles et ventes.
--
-- Changements apportés :
--   1. products.image           : nouvelle colonne (nom du fichier photo de l'article).
--   2. orders.user_id           : devient facultatif (NULL = commande passée en ligne
--                                 par le client depuis le panier, sans vendeur).
--   3. Données de démonstration : compte client du site + photos des articles.
--
-- Utilisation (UNE seule fois, sur une base de l'ancien schéma ; faire une copie avant) :
--   cp database/database.sqlite database/database.sqlite.avant-migration
--   sqlite3 database/database.sqlite < database/migration_001_niveau2.sql
-- Relancé sur une base déjà migrée : l'étape 1 affiche « duplicate column name: image »
-- (signe que la base est déjà à jour) ; les autres étapes se rejouent sans rien perdre.
-- Testé le 09/12/2026 sur une base de l'ancien schéma : 20 ventes et 58 lignes conservées,
-- colonnes et index identiques à une base neuve (seule la place de « image » diffère :
-- ajoutée en fin de table, ce qui ne change rien car les INSERT nomment leurs colonnes).
-- ============================================================

-- SQLite ne sait pas retirer un NOT NULL avec ALTER TABLE : la table orders est
-- reconstruite (méthode officielle : nouvelle table, copie, échange des noms).
-- Les clés étrangères sont coupées PENDANT la reconstruction : sinon la suppression
-- de l'ancienne table orders effacerait en cascade toutes les lignes de vente
-- (order_lines … ON DELETE CASCADE). Ce PRAGMA doit être placé hors transaction.
PRAGMA foreign_keys = OFF;

BEGIN TRANSACTION;

-- ---------- 1. Photo de l'article ----------
ALTER TABLE products ADD COLUMN image TEXT;

-- ---------- 2. Vendeur facultatif sur une vente ----------
CREATE TABLE orders_nouvelle (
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
-- Copie à l'identique : les numéros de vente (id) sont conservés, donc order_lines reste valide
INSERT INTO orders_nouvelle (id, customer_id, user_id, statut, total, created_at, deleted_at)
    SELECT id, customer_id, user_id, statut, total, created_at, deleted_at FROM orders;
DROP TABLE orders;
ALTER TABLE orders_nouvelle RENAME TO orders;
-- Les index disparaissent avec l'ancienne table : on les recrée
CREATE INDEX IF NOT EXISTS idx_orders_created_at ON orders(created_at);
CREATE INDEX IF NOT EXISTS idx_orders_customer ON orders(customer_id);

-- ---------- 3. Données de démonstration ----------
-- Compte client du site : mialy.rabe@mail.mg / « motdepasse » (seulement s'il n'a pas déjà un mot de passe)
UPDATE customers SET password_hash = '$2y$10$3PzGxn3D2I345bmJEdbncOAYlKiP3D.3Of0NEZCgEBM7vcc4QNjWq'
WHERE email = 'mialy.rabe@mail.mg' AND password_hash IS NULL;

-- Photos des articles (fichiers dans public/images/produits/, crédits sur /credits-photos).
-- Si un fichier est absent, le site affiche la photo de la catégorie : pas d'image cassée.
UPDATE products SET image = 'croquettes-chien.jpg' WHERE nom = 'Croquettes chien 3kg';
UPDATE products SET image = 'croquettes-chat.jpg' WHERE nom = 'Croquettes chat 1.5kg';
UPDATE products SET image = 'patee-chien.jpg' WHERE nom = 'Pâtée chien x12';
UPDATE products SET image = 'patee-chat.jpg' WHERE nom = 'Pâtée chat x12';
UPDATE products SET image = 'croquettes-chiot.jpg' WHERE nom = 'Croquettes chiot 2kg';
UPDATE products SET image = 'croquettes-senior.jpg' WHERE nom = 'Croquettes senior 3kg';
UPDATE products SET image = 'laisse.jpg' WHERE nom = 'Laisse nylon 1m';
UPDATE products SET image = 'collier-cuir.jpg' WHERE nom = 'Collier cuir';
UPDATE products SET image = 'gamelle.jpg' WHERE nom = 'Gamelle inox';
UPDATE products SET image = 'jouet-corde.jpg' WHERE nom = 'Jouet corde';
UPDATE products SET image = 'lit-chat.jpg' WHERE nom = 'Lit pour chat';
UPDATE products SET image = 'antiparasitaire-chat.jpg' WHERE nom = 'Antiparasitaire chat';
UPDATE products SET image = 'brosse.jpg' WHERE nom = 'Brosse démêlante';
UPDATE products SET image = 'poisson-rouge.jpg' WHERE nom = 'Flocons poisson rouge';
UPDATE products SET image = 'chaton-tigre.jpg' WHERE nom = 'Chaton tigré';
UPDATE products SET image = 'chiot-berger.jpg' WHERE nom = 'Chiot berger';
UPDATE products SET image = 'lapin-nain.jpg' WHERE nom = 'Lapin nain';
UPDATE products SET image = 'hamster.jpg' WHERE nom = 'Hamster';
UPDATE products SET image = 'cage-rongeur.jpg' WHERE nom = 'Cage pour rongeur';
UPDATE products SET image = 'litiere-chat.jpg' WHERE nom = 'Litière chat 10L';
UPDATE products SET image = 'collier-anti-puces.jpg' WHERE nom = 'Collier anti-puces';

COMMIT;

-- Contrôle d'intégrité après la reconstruction : aucune ligne ne doit être listée
PRAGMA foreign_keys = ON;
PRAGMA foreign_key_check;
