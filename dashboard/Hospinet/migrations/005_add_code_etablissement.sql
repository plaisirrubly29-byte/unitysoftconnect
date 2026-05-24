-- Migration pour ajouter le champ code à la table établissement
ALTER TABLE Etablissement 
ADD COLUMN IF NOT EXISTS code VARCHAR(50) UNIQUE;