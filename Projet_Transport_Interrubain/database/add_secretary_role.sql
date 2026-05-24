-- ================================
-- Modification du champ rôle pour inclure le rôle secrétaire
-- ================================

-- Modification de la colonne rôle dans la table utilisateur
ALTER TABLE utilisateur 
MODIFY COLUMN rôle ENUM('passager', 'agent', 'admin', 'chauffeur', 'secrétaire') NOT NULL;