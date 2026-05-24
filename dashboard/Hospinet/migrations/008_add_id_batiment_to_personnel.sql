-- Migration: Ajouter id_batiment à la table personnel
-- Date: 2026-01-15
-- Description: Ajouter la colonne id_batiment pour lier le personnel aux bâtiments

-- Ajouter la colonne id_batiment
ALTER TABLE personnel 
ADD COLUMN id_batiment INT NULL COMMENT 'ID du bâtiment d\'affectation' AFTER categorie;

-- Ajouter un index pour améliorer les performances
ALTER TABLE personnel 
ADD INDEX idx_batiment (id_batiment);

-- Ajouter une clé étrangère vers la table batiments
ALTER TABLE personnel 
ADD CONSTRAINT fk_personnel_batiment 
    FOREIGN KEY (id_batiment) 
    REFERENCES batiments(idBatiment) 
    ON DELETE SET NULL 
    ON UPDATE CASCADE;
