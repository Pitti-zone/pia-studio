PRAGMA foreign_keys = ON;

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

INSERT INTO orders (customer_id, order_number, status, total, notes) VALUES
(1, 'PIA-2026-001', 'in_progress', 230000, 'Commande de démonstration');

INSERT INTO order_lines (order_id, product_id, description, quantity, unit_price, subtotal) VALUES
(1, 1, 'Création de logo', 1, 150000, 150000),
(1, 3, 'Affiche publicitaire', 1, 80000, 80000);