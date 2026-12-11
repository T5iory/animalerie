-- ============================================================
-- Migration 002 — sécurité du compte et traçabilité (niveau 3, partie 1)
-- ============================================================
-- À quoi sert ce fichier ?
--   schema.sql crée une base NEUVE déjà à jour (php scripts/init_db.php).
--   Ce fichier met à jour une base du niveau 2 SANS perdre ses données.
--
-- Changements :
--   1. users.email_verified_at : les comptes existants sont considérés comme vérifiés,
--      car ils ont été créés avant la règle (sinon tout le monde serait bloqué).
--   2. Tables password_resets, email_verifications, audit_log, order_status_history.
--   L'historique des anciennes ventes reste vide : on n'invente pas des dates inconnues.
--
-- Utilisation (UNE seule fois, après une copie de sauvegarde) :
--   cp database/database.sqlite database/database.sqlite.avant-migration
--   sqlite3 -bail database/database.sqlite < database/migration_002_niveau3.sql
--   sqlite3 -bail database/database.sqlite < database/migration_003_niveau3_p2.sql
-- Relancé sur une base déjà migrée : « duplicate column name », et rien n'est changé.
-- ============================================================

BEGIN;

ALTER TABLE users ADD COLUMN email_verified_at TEXT;
UPDATE users SET email_verified_at = datetime('now','localtime');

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

COMMIT;
