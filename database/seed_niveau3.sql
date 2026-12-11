-- ============================================================
-- Données de démonstration du niveau 3 (sécurité du compte et traçabilité)
-- ============================================================
-- Chargé après seed.sql par scripts/init_db.php, dès que schema.sql contient les tables
-- du niveau 3. Compte NON vérifié : nouveau@patte.fr / « motdepasse ».
-- ============================================================

-- ---------- Adresses vérifiées : tous les comptes de démo, sauf un ----------
UPDATE users SET email_verified_at = created_at;
INSERT INTO users (nom, email, password_hash, role, email_verified_at) VALUES
('Soa Nouvelle', 'nouveau@patte.fr', '$2y$10$3PzGxn3D2I345bmJEdbncOAYlKiP3D.3Of0NEZCgEBM7vcc4QNjWq', 'vendeur', NULL);

-- ---------- Historique des statuts, déduit des ventes existantes ----------
-- 1. Création : les ventes encore « en cours » et celles dont le numéro est pair ont été
--    créées « en cours » ; les autres ont été payées tout de suite.
INSERT INTO order_status_history (order_id, ancien_statut, nouveau_statut, user_id, created_at)
SELECT id, NULL, CASE WHEN statut = 'payee' AND id % 2 = 1 THEN 'payee' ELSE 'en_cours' END, user_id, created_at
FROM orders ORDER BY id;

-- 2. Passage au statut actuel, par le gestionnaire (seul rôle qui a le droit « ventes.statut »).
INSERT INTO order_status_history (order_id, ancien_statut, nouveau_statut, user_id, created_at)
SELECT o.id, 'en_cours', o.statut, (SELECT id FROM users WHERE email = 'hery@patte.fr'),
       min(datetime(o.created_at, '+20 minutes'), datetime('now','localtime'))
FROM orders o
WHERE o.statut = 'annulee' OR (o.statut = 'payee' AND o.id % 2 = 0)
ORDER BY o.id;

-- ---------- Journal : mêmes faits que la base (corbeille, vente annulée) ----------
INSERT INTO audit_log (user_id, action, cible_type, cible_id, details, ip, created_at)
SELECT u.id, 'client_supprime', 'client', c.id, NULL, '127.0.0.1', c.deleted_at
FROM customers c JOIN users u ON u.email = 'hery@patte.fr' WHERE c.deleted_at IS NOT NULL;

INSERT INTO audit_log (user_id, action, cible_type, cible_id, details, ip, created_at)
SELECT u.id, 'article_supprime', 'article', p.id, '{"nom":"' || p.nom || '"}', '127.0.0.1', p.deleted_at
FROM products p JOIN users u ON u.email = 'hery@patte.fr' WHERE p.deleted_at IS NOT NULL;

INSERT INTO audit_log (user_id, action, cible_type, cible_id, details, ip, created_at)
SELECT h.user_id, 'vente_annulee', 'vente', h.order_id, '{"ancien_statut":"' || h.ancien_statut || '"}', '127.0.0.1', h.created_at
FROM order_status_history h WHERE h.nouveau_statut = 'annulee';

INSERT INTO audit_log (user_id, action, cible_type, cible_id, details, ip, created_at)
SELECT NULL, 'connexion_echouee', 'compte', NULL, '{"email":"inconnu@patte.fr"}', '127.0.0.1', datetime('now','localtime','-3 days')
UNION ALL
SELECT id, 'connexion_reussie', 'compte', id, NULL, '127.0.0.1', datetime('now','localtime','-2 days','-5 minutes')
FROM users WHERE email = 'hery@patte.fr'
UNION ALL
SELECT id, 'connexion_reussie', 'compte', id, NULL, '127.0.0.1', datetime('now','localtime','-1 days','-5 minutes')
FROM users WHERE email = 'admin@patte.fr';
