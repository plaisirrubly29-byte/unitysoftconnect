-- ================================
-- Add company and agent tracking to vehicule table
-- ================================

-- Add columns to track which company and agent added the bus
ALTER TABLE vehicule 
ADD COLUMN id_compagnie INT NULL,
ADD COLUMN id_agent INT NULL,
ADD COLUMN date_ajout DATE DEFAULT CURRENT_DATE,
ADD FOREIGN KEY (id_compagnie) REFERENCES compagnie(id_compagnie) ON DELETE SET NULL ON UPDATE CASCADE,
ADD FOREIGN KEY (id_agent) REFERENCES utilisateur(id_utilisateur) ON DELETE SET NULL ON UPDATE CASCADE;