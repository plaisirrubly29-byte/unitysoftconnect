-- Contrôle d'accès administrateur pour les compagnies bloquées
-- Permet la consultation en lecture seule des données bloquées

-- Ce script documente le système de contrôle d'accès pour les administrateurs

-- Fonctionnalités:
-- ✅ Consultation en lecture seule des compagnies bloquées
-- ✅ Interdiction des modifications sur les compagnies bloquées
-- ✅ Accès complet pour les compagnies actives
-- ✅ Messages d'erreur clairs pour l'interface utilisateur

-- Hiérarchie des permissions:
-- ADMIN + Compagnie ACTIVE = Accès complet (lecture + écriture)
-- ADMIN + Compagnie BLOQUÉE = Lecture seule
-- NON-ADMIN + Compagnie BLOQUÉE = Accès refusé

-- Implémentation:
-- Fichier principal: app/core/AdminAccessControl.php
-- Helpers: app/core/admin_company_access.php
-- Utilisation: Inclure les helpers dans les contrôleurs admin

-- Exemples d'utilisation:
-- adminCanReadCompanyData($userId, $companyId) - Vérifie lecture
-- adminCanModifyCompanyData($userId, $companyId) - Vérifie modification
-- getCompanyDataAccessLevel($userId, $companyId) - Niveau d'accès
-- requireCompanyWriteAccess($userId, $companyId) - Middleware protection

-- Messages générés:
-- "Consultation en lecture seule autorisée pour la compagnie bloquée 'NOM'"
-- "Modification interdite : La compagnie 'NOM' est bloquée"
-- "Accès complet autorisé pour la compagnie 'NOM'"