-- Migration pour ajouter les champs manquants à la table établissement
ALTER TABLE Etablissement 
ADD COLUMN IF NOT EXISTS region VARCHAR(100),
ADD COLUMN IF NOT EXISTS pays VARCHAR(100) DEFAULT 'France',
ADD COLUMN IF NOT EXISTS site_web VARCHAR(255),
ADD COLUMN IF NOT EXISTS nombre_lits INT DEFAULT 0,
ADD COLUMN IF NOT EXISTS nombre_services INT DEFAULT 0,
ADD COLUMN IF NOT EXISTS nombre_personnel INT DEFAULT 0,
ADD COLUMN IF NOT EXISTS services_specialises TEXT,
ADD COLUMN IF NOT EXISTS coordonnees_geographiques VARCHAR(50),
ADD COLUMN IF NOT EXISTS pharmacie_hospitaliere BOOLEAN DEFAULT FALSE,
ADD COLUMN IF NOT EXISTS code_ministere_sante VARCHAR(50),
ADD COLUMN IF NOT EXISTS date_enregistrement_systeme DATETIME DEFAULT CURRENT_TIMESTAMP,
ADD COLUMN IF NOT EXISTS ville VARCHAR(100),
ADD COLUMN IF NOT EXISTS code_postal VARCHAR(10);

-- Mise à jour de la colonne type pour inclure plus de types d'établissements
ALTER TABLE Etablissement MODIFY COLUMN type ENUM('Hopital','Centre_Sante','Pharmacie','Clinique','CHU','Clinique_Specialisee','Autre') NOT NULL;