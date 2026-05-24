-- Migration pour ajouter les tables de structure hospitalière

-- Table pour les infrastructures
CREATE TABLE IF NOT EXISTS Infrastructures (
    id_infrastructure INT AUTO_INCREMENT PRIMARY KEY,
    id_etablissement INT NOT NULL,
    nom_infrastructure VARCHAR(100) NOT NULL,
    type_infrastructure ENUM('Urgences', 'Bloc_Operatoire', 'Laboratoire', 'Pharmacie', 'Autre') NOT NULL,
    capacite INT DEFAULT 0,
    responsable VARCHAR(100),
    statut ENUM('Actif', 'Inactif', 'Maintenance') DEFAULT 'Actif',
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
    date_modification DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (id_etablissement) REFERENCES Etablissement(id_etablissement) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table pour les services médicaux
CREATE TABLE IF NOT EXISTS Services_Medicaux (
    id_service INT AUTO_INCREMENT PRIMARY KEY,
    id_etablissement INT NOT NULL,
    nom_service VARCHAR(100) NOT NULL,
    type_service ENUM('Medecine', 'Chirurgie', 'Pediatrie', 'Clinique_Specialisee', 'Autre') NOT NULL,
    capacite_lits INT DEFAULT 0,
    nombre_personnel INT DEFAULT 0,
    responsable VARCHAR(100),
    statut ENUM('Actif', 'Inactif', 'Ferme') DEFAULT 'Actif',
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
    date_modification DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (id_etablissement) REFERENCES Etablissement(id_etablissement) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table pour le personnel
CREATE TABLE IF NOT EXISTS Personnel_Hospitalier (
    id_personnel_hospitalier INT AUTO_INCREMENT PRIMARY KEY,
    id_etablissement INT NOT NULL,
    id_personnel INT NULL, -- Lien avec la table Personnel existante
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    fonction VARCHAR(100) NOT NULL,
    categorie ENUM('Soignant', 'Administratif', 'Technique_Logistique') NOT NULL,
    specialite ENUM('Medecin', 'Infirmier', 'Aide_soignant', 'Sage_femme', 'Pharmacien', 'Kinesthesiste', 'Ergotherapeute', 'Psychologue', 'Direction_generale', 'Cadre_administratif', 'Secretaire_medical', 'Agent_service_hospitalier', 'Technicien_biomedical', 'Cuisinier', 'Agent_securite') NOT NULL,
    departement VARCHAR(100),
    date_embauche DATE,
    statut ENUM('Actif', 'Inactif', 'Conge', 'Parti') DEFAULT 'Actif',
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
    date_modification DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (id_etablissement) REFERENCES Etablissement(id_etablissement) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (id_personnel) REFERENCES Personnel(id_personnel) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table pour les sous-structures des services médicaux (Cliniques spécialisées)
CREATE TABLE IF NOT EXISTS Cliniques_Specialisees (
    id_clinique INT AUTO_INCREMENT PRIMARY KEY,
    id_service INT NOT NULL,
    nom_clinique VARCHAR(100) NOT NULL,
    specialite VARCHAR(100) NOT NULL,
    capacite INT DEFAULT 0,
    responsable VARCHAR(100),
    statut ENUM('Actif', 'Inactif') DEFAULT 'Actif',
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
    date_modification DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (id_service) REFERENCES Services_Medicaux(id_service) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;