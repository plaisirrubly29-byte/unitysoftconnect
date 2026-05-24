-- Gestion des rôles utilisateurs
-- Attribution réservée aux administrateurs uniquement

-- Ce script documente le système de gestion des rôles utilisateurs

-- Configuration:
-- Attribution: Réservée aux administrateurs
-- Rôles disponibles: Administrateur, Agent de compagnie
-- Rôles exclus: Chauffeur, Secrétaire
-- Protection: Auto-rétrogradation admin interdite
-- Logging: Historique des changements

-- Fonctionnalités:
-- ✅ Seuls les admins peuvent modifier les rôles
-- ✅ Validation stricte des rôles autorisés
-- ✅ Protection contre l'auto-rétrogradation
-- ✅ Historique des changements de rôle
-- ✅ Interface différente selon le rôle utilisateur

-- Implémentation:
-- Fichier principal: app/core/UserRoleManager.php
-- Helpers: app/core/user_role_helpers.php
-- Table: role_changes
-- Intégration: Formulaires d'édition utilisateur

-- Processus:
-- 1. Vérification admin avant modification
-- 2. Validation du rôle demandé
-- 3. Application du changement
-- 4. Enregistrement dans l'historique
-- 5. Affichage différent selon le rôle

-- Rôles autorisés pour attribution admin:
-- 'admin' => 'Administrateur'
-- 'agent' => 'Agent de compagnie'

-- Rôles systèmes (non modifiables par interface):
-- 'secretaire'/'secrétaire' => 'Secrétaire'
-- 'passager' => 'Passager'

-- Exemples d'utilisation:
-- currentUserCanModifyRoles() - Vérification des permissions
-- generateAdminRoleDropdown() - Génération interface
-- processRoleUpdateRequest() - Traitement modification
-- getUserRoleHistory() - Historique des changements

-- Sécurité:
-- ✓ Vérification admin obligatoire
-- ✓ Validation des rôles autorisés
-- ✓ Protection auto-rétrogradation
-- ✓ Logging complet des modifications
-- ✓ Interface adaptative selon permissions

-- Messages d'erreur:
-- "Accès refusé : seuls les administrateurs peuvent modifier les rôles."
-- "Vous ne pouvez pas vous retirer les droits d'administrateur."
-- "Rôle invalide : '[rôle]'"

-- Structure de la table role_changes:
-- user_id: Utilisateur dont le rôle change
-- new_role: Nouveau rôle attribué
-- changed_by: Administrateur ayant effectué le changement
-- change_date: Date et heure du changement