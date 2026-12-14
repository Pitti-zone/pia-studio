PRAGMA foreign_keys = ON;

-- Comptes de démonstration (mots de passe hachés avec password_hash) :
--   admin@pia.mg   / admin1234    (administrateur)
--   manager@pia.mg / manager1234  (gestionnaire)
--   user@pia.mg    / user1234     (utilisateur)
-- Les comptes de démonstration ont déjà une adresse vérifiée.
INSERT OR IGNORE INTO users (name, email, password, role, email_verified_at) VALUES
('Admin Pia', 'admin@pia.mg', '$2y$10$nyMAjSFetjEZ3tNvjfwZaO2ykLHj3BwmV/QzsNf.jTV1Lc1yjEI9C', 'administrator', datetime('now')),
('Gestionnaire Pia', 'manager@pia.mg', '$2y$10$/cLq3z26HqzFvGckfD.uW./QAFgSvOQeJyLeHgloeDL/IHp0rR9XO', 'manager', datetime('now')),
('Utilisateur Pia', 'user@pia.mg', '$2y$10$p2AqT63o5Wq3ydXyP1GiD.wyn5/iv/rnwSed.ls0xFDss56xs5/km', 'user', datetime('now'));

INSERT OR IGNORE INTO categories (name, description) VALUES
('Identité visuelle', 'Logos et chartes graphiques'),
('Design graphique', 'Affiches et supports de communication'),
('Digital', 'Design web et contenus numériques'),
('Impression', 'Supports imprimés');

INSERT INTO customers (name, email, phone, company, address) VALUES
('Jean Rakoto', 'jean@example.com', '0340000001', 'Rakoto Entreprise', 'Antananarivo'),
('Sarah Andria', 'sarah@example.com', '0340000002', 'Sarah Boutique', 'Antsirabe'),
('Studio Miora', 'contact@example.com', '0340000003', 'Studio Miora', 'Antananarivo');

INSERT INTO products (category_id, name, description, type, price, stock) VALUES
(1, 'Création de logo', 'Conception de logo professionnel', 'service', 150000, 0),
(1, 'Charte graphique', 'Identité visuelle complète', 'service', 350000, 0),
(2, 'Affiche publicitaire', 'Création graphique', 'service', 80000, 0),
(3, 'Maquette web', 'Conception interface web', 'service', 200000, 0),
(4, 'Impression flyer', 'Impression de flyers', 'product', 500, 2000);

-- Commandes de démonstration réparties sur les derniers jours (pour le tableau de bord).
-- user_id = 3 : elles appartiennent au compte « user@pia.mg ».
INSERT INTO orders (customer_id, user_id, order_number, status, total, notes, order_date) VALUES
(1, 3, 'PIA-2026-001', 'validated', 230000, 'Commande de démonstration', datetime('now')),
(2, 3, 'PIA-2026-002', 'delivered', 400000, NULL, datetime('now', '-3 days')),
(3, 2, 'PIA-2026-003', 'draft', 50000, NULL, datetime('now', '-6 days')),
(2, 2, 'PIA-2026-004', 'cancelled', 350000, 'Annulée par le client', datetime('now', '-10 days'));

INSERT INTO order_lines (order_id, product_id, description, quantity, unit_price, subtotal) VALUES
(1, 1, 'Création de logo', 1, 150000, 150000),
(1, 3, 'Affiche publicitaire', 1, 80000, 80000),
(2, 4, 'Maquette web', 2, 200000, 400000),
(3, 5, 'Impression flyer', 100, 500, 50000),
(4, 2, 'Charte graphique', 1, 350000, 350000);

-- Niveau 3 : données pour les alertes du tableau de bord
-- Produit sous le seuil de stock bas (seuil : Product::LOW_STOCK = 20)
INSERT INTO products (category_id, name, description, type, price, stock) VALUES
(4, 'Cartes de visite (boîte de 100)', 'Impression recto verso', 'product', 25000, 8);

-- Commande validée depuis 12 jours et toujours pas livrée : elle est « en retard »
-- (retard = livraison prévue dépassée, ou 7 jours après la commande si aucune date n'est prévue)
INSERT INTO orders (customer_id, user_id, order_number, status, total, notes, order_date) VALUES
(3, 3, 'PIA-2026-005', 'validated', 150000, 'Livraison en attente', datetime('now', '-12 days'));
INSERT INTO order_lines (order_id, product_id, description, quantity, unit_price, subtotal) VALUES
(5, 1, 'Création de logo', 1, 150000, 150000);

-- Historique des statuts des commandes de démonstration
INSERT INTO order_status_history (order_id, old_status, new_status, user_id, created_at) VALUES
(1, NULL, 'draft', 3, datetime('now', '-1 hour')),
(1, 'draft', 'validated', 3, datetime('now')),
(2, NULL, 'draft', 3, datetime('now', '-3 days')),
(2, 'draft', 'validated', 3, datetime('now', '-3 days', '+1 hour')),
(2, 'validated', 'delivered', 2, datetime('now', '-1 day')),
(3, NULL, 'draft', 2, datetime('now', '-6 days')),
(4, NULL, 'draft', 2, datetime('now', '-10 days')),
(4, 'draft', 'cancelled', 2, datetime('now', '-9 days')),
(5, NULL, 'draft', 3, datetime('now', '-12 days')),
(5, 'draft', 'validated', 3, datetime('now', '-12 days', '+2 hours'));
