-- Script de création de la base ElectroShop.
-- ATTENTION : la ligne suivante efface toutes les données existantes.
-- Décommentez-la uniquement pour repartir de zéro.
-- DROP DATABASE IF EXISTS electro;
CREATE DATABASE IF NOT EXISTS electro CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE electro;

CREATE TABLE IF NOT EXISTS roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(50) NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS utilisateurs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    role_id INT DEFAULT 2,
    user_name VARCHAR(50) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    user_password VARCHAR(255) NOT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    email_verified_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (role_id) REFERENCES roles(id)
);

CREATE TABLE IF NOT EXISTS messages (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    nom        VARCHAR(100) NOT NULL,
    email      VARCHAR(100) NOT NULL,
    sujet      VARCHAR(100) NOT NULL,
    message    TEXT NOT NULL,
    lu         BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(50) NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS produits (
    id INT AUTO_INCREMENT PRIMARY KEY,
    categorie_id INT,
    nom VARCHAR(100) NOT NULL,
    marque VARCHAR(50) NOT NULL,
    prix DECIMAL(10,2) NOT NULL,
    stock INT NOT NULL DEFAULT 0,
    description TEXT,
    img VARCHAR(255),
    actif BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (categorie_id) REFERENCES categories(id)
);

CREATE TABLE IF NOT EXISTS adresses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    nom_complet VARCHAR(100) NOT NULL,
    telephone VARCHAR(20),
    ville VARCHAR(50),
    quartier VARCHAR(100),
    details TEXT,
    est_principale BOOLEAN DEFAULT FALSE,
    FOREIGN KEY (user_id) REFERENCES utilisateurs(id)
);

CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    adresse_id INT,
    total DECIMAL(10,2) NOT NULL,
    methode_paiement ENUM('mobile_money','carte','espece'),
    id_paiement VARCHAR(50),
    status ENUM('en_attente','en_cours','livree','annulee') DEFAULT 'en_attente',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES utilisateurs(id),
    FOREIGN KEY (adresse_id) REFERENCES adresses(id)
);

CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    produit_id INT NOT NULL,
    quantite INT NOT NULL,
    prix DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id),
    FOREIGN KEY (produit_id) REFERENCES produits(id)
);

CREATE TABLE IF NOT EXISTS panier (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    produit_id INT NOT NULL,
    quantite INT NOT NULL DEFAULT 1,
    UNIQUE KEY unique_panier (user_id, produit_id),
    FOREIGN KEY (user_id) REFERENCES utilisateurs(id),
    FOREIGN KEY (produit_id) REFERENCES produits(id)
);


-- INSERT IGNORE : ne crée pas de doublon si la ligne existe déjà (script réimportable)
INSERT IGNORE INTO roles (nom) VALUES ('admin'), ('client');

INSERT IGNORE INTO categories (nom)
VALUES ('Smartphones'), ('Télévisions'), ('Ordinateurs'), ('Audio'), ('Accessoires');

-- Compte administrateur par défaut : admin@electroshop.local / Admin@1234
-- Changez ce mot de passe dès la première connexion (Admin > Utilisateurs).
INSERT IGNORE INTO utilisateurs (role_id, user_name, email, user_password, email_verified_at)
VALUES (1, 'Administrateur', 'admin@electroshop.local', '$2y$10$nCzeSde1dqVf/TsQkSOuT.phu75NbEAWKyiSNFdZYCEKNMHKCyHzS', NOW());

-- Produits de démonstration : insérés uniquement si la table est vide
INSERT INTO produits (categorie_id, nom, marque, prix, stock, description, img)
SELECT * FROM (
    SELECT 1 AS categorie_id, 'Samsung Galaxy S24 Ultra' AS nom, 'Samsung' AS marque, 550000 AS prix, 15 AS stock,
           '200MP · 5000mAh · S Pen intégré · Snapdragon 8 Gen 3' AS description,
           'https://images.unsplash.com/photo-1610945265064-0e34e5519bbf?w=600&q=80' AS img
    UNION ALL
    SELECT 4, 'Sony WH-1000XM5', 'Sony', 95000, 20,
           'Réduction de bruit active · 30h autonomie · Hi-Res Audio',
           'https://images.unsplash.com/photo-1583394838336-acd977736f90?w=600&q=80'
    UNION ALL
    SELECT 3, 'MacBook Air M2 13"', 'Apple', 780000, 8,
           'Puce M2 · 8Go RAM · 256Go SSD · 18h autonomie',
           'https://images.unsplash.com/photo-1541807084-5c52b6b3adef?w=600&q=80'
) AS demo
WHERE NOT EXISTS (SELECT 1 FROM produits LIMIT 1);
