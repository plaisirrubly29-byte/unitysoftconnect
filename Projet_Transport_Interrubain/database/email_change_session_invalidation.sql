-- Système de changement d'email avec invalidation de session
-- Le changement d'email invalide la session - reconnexion obligatoire

-- Ce script documente le système de gestion des changements d'email

-- Configuration:
-- Détection: Automatique des changements d'email
-- Action: Invalidation immédiate des sessions
-- Redirection: Vers page login avec message
-- Sécurité: Vérification d'unicité des emails

-- Fonctionnalités:
-- ✅ Détection automatique des changements d'email
-- ✅ Invalidation immédiate des sessions actives
-- ✅ Vérification d'unicité des adresses email
-- ✅ Logging des changements d'email
-- ✅ Messages clairs pour l'utilisateur
-- ✅ Reconnexion obligatoire après changement

-- Implémentation:
-- Fichier principal: app/core/EmailChangeSessionManager.php
-- Helpers: app/core/email_change_handlers.php
-- Table de logs: email_change_logs
-- Intégration: Formulaires de modification email

-- Processus:
-- 1. Comparaison de l'ancien et nouveau email
-- 2. Invalidation des sessions si différent
-- 3. Enregistrement dans les logs
-- 4. Destruction de la session locale
-- 5. Redirection vers login avec message

-- Exemples d'utilisation:
-- processEmailUpdateWithSessionInvalidation() - Traitement complet
-- validateEmailUniqueness() - Vérification unicité
-- handleEmailModificationRequest() - Middleware traitement
-- getEmailChangeWarning() - Message d'avertissement
-- updateUserEmail() - Wrapper mise à jour

-- Messages générés:
-- "Votre email a été modifié. Veuillez vous reconnecter avec votre nouvelle adresse email."
-- "Cette adresse email est déjà utilisée par un autre utilisateur."

-- Sécurité:
-- ✓ Détection obligatoire des changements
-- ✓ Invalidation complète des sessions
-- ✓ Vérification d'unicité avant mise à jour
-- ✓ Logging des modifications
-- ✓ Redirection sécurisée

-- Cas d'utilisation:
-- Modification profil utilisateur
-- Administration des comptes
-- Mise à jour des informations personnelles
-- Changement de contact principal

-- Structure de vérification:
-- Email identique = Pas d'action
-- Email différent = Invalidation + Reconnexion obligatoire