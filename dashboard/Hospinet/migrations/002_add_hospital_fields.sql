-- Migration pour étendre la structure de la table établissement avec les champs nécessaires pour enregistrer un hôpital
ALTER TABLE Etablissement 
ADD COLUMN region VARCHAR(100),
ADD COLUMN pays VARCHAR(100) DEFAULT 'France',
ADD COLUMN site_web VARCHAR(255),
ADD COLUMN nombre_lits INT DEFAULT 0,
ADD COLUMN nombre_services INT DEFAULT 0,
ADD COLUMN nombre_personnel INT DEFAULT 0,
ADD COLUMN services_specialises TEXT,
ADD COLUMN directeur_nom VARCHAR(100),
ADD COLUMN coordonnees_geographiques VARCHAR(50),
ADD COLUMN pharmacie_hospitaliere BOOLEAN DEFAULT FALSE,
ADD COLUMN code_ministere_sante VARCHAR(50),
ADD COLUMN date_enregistrement_systeme DATETIME DEFAULT CURRENT_TIMESTAMP;

-- Création de la table Services_Medicaux pour gérer les services spécialisés
CREATE TABLE IF NOT EXISTS Services_Medicaux (
    id_service INT AUTO_INCREMENT PRIMARY KEY,
    id_etablissement INT NOT NULL,
    nom_service VARCHAR(100) NOT NULL,
    description TEXT,
    responsable VARCHAR(100),
    nombre_personnel INT DEFAULT 0,
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_etablissement) REFERENCES Etablissement(id_etablissement) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Création de la table Specialites_Medicales pour gérer les spécialités médicales
CREATE TABLE IF NOT EXISTS Specialites_Medicales (
    id_specialite INT AUTO_INCREMENT PRIMARY KEY,
    id_etablissement INT NOT NULL,
    nom_specialite VARCHAR(100) NOT NULL,
    description TEXT,
    nombre_medecins INT DEFAULT 0,
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_etablissement) REFERENCES Etablissement(id_etablissement) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;