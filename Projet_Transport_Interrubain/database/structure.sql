-- ================================
-- 3. Table : vehicule
-- ================================
CREATE TABLE vehicule (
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