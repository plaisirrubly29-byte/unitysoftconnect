-- Script de mise à jour de la table compagnie
-- Ajout des colonnes pour la gestion des trajets et du type de transport

ALTER TABLE compagnie 
ADD COLUMN transport_type ENUM('national', 'international') NULL AFTER trajet_globale,
ADD COLUMN ville_depart VARCHAR(100) NULL AFTER transport_type,
ADD COLUMN ville_arrivee VARCHAR(100) NULL AFTER ville_depart,
ADD COLUMN ville_escale VARCHAR(100) NULL AFTER ville_arrivee,
ADD COLUMN ville_arrivee_finale VARCHAR(100) NULL AFTER ville_escale,
ADD COLUMN ville_depart_2 VARCHAR(100) NULL AFTER ville_arrivee_finale,
ADD COLUMN ville_arrivee_2 VARCHAR(100) NULL AFTER ville_depart_2,
ADD COLUMN ville_depart_3 VARCHAR(100) NULL AFTER ville_arrivee_2,
ADD COLUMN ville_arrivee_3 VARCHAR(100) NULL AFTER ville_depart_3,
ADD COLUMN ville_destination_internationale VARCHAR(100) NULL AFTER ville_arrivee_3;