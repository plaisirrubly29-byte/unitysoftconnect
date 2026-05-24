-- Migration: Créer la table batiments
-- Date: 2026-01-17
-- Description: Création de la table batiments pour gérer les bâtiments des établissements

-- Supprimer la table si elle existe déjà (pour réinitialisation)
DROP TABLE IF EXISTS batiments;

-- Créer la table batiments
CREATE TABLE batiments (
    idBatiment INT AUTO_INCREMENT PRIMARY KEY COMMENT 'Identifiant unique du bâtiment',
    nomBatiment VARCHAR(100) NOT NULL COMMENT 'Nom du bâtiment',
    Localisation VARCHAR(255) NULL COMMENT 'Localisation précise du bâtiment',
    capacite INT NULL COMMENT 'Nombre de chambres disponibles',
    idresponsable INT NULL COMMENT 'ID du responsable du bâtiment',
    statut ENUM('Actif', 'Inactif', 'En travaux') DEFAULT 'Actif' COMMENT 'Statut du bâtiment',
    idEtablissement INT NOT NULL COMMENT 'ID de l\'établissement propriétaire',
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'Date de création',
    date_modification TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Date de dernière modification',
    
    -- Index pour améliorer les performances
    INDEX idx_etablissement (idEtablissement),
    INDEX idx_responsable (idresponsable),
    INDEX idx_statut (statut),
    
    -- Clé étrangère vers établissement
    CONSTRAINT fk_batiment_etablissement 
        FOREIGN KEY (idEtablissement) 
        REFERENCES etablissement(id_etablissement) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    
    -- Clé étrangère vers utilisateur (responsable)
    CONSTRAINT fk_batiment_responsable 
        FOREIGN KEY (idresponsable) 
        REFERENCES utilisateur(id_utilisateur) 
        ON DELETE SET NULL 
        ON UPDATE CASCADE
        
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Table des bâtiments des établissements';
