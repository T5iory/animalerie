-- ============================================================
-- Animalerie « Patte & Compagnie » — Données de démonstration
-- ============================================================
-- Comptes équipe : mot de passe « motdepasse » (vendeur, gestionnaire, admin)
--                  mot de passe « test1234 »   (compte vendeur de test)
-- Compte client du site : mialy.rabe@mail.mg / « motdepasse »
-- ============================================================

-- ---------- Utilisateurs ----------
INSERT INTO users (nom, email, password_hash, role) VALUES
('Mialy Rabe',   'mialy@patte.fr',   '$2y$10$3PzGxn3D2I345bmJEdbncOAYlKiP3D.3Of0NEZCgEBM7vcc4QNjWq', 'vendeur'),
('Hery Andry',   'hery@patte.fr',    '$2y$10$3PzGxn3D2I345bmJEdbncOAYlKiP3D.3Of0NEZCgEBM7vcc4QNjWq', 'gestionnaire'),
('Nirina Admin', 'admin@patte.fr',   '$2y$10$3PzGxn3D2I345bmJEdbncOAYlKiP3D.3Of0NEZCgEBM7vcc4QNjWq', 'admin'),
('Visiteur Test','visiteur@patte.fr','$2y$10$sX.2CH1QfYxcEUg5Ka/yCuH67wh48ZXhUkiMftDt2NN6XuP.xFM5y', 'vendeur');

-- ---------- Catégories ----------
INSERT INTO categories (nom) VALUES
('Nourriture'),
('Accessoires'),
('Soins'),
('Animaux');

