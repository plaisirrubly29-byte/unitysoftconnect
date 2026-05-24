-- Migration pour étendre la table établissement avec les champs nécessaires pour les hôpitaux
-- Ajout des champs pour les hôpitaux selon les spécifications

-- Ajout de champs pour les capacités et ressources
ALTER TABLE Etablissement 
ADD COLUMN IF NOT EXISTS nombre_lits INT DEFAULT 0,
ADD COLUMN IF NOT EXISTS nombre_services INT DEFAULT 0,
ADD COLUMN IF NOT EXISTS nombre_personnel INT DEFAULT 0,
ADD COLUMN IF NOT EXISTS site_web VARCHAR(255),
ADD COLUMN IF NOT EXISTS directeur_nom VARCHAR(100),
ADD COLUMN IF NOT EXISTS coordonnees_geographiques VARCHAR(50), -- Format "latitude,longitude"
ADD COLUMN IF NOT EXISTS region VARCHAR(100),
ADD COLUMN IF NOT EXISTS departement VARCHAR(100),
ADD COLUMN IF NOT EXISTS services_specialises TEXT,
ADD COLUMN IF NOT EXISTS pharmacie_hospitaliere ENUM('Oui', 'Non') DEFAULT 'Non',
ADD COLUMN IF NOT EXISTS date_enregistrement DATETIME DEFAULT CURRENT_TIMESTAMP;

-- Création d'une table pour les services médicaux si elle n'existe pas
CREATE TABLE IF NOT EXISTS Services_Medicaux (
    id_service INT AUTO_INCREMENT PRIMARY KEY,
    id_etablissement INT NOT NULL,
    nom_service VARCHAR(100) NOT NULL,
    description TEXT,
    statut ENUM('Actif', 'Inactif') DEFAULT 'Actif',
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_etablissement) REFERENCES Etablissement(id_etablissement) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Création d'une table pour les spécialités médicales si elle n'existe pas
CREATE TABLE IF NOT EXISTS Specialites_Medicales (
    id_specialite INT AUTO_INCREMENT PRIMARY KEY,
    id_etablissement INT NOT NULL,
    nom_specialite VARCHAR(100) NOT NULL,
    statut ENUM('Actif', 'Inactif') DEFAULT 'Actif',
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_etablissement) REFERENCES Etablissement(id_etablissement) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;