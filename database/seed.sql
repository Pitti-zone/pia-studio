PRAGMA foreign_keys = ON;

-- Comptes de démonstration (mots de passe hachés avec password_hash) :
--   admin@pia.mg   / admin1234    (administrateur)
--   manager@pia.mg / manager1234  (gestionnaire)
--   user@pia.mg    / user1234     (utilisateur)
INSERT OR IGNORE INTO users (name, email, password, role) VALUES
('Admin Pia', 'admin@pia.mg', '$2y$10$nyMAjSFetjEZ3tNvjfwZaO2ykLHj3BwmV/QzsNf.jTV1Lc1yjEI9C', 'administrator'),
('Gestionnaire Pia', 'manager@pia.mg', '$2y$10$/cLq3z26HqzFvGckfD.uW./QAFgSvOQeJyLeHgloeDL/IHp0rR9XO', 'manager'),
('Utilisateur Pia', 'user@pia.mg', '$2y$10$p2AqT63o5Wq3ydXyP1GiD.wyn5/iv/rnwSed.ls0xFDss56xs5/km', 'user');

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