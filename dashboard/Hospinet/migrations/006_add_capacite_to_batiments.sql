-- Migration: Ajouter la colonne capacite à la table batiments
-- Date: 2026-01-17
-- Description: Ajoute le champ capacite (nombre de chambres) à la table batiments

-- Vérifier si la colonne existe déjà avant de l'ajouter
SET @dbname = DATABASE();
SET @tablename = 'batiments';
SET @columnname = 'capacite';
SET @preparedStatement = (SELECT IF(
  (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE
      (table_name = @tablename)
      AND (table_schema = @dbname)
      AND (column_name = @columnname)
  ) > 0,
  'SELECT 1',
  CONCAT('ALTER TABLE ', @tablename, ' ADD COLUMN ', @columnname, ' INT NULL AFTER Localisation')
));
PREPARE alterIfNotExists FROM @preparedStatement;
EXECUTE alterIfNotExists;
DEALLOCATE PREPARE alterIfNotExists;

-- Ajouter un commentaire sur la colonne
ALTER TABLE batiments MODIFY COLUMN capacite INT NULL COMMENT 'Nombre de chambres disponibles dans le bâtiment';
