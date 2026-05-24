-- ================================
-- Modification de la table utilisateur pour correspondre au formulaire "ajouter utilisateur"
-- ================================

-- 1. Ajouter les colonnes manquantes
ALTER TABLE utilisateur 
ADD COLUMN prenom VARCHAR(100) NULL AFTER nom;

ALTER TABLE utilisateur 
ADD COLUMN nom_utilisateur VARCHAR(100) NULL AFTER prenom;

ALTER TABLE utilisateur 
ADD COLUMN permissions_admin TEXT NULL AFTER statut;

-- 2. Mettre à jour les contraintes pour mieux refléter l'utilisation réelle
-- Modifier le champ rôle pour n'inclure que les rôles utilisés dans le formulaire
ALTER TABLE utilisateur 
MODIFY COLUMN rôle ENUM('admin', 'agent') NOT NULL DEFAULT 'agent';

-- 3. Mettre à jour le champ statut pour correspondre aux valeurs utilisées
ALTER TABLE utilisateur 
MODIFY COLUMN statut ENUM('actif', 'inactif', 'en_attente') DEFAULT 'en_attente';

-- 4. Ajouter des index pour améliorer les performances
CREATE INDEX idx_utilisateur_nom ON utilisateur(nom);
CREATE INDEX idx_utilisateur_prenom ON utilisateur(prenom);
CREATE INDEX idx_utilisateur_nom_utilisateur ON utilisateur(nom_utilisateur);
CREATE INDEX idx_utilisateur_role ON utilisateur(rôle);
CREATE INDEX idx_utilisateur_statut ON utilisateur(statut);

-- 5. Ajouter une contrainte pour s'assurer que les agents ont une compagnie
-- Note: Cette contrainte doit être appliquée au niveau applicatif plutôt qu'au niveau base de données
-- car les admins ne nécessitent pas de compagnie

-- 6. Mettre à jour les données existantes pour remplir les nouveaux champs
-- Pour les utilisateurs existants, utiliser le nom comme prénom si prénom est vide
UPDATE utilisateur 
SET prenom = nom 
WHERE prenom IS NULL OR prenom = '';

-- Pour les utilisateurs existants, utiliser le nom comme nom_utilisateur si vide
UPDATE utilisateur 
SET nom_utilisateur = nom 
WHERE nom_utilisateur IS NULL OR nom_utilisateur = '';

-- 7. Vérification de la structure finale
DESCRIBE utilisateur;

-- 8. Afficher les modifications apportées
SELECT 
    COLUMN_NAME,
    COLUMN_TYPE,
    IS_NULLABLE,
    COLUMN_DEFAULT,
    EXTRA
FROM INFORMATION_SCHEMA.COLUMNS 
WHERE TABLE_NAME = 'utilisateur' 
AND TABLE_SCHEMA = DATABASE()
ORDER BY ORDINAL_POSITION;