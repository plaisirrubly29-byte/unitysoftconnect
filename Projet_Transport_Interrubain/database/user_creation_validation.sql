-- Validation conditionnelle de création d'utilisateurs
-- Empêche la création si la compagnie est bloquée ou inexistante

-- Ce script documente le système de validation pour la création d'utilisateurs

-- Fonctionnalités:
-- ✅ Validation de l'existence de la compagnie
-- ✅ Validation du statut actif de la compagnie
-- ✅ Messages d'erreur clairs pour l'utilisateur
-- ✅ Helpers pour intégration facile dans les formulaires

-- Conditions de validation:
-- COMPAGNIE EXISTANTE + STATUT ACTIF = Création autorisée
-- COMPAGNIE EXISTANTE + STATUT INACTIF = Création refusée
-- COMPAGNIE INEXISTANTE = Création refusée

-- Implémentation:
-- Fichier principal: app/core/UserCreationValidator.php
-- Helpers: app/core/user_creation_helpers.php
-- Utilisation: Inclure les helpers dans les formulaires de création

-- Exemples d'utilisation:
-- validateUserCreationConditions($companyId) - Validation principale
-- requireValidCompanyForUserCreation($companyId) - Middleware
-- getActiveCompaniesForDropdown() - Liste des compagnies actives
-- generateActiveCompaniesDropdown() - HTML du dropdown

-- Messages générés:
-- "Impossible de créer un utilisateur : la compagnie n'existe pas."
-- "Impossible de créer un utilisateur : la compagnie 'NOM' est bloquée/désactivée."
-- "Création d'utilisateur autorisée."

-- Intégration recommandée:
-- Dans les contrôleurs: utiliser processUserCreationRequest()
-- Dans les formulaires: utiliser generateActiveCompaniesDropdown()
-- Pour la validation: utiliser validateUserCreationConditions()