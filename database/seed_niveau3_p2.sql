-- ============================================================
-- Données de démonstration du niveau 3, partie 2 (préférences et alertes)
-- ============================================================
-- Chargé après seed.sql par scripts/init_db.php, dès que schema.sql contient la table
-- user_preferences et la colonne products.seuil_alerte.
-- Déjà présents dans seed.sql : 2 ventes « en cours » de plus de 48 h (n° 3 et 7),
-- 1 client et 1 article dans la corbeille.
-- ============================================================

-- ---------- Préférences : visiteur@patte.fr utilise l'application en malgache ----------
INSERT INTO user_preferences (user_id, langue, notifications)
SELECT id, CASE WHEN email = 'visiteur@patte.fr' THEN 'mg' ELSE 'fr' END,
       CASE WHEN role IN ('gestionnaire', 'admin') THEN 1 ELSE 0 END
FROM users;

-- ---------- Seuils d'alerte selon l'article ----------
-- Produits courants : 5. Animaux : 0 (chacun est unique, en avoir un seul est normal).
-- Gros matériel qui se vend peu : 2.
-- Articles signalés : croquettes chiot, croquettes senior, flocons, litière (épuisée).
UPDATE products SET seuil_alerte = 5;
UPDATE products SET seuil_alerte = 0 WHERE category_id = (SELECT id FROM categories WHERE nom = 'Animaux');
UPDATE products SET seuil_alerte = 2 WHERE nom IN ('Cage pour rongeur', 'Lit pour chat');
