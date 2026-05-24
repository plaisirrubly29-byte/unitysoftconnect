-- Migration : Ajout du champ spécialisation dans la table utilisateur
-- Date : 2026-01-15
-- Description : Ajoute un champ pour stocker la spécialisation/poste du personnel

USE hospinet;

-- Ajouter la colonne specialisation dans la table utilisateur
ALTER TABLE utilisateur 
ADD COLUMN specialisation VARCHAR(100) NULL AFTER adresse;

-- Index pour faciliter les recherches par specialisation
CREATE INDEX idx_specialisation ON utilisateur(specialisation);

-- Afficher la structure mise à jour
DESCRIBE utilisateur;
