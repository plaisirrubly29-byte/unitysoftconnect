-- Ajouter le champ premier_connexion à la table Login
ALTER TABLE Login 
ADD COLUMN premier_connexion BOOLEAN DEFAULT TRUE AFTER statut;
