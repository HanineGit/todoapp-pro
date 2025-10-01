-- Base de données TodoList Avancée
-- Création de la base de données et des tables

CREATE DATABASE IF NOT EXISTS todolist_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE todolist_db;

-- Table des utilisateurs
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Table des catégories
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    color VARCHAR(7) DEFAULT '#8B7355',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_category_per_user (user_id, name)
);

-- Table des tâches
CREATE TABLE IF NOT EXISTS tasks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    category_id INT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    priority ENUM('low', 'medium', 'high') DEFAULT 'medium',
    status ENUM('pending', 'in_progress', 'completed') DEFAULT 'pending',
    due_date DATE NULL,
    completed_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
    INDEX idx_user_status (user_id, status),
    INDEX idx_due_date (due_date),
    INDEX idx_priority (priority)
);

-- Table des sous-tâches
CREATE TABLE IF NOT EXISTS subtasks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    task_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    completed BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE
);

-- Table des étiquettes
CREATE TABLE IF NOT EXISTS tags (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    name VARCHAR(50) NOT NULL,
    color VARCHAR(7) DEFAULT '#D2B48C',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_tag_per_user (user_id, name)
);

-- Table de liaison tâches-étiquettes
CREATE TABLE IF NOT EXISTS task_tags (
    task_id INT NOT NULL,
    tag_id INT NOT NULL,
    PRIMARY KEY (task_id, tag_id),
    FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE,
    FOREIGN KEY (tag_id) REFERENCES tags(id) ON DELETE CASCADE
);

-- Insertion de données de démonstration
INSERT INTO users (username, email, password_hash) VALUES 
('demo', 'demo@todolist.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

SET @demo_user_id = LAST_INSERT_ID();

INSERT INTO categories (user_id, name, color) VALUES 
(@demo_user_id, 'Travail', '#8B4513'),
(@demo_user_id, 'Personnel', '#CD853F'),
(@demo_user_id, 'Urgent', '#A0522D');

INSERT INTO tags (user_id, name, color) VALUES 
(@demo_user_id, 'Important', '#DEB887'),
(@demo_user_id, 'Rapide', '#F5DEB3'),
(@demo_user_id, 'Projet', '#D2B48C');

INSERT INTO tasks (user_id, category_id, title, description, priority, status, due_date) VALUES 
(@demo_user_id, 1, 'Finaliser le rapport mensuel', 'Compléter l\'analyse des données et rédiger les conclusions', 'high', 'in_progress', DATE_ADD(CURDATE(), INTERVAL 3 DAY)),
(@demo_user_id, 2, 'Planifier les vacances d\'été', 'Rechercher destinations et réserver hébergement', 'medium', 'pending', DATE_ADD(CURDATE(), INTERVAL 14 DAY)),
(@demo_user_id, 3, 'Réviser présentation client', 'Mettre à jour les slides et préparer la démonstration', 'high', 'pending', DATE_ADD(CURDATE(), INTERVAL 1 DAY)),
(@demo_user_id, 1, 'Organiser réunion équipe', 'Définir agenda et envoyer invitations', 'medium', 'completed', CURDATE());

INSERT INTO subtasks (task_id, title, completed) VALUES 
(1, 'Collecter données Q1', TRUE),
(1, 'Analyser tendances', TRUE),
(1, 'Rédiger conclusions', FALSE),
(3, 'Réviser contenu technique', FALSE),
(3, 'Préparer démonstration', FALSE);

-- Création d'un utilisateur MySQL pour l'application
CREATE USER IF NOT EXISTS 'todolist_user'@'localhost' IDENTIFIED BY 'todolist_password';
GRANT SELECT, INSERT, UPDATE, DELETE ON todolist_db.* TO 'todolist_user'@'localhost';
FLUSH PRIVILEGES;
