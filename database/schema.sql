-- Base de données du Helpdesk (jour 4).
-- À exécuter une fois dans MySQL :
--   mysql -u root < database/schema.sql
-- ou en important ce fichier dans phpMyAdmin.

CREATE DATABASE IF NOT EXISTS helpdesk
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE helpdesk;

-- Utilisateurs de l'application
CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    firstname VARCHAR(100) NOT NULL,
    lastname VARCHAR(100) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    -- Toujours un hash produit par password_hash(), jamais le mot de passe en clair
    password VARCHAR(255) NOT NULL,
    role ENUM('user', 'technician', 'admin') NOT NULL DEFAULT 'user',
    -- Uniquement pour les techniciens (jour 2 : Technician a une spécialité)
    speciality VARCHAR(100) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- Demandes d'assistance
CREATE TABLE IF NOT EXISTS tickets (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(180) NOT NULL,
    description TEXT NOT NULL,
    priority ENUM('low', 'normal', 'high', 'urgent') NOT NULL DEFAULT 'normal',
    status ENUM('open', 'in_progress', 'waiting', 'closed') NOT NULL DEFAULT 'open',
    -- Créateur du ticket, obligatoire
    user_id INT UNSIGNED NOT NULL,
    -- Technicien affecté, NULL tant que personne n'a pris le ticket
    technician_id INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    INDEX idx_tickets_status (status),
    INDEX idx_tickets_user (user_id),
    INDEX idx_tickets_created (created_at),

    -- Un utilisateur qui a créé des tickets ne peut pas être supprimé
    CONSTRAINT fk_ticket_user
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE RESTRICT,

    -- Si le technicien est supprimé, le ticket redevient non affecté
    CONSTRAINT fk_ticket_technician
        FOREIGN KEY (technician_id) REFERENCES users (id)
        ON DELETE SET NULL
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;
