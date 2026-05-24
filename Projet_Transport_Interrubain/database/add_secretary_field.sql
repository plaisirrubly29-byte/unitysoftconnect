-- ================================
-- Ajout du champ secretaire à la table reservation
-- ================================

-- Ajout de la colonne id_secretaire à la table reservation
ALTER TABLE reservation 
ADD COLUMN id_secretaire INT NULL AFTER id_siege;

-- Ajout de la contrainte de clé étrangère pour lier à la table utilisateur
ALTER TABLE reservation 
ADD CONSTRAINT fk_reservation_secretaire 
FOREIGN KEY (id_secretaire) REFERENCES utilisateur(id_utilisateur)
ON DELETE SET NULL ON UPDATE CASCADE;

-- Ajout d'un index pour améliorer les performances
CREATE INDEX idx_reservation_secretaire ON reservation(id_secretaire);