-- Structure complète de la base de données pour le projet TransInter

-- Table : compagnie
CREATE TABLE IF NOT EXISTS compagnie (
    id_compagnie INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    matricule VARCHAR(50) UNIQUE,
    adresse TEXT NOT NULL,
    telephone VARCHAR(20) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    statut ENUM('actif', 'inactif', '0', '1') DEFAULT '1',
    numero_licence VARCHAR(50) NULL,
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Table : utilisateur
CREATE TABLE IF NOT EXISTS utilisateur (
    id_utilisateur INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    mot_de_passe VARCHAR(255) NOT NULL,
    rôle ENUM('admin', 'agent', 'secretaire', 'secrétaire', 'passager') DEFAULT 'passager',
    id_compagnie INT NULL,
    statut ENUM('actif', 'inactif', 'en_attente', '0', '1') DEFAULT 'en_attente',
    blocked_due_to_company TINYINT(1) DEFAULT 0,
    date_inscription TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_compagnie) REFERENCES compagnie(id_compagnie)
        ON DELETE SET NULL ON UPDATE CASCADE
);

-- Table : vehicule
CREATE TABLE IF NOT EXISTS vehicule (
    id_vehicule INT AUTO_INCREMENT PRIMARY KEY,
    type VARCHAR(50) NOT NULL,
    capacite INT NOT NULL,
    immatriculation VARCHAR(50) UNIQUE NOT NULL,
    id_compagnie INT NULL,
    id_agent INT NULL,
    trajet_type ENUM('simple', 'escale', 'multiple') NULL,
    transport_type ENUM('national', 'international') NULL,
    ville_depart VARCHAR(100) NULL,
    ville_arrivee VARCHAR(100) NULL,
    ville_escale VARCHAR(100) NULL,
    ville_arrivee_finale VARCHAR(100) NULL,
    ville_depart_2 VARCHAR(100) NULL,
    ville_arrivee_2 VARCHAR(100) NULL,
    ville_depart_3 VARCHAR(100) NULL,
    ville_arrivee_3 VARCHAR(100) NULL,
    ville_destination_internationale VARCHAR(100) NULL,
    FOREIGN KEY (id_compagnie) REFERENCES compagnie(id_compagnie)
        ON DELETE SET NULL ON UPDATE CASCADE,
    FOREIGN KEY (id_agent) REFERENCES utilisateur(id_utilisateur)
        ON DELETE SET NULL ON UPDATE CASCADE
);

-- Table : trajet
CREATE TABLE IF NOT EXISTS trajet (
    id_trajet INT AUTO_INCREMENT PRIMARY KEY,
    id_compagnie INT NOT NULL,
    ville_depart VARCHAR(100) NOT NULL,
    ville_arrivee VARCHAR(100) NOT NULL,
    prix DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (id_compagnie) REFERENCES compagnie(id_compagnie)
        ON DELETE CASCADE ON UPDATE CASCADE
);

-- Table : horaire
CREATE TABLE IF NOT EXISTS horaire (
    id_horaire INT AUTO_INCREMENT PRIMARY KEY,
    id_trajet INT NOT NULL,
    heure_depart TIME NOT NULL,
    heure_arrivee TIME NOT NULL,
    date DATE NOT NULL,
    FOREIGN KEY (id_trajet) REFERENCES trajet(id_trajet)
        ON DELETE CASCADE ON UPDATE CASCADE
);

-- Table : poste_siege
CREATE TABLE IF NOT EXISTS poste_siege (
    id_siege INT AUTO_INCREMENT PRIMARY KEY,
    id_vehicule INT NOT NULL,
    numero_siege INT NOT NULL,
    statut ENUM('libre', 'réservé', 'occupé') DEFAULT 'libre',
    FOREIGN KEY (id_vehicule) REFERENCES vehicule(id_vehicule)
        ON DELETE CASCADE ON UPDATE CASCADE
);

-- Table : reservation
CREATE TABLE IF NOT EXISTS reservation (
    id_reservation INT AUTO_INCREMENT PRIMARY KEY,
    id_utilisateur INT NOT NULL,
    id_trajet INT NOT NULL,
    id_siege INT NOT NULL,
    id_secretaire INT NULL,
    date_reservation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id_utilisateur)
        ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (id_trajet) REFERENCES trajet(id_trajet)
        ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (id_siege) REFERENCES poste_siege(id_siege)
        ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (id_secretaire) REFERENCES utilisateur(id_utilisateur)
        ON DELETE SET NULL ON UPDATE CASCADE
);

-- Table : affectation
CREATE TABLE IF NOT EXISTS affectation (
    id_affectation INT AUTO_INCREMENT PRIMARY KEY,
    id_vehicule INT NOT NULL,
    id_trajet INT NOT NULL,
    date_affectation DATE NOT NULL,
    FOREIGN KEY (id_vehicule) REFERENCES vehicule(id_vehicule)
        ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (id_trajet) REFERENCES trajet(id_trajet)
        ON DELETE CASCADE ON UPDATE CASCADE
);

-- Table : agent_validation
CREATE TABLE IF NOT EXISTS agent_validation (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_agent INT NOT NULL,
    nom VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    id_compagnie INT NOT NULL,
    statut ENUM('en_attente', 'valide', 'refuse') DEFAULT 'en_attente',
    date_demande TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_agent) REFERENCES utilisateur(id_utilisateur)
        ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (id_compagnie) REFERENCES compagnie(id_compagnie)
        ON DELETE CASCADE ON UPDATE CASCADE
);

-- Table : company_registration_requests
CREATE TABLE IF NOT EXISTS company_registration_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    company_name VARCHAR(100) NOT NULL,
    contact_person VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    address TEXT NOT NULL,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Table : password_resets
CREATE TABLE IF NOT EXISTS password_resets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) NOT NULL,
    token VARCHAR(255) NOT NULL,
    expires_at DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    INDEX idx_token (token),
    INDEX idx_expires (expires_at)
);

-- Table : affectation_chauffeur
CREATE TABLE IF NOT EXISTS affectation_chauffeur (
    id_affectation_chauffeur INT AUTO_INCREMENT PRIMARY KEY,
    id_trajet INT NOT NULL,
    id_utilisateur INT NOT NULL,
    date_affectation DATE NOT NULL,
    statut ENUM('active', 'inactive') DEFAULT 'active',
    FOREIGN KEY (id_trajet) REFERENCES trajet(id_trajet)
        ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id_utilisateur)
        ON DELETE CASCADE ON UPDATE CASCADE
);