-- ---------- Articles (22 : stock bas ≤ 3 pour tester l'alerte, 1 épuisé, 1 retiré de la vente) ----------
INSERT INTO products (nom, description, prix, stock, disponible, category_id) VALUES
('Croquettes chien 3kg',   'Croquettes pour chien adulte',        25000, 12, 1, 1),
('Croquettes chat 1.5kg',  'Croquettes pour chat',                18000, 8,  1, 1),
('Pâtée chien x12',        'Lot de 12 boîtes de pâtée',           15000, 20, 1, 1),
('Pâtée chat x12',         'Lot de 12 boîtes de pâtée chat',      14000, 15, 1, 1),
('Croquettes chiot 2kg',   'Pour chiots en croissance',           22000, 5,  1, 1),
('Croquettes senior 3kg',  'Faible en calories',                  27000, 3,  1, 1),
('Laisse nylon 1m',        'Laisse solide pour promenade',        8000,  25, 1, 2),
('Collier cuir',           'Collier réglable cuir',               12000, 18, 1, 2),
('Gamelle inox',           'Gamelle double inox',                 10000, 14, 1, 2),
('Jouet corde',            'Jouet à corde pour chien',            5000,  30, 1, 2),
('Lit pour chat',          'Coussin moelleux',                    15000, 6,  1, 2),
('Shampooing chien',       'Shampooing hypoallergénique',         9000,  10, 1, 3),
('Antiparasitaire chat',   'Traitement antiparasitaire',           11000, 7,  1, 3),
('Brosse démêlante',       'Pour poils longs',                    6000,  16, 1, 3),
('Flocons poisson rouge',  'Nourriture en flocons pour poisson',  7000,  4,  1, 1),
('Chaton tigré',           'Chaton tigré, 2 mois',                150000,1,  1, 4),
('Chiot berger',           'Chiot berger, 3 mois',                200000,1,  1, 4),
('Lapin nain',             'Lapin nain, 4 mois',                  80000, 2,  1, 4),
('Hamster',                'Hamster, 2 mois',                     30000, 3,  1, 4),
('Cage pour rongeur',      'Cage avec accessoires',               45000, 5,  1, 2),
('Litière chat 10L',       'Litière agglomérante (épuisée)',      12000, 0,  1, 2),
('Collier anti-puces',     'Retiré de la vente (fournisseur)',     9500,  6,  0, 3);

-- ---------- Clients (~10) ----------
INSERT INTO customers (nom, prenom, telephone, email, adresse) VALUES
('Rabe','Mialy','034 12 345 67','mialy.rabe@mail.mg','Antananarivo, Analakely'),
('Andry','Hery','034 23 456 78','hery.andry@mail.mg','Antananarivo, Behoririka'),
('Rakoto','Nirina','034 34 567 89','nirina.rakoto@mail.mg','Antananarivo, Itaosy'),
('Rasoanaivo','Fara','034 45 678 90','fara.raso@mail.mg','Antananarivo, Ambodivato'),
('Ratsimbazafy','Lala','034 56 789 01','lala.rats@mail.mg','Antananarivo, Soarano'),
('Ravelomanantsoa','Tiana','034 67 890 12','tiana.rav@mail.mg','Antananarivo, Isoraka'),
('Razafindrakoto','Mamy','034 78 901 23','mamy.raza@mail.mg','Antananarivo, Ankadifotsy'),
('Ramiandrisoa','Sahondra','034 89 012 34','sahondra.ram@mail.mg','Antananarivo, 67H'),
('Randriamihaja','Voahangy','034 90 123 45','voahangy.ran@mail.mg','Antananarivo, Ambohimanarina'),
('Rasolofo','Nomena','034 01 234 56','nomena.raso@mail.mg','Antananarivo, Ivato');

-- ---------- Ventes (~20 sur les 7 derniers jours) ----------
-- On utilise des dates relatives à aujourd'hui pour que le graphique reste pertinent.
-- Le total est mis à 0 puis recalculé depuis les lignes (voir fin du fichier) :
-- ainsi le total d'une vente est toujours égal à la somme de ses lignes.
INSERT INTO orders (customer_id, user_id, statut, total, created_at) VALUES
(1 , 1, 'payee', 0, datetime('now','localtime','-6 days')),
(2 , 1, 'payee', 0, datetime('now','localtime','-6 days')),
(3 , 2, 'en_cours', 0, datetime('now','localtime','-5 days')),
(4 , 1, 'payee', 0, datetime('now','localtime','-5 days')),
(5 , 4, 'payee', 0, datetime('now','localtime','-4 days')),
(6 , 1, 'payee', 0, datetime('now','localtime','-4 days')),
(7 , 2, 'en_cours', 0, datetime('now','localtime','-3 days')),
(8 , 1, 'payee', 0, datetime('now','localtime','-3 days')),
(9 , 1, 'payee', 0, datetime('now','localtime','-2 days')),
(10, 4, 'payee', 0, datetime('now','localtime','-2 days')),
(1 , 1, 'payee', 0, datetime('now','localtime','-1 days')),
(2 , 2, 'payee', 0, datetime('now','localtime','-1 days')),
(3 , 1, 'en_cours', 0, datetime('now','localtime','-1 days')),
(4 , 1, 'payee', 0, datetime('now','localtime','0 days')),
(5 , 4, 'payee', 0, datetime('now','localtime','0 days')),
(6 , 1, 'payee', 0, datetime('now','localtime','0 days')),
(7 , 2, 'en_cours', 0, datetime('now','localtime','0 days')),
(8 , 1, 'payee', 0, datetime('now','localtime','0 days')),
(9 , 1, 'payee', 0, datetime('now','localtime','0 days')),
(10, 4, 'annulee', 0, datetime('now','localtime','0 days'));

-- ---------- Lignes de vente ----------
INSERT INTO order_lines (order_id, product_id, quantite, prix_unitaire) VALUES
(1, 1, 1, 25000), (1, 7, 1, 8000), (1, 10, 2, 5000),
(2, 5, 1, 22000), (2, 8, 1, 12000), (2, 11, 1, 15000), (2, 12, 1, 9000),
(3, 2, 1, 18000), (3, 14, 1, 7000),
(4, 3, 2, 15000), (4, 13, 1, 6000),
(5, 6, 1, 27000), (5, 9, 1, 10000), (5, 15, 1, 10000),
(6, 16, 1, 150000), (6, 17, 1, 200000),
(7, 4, 1, 14000), (7, 18, 1, 80000),
(8, 19, 1, 30000), (8, 20, 1, 45000), (8, 10, 1, 5000),
(9, 1, 1, 25000), (9, 2, 1, 18000), (9, 13, 1, 11000),
(10, 5, 1, 22000), (10, 7, 2, 8000), (10, 9, 1, 10000),
(11, 3, 1, 15000), (11, 12, 1, 9000), (11, 14, 1, 6000), (11, 15, 1, 10000),
(12, 6, 1, 27000), (12, 8, 1, 12000), (12, 11, 1, 15000),
(13, 4, 1, 14000), (13, 10, 1, 5000), (13, 16, 1, 150000),
(14, 17, 1, 200000), (14, 18, 1, 80000), (14, 19, 1, 30000),
(15, 1, 2, 25000), (15, 5, 1, 22000), (15, 9, 1, 10000),
(16, 2, 1, 18000), (16, 3, 1, 15000), (16, 13, 1, 11000),
(17, 20, 1, 45000), (17, 7, 1, 8000), (17, 12, 1, 9000),
(18, 6, 1, 27000), (18, 8, 1, 12000), (18, 15, 1, 10000), (18, 16, 1, 150000),
(19, 1, 1, 25000), (19, 4, 1, 14000), (19, 10, 2, 5000),
(20, 5, 1, 22000), (20, 11, 1, 15000);

-- ---------- Cohérence : total de chaque vente = somme de ses lignes ----------
UPDATE orders SET total = (
    SELECT COALESCE(SUM(l.quantite * l.prix_unitaire), 0)
    FROM order_lines l WHERE l.order_id = orders.id
);

-- ---------- Corbeille : un client et un article supprimés (suppression logique) ----------
INSERT INTO customers (nom, prenom, telephone, email, adresse, deleted_at) VALUES
('Rakotobe','Jean','034 11 222 33','jean.rakotobe@mail.mg','Antananarivo, Ampefiloha', datetime('now','localtime','-2 days'));
UPDATE products SET deleted_at = datetime('now','localtime','-1 days') WHERE nom = 'Collier anti-puces';

-- ---------- Compte client du site (panier / commandes en ligne) ----------
UPDATE customers SET password_hash = '$2y$10$3PzGxn3D2I345bmJEdbncOAYlKiP3D.3Of0NEZCgEBM7vcc4QNjWq'
WHERE email = 'mialy.rabe@mail.mg';

-- ---------- Photos des articles (public/images/produits/, crédits sur /credits-photos) ----------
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
