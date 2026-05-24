-- Update script to add the missing id_secretaire column to the reservation table
-- This column was defined in structure.sql but missing from the actual database

-- Add the id_secretaire column to the reservation table
ALTER TABLE reservation 
ADD COLUMN id_secretaire INT NULL AFTER id_siege;

-- Add the foreign key constraint for id_secretaire
ALTER TABLE reservation 
ADD CONSTRAINT fk_reservation_secretaire 
FOREIGN KEY (id_secretaire) REFERENCES utilisateur(id_utilisateur) 
ON DELETE SET NULL ON UPDATE CASCADE;

-- Add a comment to indicate this script has been run
SELECT 'Reservation table updated successfully - id_secretaire column added' as result;