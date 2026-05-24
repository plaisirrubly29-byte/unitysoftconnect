-- Script to add matricule field to compagnie table
ALTER TABLE compagnie 
ADD COLUMN matricule VARCHAR(50) NULL AFTER nom;