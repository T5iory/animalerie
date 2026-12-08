-- ============================================================
-- Migration pour le panier d'achat et l'authentification des clients
-- ============================================================
-- Ajoute le champ password_hash à la table customers pour permettre
-- l'authentification des clients sur le site web
-- ============================================================

-- Ajouter le mot de passe pour l'authentification des clients sur le site
ALTER TABLE customers ADD COLUMN password_hash TEXT;
