-- =====================================================================
-- La Tournée des crèmeries — base de données et données de démonstration
-- MySQL 8.0.16+ (pour les contraintes CHECK), moteur InnoDB, utf8mb4
--
-- Version N0C : la base est créée dans le panneau d'hébergement.
-- Sélectionner la base dans phpMyAdmin, puis importer ce fichier.
-- =====================================================================

SET NAMES utf8mb4;

-- Supprime les tables existantes pour pouvoir réimporter le script
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS order_statuses;
DROP TABLE IF EXISTS reviews;
DROP TABLE IF EXISTS favorites;
DROP TABLE IF EXISTS shop_images;
DROP TABLE IF EXISTS shops;
DROP TABLE IF EXISTS customer_profiles;
DROP TABLE IF EXISTS cities;
DROP TABLE IF EXISTS provinces;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS roles;
SET FOREIGN_KEY_CHECKS = 1;


-- ---------------------------------------------------------------------
-- Rôles et utilisateurs
-- ---------------------------------------------------------------------

CREATE TABLE roles (
    id   INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(20)  NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_roles_name (name)
) ENGINE = InnoDB;

CREATE TABLE users (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    role_id       INT UNSIGNED NOT NULL,
    first_name    VARCHAR(50)  NOT NULL,
    last_name     VARCHAR(50)  NOT NULL,
    email         VARCHAR(255) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email),
    CONSTRAINT fk_users_roles
        FOREIGN KEY (role_id) REFERENCES roles (id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE = InnoDB;

-- ---------------------------------------------------------------------
-- Provinces et villes
-- ---------------------------------------------------------------------

CREATE TABLE provinces (
    id   INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(50)  NOT NULL,
    code CHAR(2)      NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_provinces_name (name),
    UNIQUE KEY uq_provinces_code (code)
) ENGINE = InnoDB;

CREATE TABLE cities (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    province_id INT UNSIGNED NOT NULL,
    name        VARCHAR(100) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_cities_province_name (province_id, name),
    CONSTRAINT fk_cities_provinces
        FOREIGN KEY (province_id) REFERENCES provinces (id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE = InnoDB;

-- Profil du client (relation 1 à 1 avec users grâce à l'unicité de user_id)
CREATE TABLE customer_profiles (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id     INT UNSIGNED NOT NULL,
    city_id     INT UNSIGNED NULL,
    phone       VARCHAR(20)  NOT NULL,
    address     VARCHAR(255) NULL,
    postal_code CHAR(7)      NULL,
    birth_date  DATE         NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_customer_profiles_user (user_id),
    CONSTRAINT fk_customer_profiles_users
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_customer_profiles_cities
        FOREIGN KEY (city_id) REFERENCES cities (id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE = InnoDB;

-- ---------------------------------------------------------------------
-- Crèmeries, images, favoris, avis
-- ---------------------------------------------------------------------

CREATE TABLE shops (
    id          INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    owner_id    INT UNSIGNED  NOT NULL,
    city_id     INT UNSIGNED  NOT NULL,
    name        VARCHAR(100)  NOT NULL,
    description TEXT          NULL,
    address     VARCHAR(255)  NOT NULL,
    postal_code CHAR(7)       NOT NULL,
    latitude    DECIMAL(9, 6) NULL,
    longitude   DECIMAL(9, 6) NULL,
    created_at  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT fk_shops_users
        FOREIGN KEY (owner_id) REFERENCES users (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_shops_cities
        FOREIGN KEY (city_id) REFERENCES cities (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_shops_latitude  CHECK (latitude BETWEEN -90 AND 90),
    CONSTRAINT chk_shops_longitude CHECK (longitude BETWEEN -180 AND 180)
) ENGINE = InnoDB;

CREATE TABLE shop_images (
    id        INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    shop_id   INT UNSIGNED     NOT NULL,
    image_url VARCHAR(500)     NOT NULL,
    position  TINYINT UNSIGNED NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_shop_images_shop_position (shop_id, position),
    CONSTRAINT fk_shop_images_shops
        FOREIGN KEY (shop_id) REFERENCES shops (id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT chk_shop_images_position CHECK (position BETWEEN 1 AND 3)
) ENGINE = InnoDB;

-- Clé primaire composée : empêche d'ajouter deux fois la même crèmerie
CREATE TABLE favorites (
    user_id    INT UNSIGNED NOT NULL,
    shop_id    INT UNSIGNED NOT NULL,
    created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, shop_id),
    CONSTRAINT fk_favorites_users
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_favorites_shops
        FOREIGN KEY (shop_id) REFERENCES shops (id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE = InnoDB;

-- Un seul avis par client et par crèmerie
CREATE TABLE reviews (
    id         INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    user_id    INT UNSIGNED     NOT NULL,
    shop_id    INT UNSIGNED     NOT NULL,
    rating     TINYINT UNSIGNED NOT NULL,
    comment    TEXT             NOT NULL,
    created_at DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_reviews_user_shop (user_id, shop_id),
    CONSTRAINT fk_reviews_users
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_reviews_shops
        FOREIGN KEY (shop_id) REFERENCES shops (id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT chk_reviews_rating CHECK (rating BETWEEN 1 AND 5),
    CONSTRAINT chk_reviews_comment CHECK (CHAR_LENGTH(comment) BETWEEN 10 AND 500)
) ENGINE = InnoDB;

-- ---------------------------------------------------------------------
-- Commandes (le total et les sous-totaux sont calculés, pas enregistrés)
-- ---------------------------------------------------------------------

CREATE TABLE order_statuses (
    id   INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(20)  NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_order_statuses_name (name)
) ENGINE = InnoDB;

-- Produits offerts par une crèmerie (une crèmerie a plusieurs produits)
CREATE TABLE products (
    id      INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    shop_id INT UNSIGNED  NOT NULL,
    name    VARCHAR(100)  NOT NULL,
    price   DECIMAL(6, 2) NOT NULL,
    PRIMARY KEY (id),
    CONSTRAINT fk_products_shops
        FOREIGN KEY (shop_id) REFERENCES shops (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_products_price CHECK (price >= 0)
) ENGINE = InnoDB;

-- La crèmerie d'une commande se déduit de ses produits (order_items → products.shop_id)
CREATE TABLE orders (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id      INT UNSIGNED NOT NULL,
    status_id    INT UNSIGNED NOT NULL,
    order_number VARCHAR(20)  NOT NULL,
    created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_orders_number (order_number),
    CONSTRAINT fk_orders_users
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_orders_order_statuses
        FOREIGN KEY (status_id) REFERENCES order_statuses (id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE = InnoDB;

-- Clé primaire composée : un produit n'apparaît qu'une fois par commande
-- unit_price = prix payé au moment de la commande (historique)
CREATE TABLE order_items (
    order_id   INT UNSIGNED      NOT NULL,
    product_id INT UNSIGNED      NOT NULL,
    quantity   SMALLINT UNSIGNED NOT NULL,
    unit_price DECIMAL(6, 2)     NOT NULL,
    PRIMARY KEY (order_id, product_id),
    CONSTRAINT fk_order_items_orders
        FOREIGN KEY (order_id) REFERENCES orders (id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_order_items_products
        FOREIGN KEY (product_id) REFERENCES products (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_order_items_quantity CHECK (quantity > 0),
    CONSTRAINT chk_order_items_unit_price CHECK (unit_price >= 0)
) ENGINE = InnoDB;

-- =====================================================================
-- Données de démonstration
-- Comptes (voir README) :
--   admin  : josee@exemple.ca   / Admin123!
--   client : melodie@exemple.ca / Client123!
--   client : karim@exemple.ca   / Client123!
--   admin  : thomas@exemple.ca  / Admin123!
--   clients : camille@, alex@, sofia@exemple.ca / Client123!
-- =====================================================================

INSERT INTO roles (id, name) VALUES
    (1, 'client'),
    (2, 'admin');

INSERT INTO order_statuses (id, name) VALUES
    (1, 'payée'),
    (2, 'annulée');

INSERT INTO provinces (id, name, code) VALUES
    (1, 'Alberta', 'AB'),
    (2, 'Colombie-Britannique', 'BC'),
    (3, 'Île-du-Prince-Édouard', 'PE'),
    (4, 'Manitoba', 'MB'),
    (5, 'Nouveau-Brunswick', 'NB'),
    (6, 'Nouvelle-Écosse', 'NS'),
    (7, 'Nunavut', 'NU'),
    (8, 'Ontario', 'ON'),
    (9, 'Québec', 'QC'),
    (10, 'Saskatchewan', 'SK'),
    (11, 'Terre-Neuve-et-Labrador', 'NL'),
    (12, 'Territoires du Nord-Ouest', 'NT'),
    (13, 'Yukon', 'YT');

INSERT INTO cities (id, province_id, name) VALUES
    (1, 1, 'Calgary'), (2, 1, 'Edmonton'),
    (3, 2, 'Vancouver'), (4, 2, 'Victoria'), (5, 2, 'Kelowna'),
    (6, 3, 'Charlottetown'),
    (7, 4, 'Winnipeg'),
    (8, 5, 'Moncton'), (9, 5, 'Fredericton'),
    (10, 6, 'Halifax'),
    (11, 7, 'Iqaluit'),
    (12, 8, 'Toronto'), (13, 8, 'Ottawa'), (14, 8, 'Kingston'),
    (15, 9, 'Montréal'), (16, 9, 'Québec'), (17, 9, 'Sherbrooke'), (18, 9, 'Magog'), (19, 9, 'Gatineau'), (20, 9, 'Trois-Rivières'),
    (21, 10, 'Saskatoon'), (22, 10, 'Regina'),
    (23, 11, 'St. John''s'),
    (24, 12, 'Yellowknife'),
    (25, 13, 'Whitehorse'),
    (26, 1, 'Red Deer'), (27, 1, 'Lethbridge'), (28, 1, 'St. Albert'), (29, 1, 'Medicine Hat'), (30, 1, 'Grande Prairie'), (31, 1, 'Airdrie'), (32, 1, 'Canmore'), (33, 1, 'Banff'), (34, 1, 'Fort McMurray'), (35, 1, 'Jasper'),
    (36, 2, 'Surrey'), (37, 2, 'Burnaby'), (38, 2, 'Richmond'), (39, 2, 'Abbotsford'), (40, 2, 'Coquitlam'), (41, 2, 'Nanaimo'), (42, 2, 'Kamloops'), (43, 2, 'North Vancouver'), (44, 2, 'Whistler'), (45, 2, 'Penticton'), (46, 2, 'Prince George'), (47, 2, 'Tofino'),
    (48, 3, 'Summerside'), (49, 3, 'Cornwall'), (50, 3, 'Stratford'), (51, 3, 'Montague'), (52, 3, 'Souris'),
    (53, 4, 'Brandon'), (54, 4, 'Steinbach'), (55, 4, 'Thompson'), (56, 4, 'Portage la Prairie'), (57, 4, 'Selkirk'), (58, 4, 'Winkler'), (59, 4, 'Gimli'),
    (60, 5, 'Saint John'), (61, 5, 'Dieppe'), (62, 5, 'Bathurst'), (63, 5, 'Edmundston'), (64, 5, 'Miramichi'), (65, 5, 'Caraquet'), (66, 5, 'Shediac'), (67, 5, 'Shippagan'),
    (68, 6, 'Dartmouth'), (69, 6, 'Sydney'), (70, 6, 'Truro'), (71, 6, 'Lunenburg'), (72, 6, 'Wolfville'), (73, 6, 'Yarmouth'), (74, 6, 'Antigonish'), (75, 6, 'Peggy''s Cove'),
    (76, 7, 'Rankin Inlet'), (77, 7, 'Arviat'), (78, 7, 'Baker Lake'), (79, 7, 'Cambridge Bay'), (80, 7, 'Pond Inlet'),
    (81, 8, 'Hamilton'), (82, 8, 'London'), (83, 8, 'Mississauga'), (84, 8, 'Brampton'), (85, 8, 'Windsor'), (86, 8, 'Kitchener'), (87, 8, 'Waterloo'), (88, 8, 'Guelph'), (89, 8, 'Sudbury'), (90, 8, 'Thunder Bay'), (91, 8, 'Barrie'), (92, 8, 'Niagara Falls'), (93, 8, 'Peterborough'), (94, 8, 'Oshawa'), (95, 8, 'Markham'), (96, 8, 'Sault Ste. Marie'), (97, 8, 'Hawkesbury'), (98, 8, 'Prince Edward County'),
    (99, 9, 'Laval'), (100, 9, 'Longueuil'), (101, 9, 'Lévis'), (102, 9, 'Saguenay'), (103, 9, 'Terrebonne'), (104, 9, 'Saint-Jean-sur-Richelieu'), (105, 9, 'Repentigny'), (106, 9, 'Drummondville'), (107, 9, 'Saint-Jérôme'), (108, 9, 'Granby'), (109, 9, 'Rimouski'), (110, 9, 'Saint-Hyacinthe'), (111, 9, 'Shawinigan'), (112, 9, 'Victoriaville'), (113, 9, 'Rouyn-Noranda'), (114, 9, 'Joliette'), (115, 9, 'Val-d''Or'), (116, 9, 'Sept-Îles'), (117, 9, 'Baie-Saint-Paul'), (118, 9, 'Tadoussac'), (119, 9, 'Mont-Tremblant'), (120, 9, 'North Hatley'), (121, 9, 'Bromont'), (122, 9, 'Saint-Sauveur'), (123, 9, 'Percé'), (124, 9, 'Gaspé'), (125, 9, 'Alma'), (126, 9, 'Kamouraska'),
    (127, 10, 'Prince Albert'), (128, 10, 'Moose Jaw'), (129, 10, 'Swift Current'), (130, 10, 'Yorkton'), (131, 10, 'North Battleford'), (132, 10, 'Estevan'),
    (133, 11, 'Mount Pearl'), (134, 11, 'Corner Brook'), (135, 11, 'Conception Bay South'), (136, 11, 'Grand Falls-Windsor'), (137, 11, 'Gander'), (138, 11, 'Twillingate'),
    (139, 12, 'Hay River'), (140, 12, 'Inuvik'), (141, 12, 'Fort Smith'), (142, 12, 'Behchoko'),
    (143, 13, 'Dawson City'), (144, 13, 'Watson Lake'), (145, 13, 'Haines Junction'), (146, 13, 'Carmacks');

INSERT INTO users (id, role_id, first_name, last_name, email, password_hash) VALUES
    (1, 2, 'Josée', 'Lapointe', 'josee@exemple.ca', '$2y$10$X3u8RwkspjJ1spGVTxAi1.SAw/F25U1o8.xOJsFu.rUxKC2.JMnnC'),
    (2, 1, 'Mélodie', 'Tremblay', 'melodie@exemple.ca', '$2y$10$Y0WpTk3TVm/0t1kATP/l8evOJ2nq.4.6KGPiWxAOMLWc2n4FMpD5u'),
    (3, 1, 'Karim', 'Benali', 'karim@exemple.ca', '$2y$10$Y0WpTk3TVm/0t1kATP/l8evOJ2nq.4.6KGPiWxAOMLWc2n4FMpD5u'),
    (4, 1, 'Camille', 'Tremblay', 'camille@exemple.ca', '$2y$10$Y0WpTk3TVm/0t1kATP/l8evOJ2nq.4.6KGPiWxAOMLWc2n4FMpD5u'),
    (5, 1, 'Alex', 'Nguyen', 'alex@exemple.ca', '$2y$10$Y0WpTk3TVm/0t1kATP/l8evOJ2nq.4.6KGPiWxAOMLWc2n4FMpD5u'),
    (6, 1, 'Sofia', 'Benali', 'sofia@exemple.ca', '$2y$10$Y0WpTk3TVm/0t1kATP/l8evOJ2nq.4.6KGPiWxAOMLWc2n4FMpD5u'),
    (7, 2, 'Thomas', 'Roy', 'thomas@exemple.ca', '$2y$10$X3u8RwkspjJ1spGVTxAi1.SAw/F25U1o8.xOJsFu.rUxKC2.JMnnC');

INSERT INTO customer_profiles (user_id, city_id, phone, address, postal_code, birth_date) VALUES
    (2, 17, '111 111 1111', '45, rue Wellington Sud', 'J1H 5C7', '1998-03-14'),
    (3, 15, '222 222 2222', NULL, NULL, '1994-11-02'),
    (4, 15, '333 333 3333', NULL, NULL, '1996-05-04'),
    (5, 3, '444 444 4444', NULL, NULL, '1990-09-11'),
    (6, 13, '555 555 5555', NULL, NULL, '2000-01-18');

-- Crèmeries reprises du projet d'équipe Cône (descriptions et adresses).
-- Codes postaux et coordonnées non fournis : à compléter au besoin (tri par proximité, sprint 3).
INSERT INTO shops (id, owner_id, city_id, name, description, address, postal_code, latitude, longitude, created_at) VALUES
    (1, 7, 15, 'Les Givrés', 'Artisan glacier montréalais proposant des crèmes glacées, des sorbets et des options véganes dans plusieurs quartiers.', '2730, rue Masson', 'H1Y 1W5', NULL, NULL, '2026-04-01 10:00:00'),
    (2, 1, 15, 'Crèmerie Meu Meu', 'Crèmerie de la rue Saint-Denis connue pour ses parfums de crème glacée et ses sorbets.', '4458, rue Saint-Denis', 'H2J 2L1', NULL, NULL, '2026-04-02 10:00:00'),
    (3, 1, 15, 'Hoche Glacé', 'Bar laitier d''Hochelaga offrant de la crème glacée molle classique ou végane, des sorbets, des boissons rafraîchissantes et du café.', '2225, avenue Bennett', 'H1V 2T4', NULL, NULL, '2026-04-03 10:00:00'),
    (4, 1, 15, 'Le Blueboy', 'Bar laitier du Plateau-Mont-Royal servant des créations glacées colorées, de la crème glacée molle et des garnitures variées.', '150, avenue du Mont-Royal Est', 'H2T 1P1', NULL, NULL, '2026-04-04 10:00:00'),
    (5, 7, 3, 'Earnest Ice Cream', 'Glacier artisanal de Vancouver proposant des crèmes glacées en boules ou en pots ainsi que plusieurs parfums végétaliens sans produits laitiers.', '3992 Fraser Street', 'V5V 4E4', NULL, NULL, '2026-04-05 10:00:00'),
    (6, 1, 1, 'Village Ice Cream', 'Boutique originale de Village Ice Cream, où les crèmes glacées sont préparées sur place chaque jour avec plusieurs parfums végétaliens.', '431 10 Avenue SE', 'T2G 0W3', NULL, NULL, '2026-04-06 10:00:00'),
    (7, 1, 2, 'Kind Ice Cream', 'Glacier indépendant d''Edmonton préparant des crèmes glacées en petits lots, dont des sorbets et une gamme sans produits laitiers.', '9551 76 Avenue NW', 'T6C 0K1', NULL, NULL, '2026-04-07 10:00:00'),
    (8, 1, 22, 'Dandy''s Artisan Ice Cream', 'Glacier artisanal de Regina préparant ses crèmes glacées en petits lots avec des garnitures maison et des options végétaliennes.', '4570 Albert Street', 'S4S 6B4', NULL, NULL, '2026-04-08 10:00:00'),
    (9, 7, 7, 'Chaeban Ice Cream', 'Glacier familial de Winnipeg fabriquant ses crèmes glacées localement, avec une gamme végétalienne sans produits laitiers.', '390 Osborne Street', 'R3L 1Z9', NULL, NULL, '2026-04-09 10:00:00'),
    (10, 1, 13, 'Moo Shu Ice Cream & Kitchen', 'Crèmerie d''Ottawa reconnue pour ses parfums originaux et changeants, ses cornets gaufrés maison et ses options végétaliennes.', '1130 Wellington Street West, local 1', 'K1Y 2Z3', NULL, NULL, '2026-04-11 10:00:00'),
    (11, 1, 16, 'Tutto Gelato', 'Gelateria de tradition italienne établie à Québec, proposant du gelato artisanal, des sorbets aux fruits et des granités.', '716, rue Saint-Jean', 'G1R 1P9', NULL, NULL, '2026-04-12 10:00:00'),
    (12, 7, 8, 'Lost & Found Ice Cream', 'Crèmerie de Moncton fabriquant ses glaces en petits lots et servant aussi de la crème glacée molle maison, avec plusieurs options alimentaires.', '108 St. George Street', 'E1C 1T8', NULL, NULL, '2026-04-13 10:00:00'),
    (13, 1, 10, 'Dee Dee''s Ice Cream', 'Crèmerie locale établie à Halifax depuis 2010, proposant des crèmes glacées maison et des sorbets.', '5668 Nora Bernard Street', 'B3K 1B5', NULL, NULL, '2026-04-14 10:00:00');

-- Photos d'illustration (Unsplash), reprises du projet Cône
INSERT INTO shop_images (shop_id, image_url, position) VALUES
    (1, 'https://images.unsplash.com/photo-1563805042-7684c019e1cb?auto=format&fit=crop&w=1200&q=80', 1),
    (2, 'https://images.unsplash.com/photo-1501443762994-82bd5dace89a?auto=format&fit=crop&w=1200&q=80', 1),
    (3, 'https://images.unsplash.com/photo-1497034825429-c343d7c6a68f?auto=format&fit=crop&w=1200&q=80', 1),
    (4, 'https://images.unsplash.com/photo-1488900128323-21503983a07e?auto=format&fit=crop&w=1200&q=80', 1),
    (5, 'https://images.unsplash.com/photo-1567206563064-6f60f40a2b57?auto=format&fit=crop&w=1200&q=80', 1),
    (6, 'https://images.unsplash.com/photo-1570197788417-0e82375c9371?auto=format&fit=crop&w=1200&q=80', 1),
    (7, 'https://images.unsplash.com/photo-1576506295286-5cda18df43e7?auto=format&fit=crop&w=1200&q=80', 1),
    (8, 'https://images.unsplash.com/photo-1579954115545-a95591f28bfc?auto=format&fit=crop&w=1200&q=80', 1),
    (9, 'https://images.unsplash.com/photo-1560008581-09826d1de69e?auto=format&fit=crop&w=1200&q=80', 1),
    (10, 'https://images.unsplash.com/photo-1560801619-01d71da0f70c?auto=format&fit=crop&w=1200&q=80', 1),
    (11, 'https://images.unsplash.com/photo-1598268121084-c8f7126e0cef?auto=format&fit=crop&w=1200&q=80', 1),
    (12, 'https://images.unsplash.com/photo-1559703248-dcaaec9fab78?auto=format&fit=crop&w=1200&q=80', 1),
    (13, 'https://images.unsplash.com/photo-1516559828984-fb3b99548b21?auto=format&fit=crop&w=1200&q=80', 1),
    (9, 'https://images.unsplash.com/photo-1633933358116-a27b902fad35?auto=format&fit=crop&w=1200&q=80', 2),
    (10, 'https://images.unsplash.com/photo-1495474472287-4d71bcdd2085?auto=format&fit=crop&w=1200&q=80', 2),
    (11, 'https://images.unsplash.com/photo-1445116572660-236099ec97a0?auto=format&fit=crop&w=1200&q=80', 2),
    (12, 'https://images.unsplash.com/photo-1559925393-8be0ec4767c8?auto=format&fit=crop&w=1200&q=80', 2),
    (13, 'https://images.unsplash.com/photo-1551024506-0bccd828d307?auto=format&fit=crop&w=1200&q=80', 2),
    (13, 'https://images.unsplash.com/photo-1578985545062-69928b1d9587?auto=format&fit=crop&w=1200&q=80', 3);

INSERT INTO products (id, shop_id, name, price) VALUES
    (1, 11, 'Gelato pistache — 2 boules', 7.50),
    (2, 11, 'Sorbet mangue-lime — 1 boule', 4.75),
    (3, 11, 'Cornet gaufré maison', 1.25),
    (4, 3, 'Molle trempée au chocolat', 5.25),
    (5, 3, 'Sorbet aux bleuets — 1 boule', 4.50),
    (6, 4, 'Coupe glacée garnie', 8.95),
    (7, 1, 'Cornet 1 boule', 4.50),
    (8, 1, 'Coupe 2 boules', 6.75),
    (9, 2, 'Molle vanille-chocolat', 4.25),
    (10, 2, 'Lait frappé fraise', 6.50),
    (11, 5, 'Cornet 1 boule', 5.00),
    (12, 5, 'Sandwich à la crème glacée', 6.25),
    (13, 6, 'Cornet 1 boule', 4.75),
    (14, 6, 'Pinte à emporter', 11.00),
    (15, 7, 'Cornet 1 boule', 4.95),
    (16, 7, 'Coupe 2 boules', 7.25),
    (17, 8, 'Gelato 1 boule', 5.25),
    (18, 8, 'Affogato', 6.95),
    (19, 9, 'Cornet 1 boule', 4.75),
    (20, 9, 'Pinte à emporter', 10.50),
    (21, 10, 'Gelato 2 boules', 6.95),
    (22, 10, 'Sorbet 1 boule', 4.50),
    (23, 12, 'Cornet 1 boule', 4.25),
    (24, 12, 'Coupe 2 boules', 6.50),
    (25, 13, 'Cornet 1 boule', 4.50),
    (26, 13, 'Gâteau glacé (part)', 7.25);

INSERT INTO orders (id, user_id, status_id, order_number, created_at) VALUES
    (1, 2, 1, 'CMD-2026-0042', '2026-08-18 15:32:00'),
    (2, 2, 1, 'CMD-2026-0031', '2026-08-02 19:05:00'),
    (3, 2, 2, 'CMD-2026-0017', '2026-07-14 14:20:00');

INSERT INTO order_items (order_id, product_id, quantity, unit_price) VALUES
    (1, 1, 2, 7.50), (1, 2, 1, 4.75), (1, 3, 3, 1.25),
    (2, 4, 1, 5.25), (2, 5, 1, 4.50),
    (3, 6, 1, 8.95);

-- Exemple : total d'une commande, calculé à partir des articles
-- SELECT o.order_number, SUM(oi.quantity * oi.unit_price) AS total_amount
-- FROM orders o
-- JOIN order_items oi ON oi.order_id = o.id
-- WHERE o.id = ?
-- GROUP BY o.id;
