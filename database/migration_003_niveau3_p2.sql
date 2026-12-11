-- ============================================================
-- Migration 003 — confort et robustesse (niveau 3, partie 2)
-- ============================================================
-- Changements :
--   1. products.seuil_alerte : seuil de stock bas propre à chaque article (5 par défaut).
--   2. Tables user_preferences et submission_tokens.
--   3. Index pour les alertes (ventes en retard, stock bas).
--
-- Utilisation : UNE seule fois, APRÈS la migration 002 (commandes en tête de ce fichier-là).
-- Relancé sur une base déjà migrée : « duplicate column name », et rien n'est changé.
-- ============================================================

BEGIN;

ALTER TABLE products ADD COLUMN seuil_alerte INTEGER NOT NULL DEFAULT 5 CHECK (seuil_alerte >= 0);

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

COMMIT;
