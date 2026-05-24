-- ================================
-- Table : affectation_chauffeur
-- ================================
-- Table pour gérer l'affectation des chauffeurs aux bus

CREATE TABLE IF NOT EXISTS affectation_chauffeur (
    id_affectation_chauffeur INT AUTO_INCREMENT PRIMARY KEY,
    id_vehicule INT NOT NULL,
    id_chauffeur INT NOT NULL,
    date_affectation DATE DEFAULT CURRENT_DATE,
    statut ENUM('actif', 'inactif') DEFAULT 'actif',
    FOREIGN KEY (id_vehicule) REFERENCES vehicule(id_vehicule)
        ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (id_chauffeur) REFERENCES utilisateur(id_utilisateur)
        ON DELETE CASCADE ON UPDATE CASCADE,
    UNIQUE KEY unique_affectation (id_vehicule, id_chauffeur, statut)
);