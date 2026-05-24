-- Système de protection CSRF complète
-- Protection de tous les formulaires, même en interne

-- Ce script documente le système de protection CSRF

-- Configuration:
-- Tokens: Uniques et sécurisés (32 bytes)
-- Expiration: Automatique après 1 heure
-- Nettoyage: Des tokens expirés
-- Validation: Stricte pour toutes les requêtes
-- Logging: Des tentatives suspectes

-- Fonctionnalités:
-- ✅ Génération de tokens uniques
-- ✅ Validation stricte des formulaires
-- ✅ Protection même en interne
-- ✅ Support AJAX et formulaires
-- ✅ Vérification d'origine
-- ✅ Messages d'erreur clairs
-- ✅ Logging des attaques potentielles

-- Implémentation:
-- Fichier principal: app/core/CSRFProtectionManager.php
-- Helpers: app/core/csrf_protection_helpers.php
-- Intégration: Tous les formulaires de l'application

-- Processus:
-- 1. Génération de token unique par requête
-- 2. Stockage sécurisé en session
-- 3. Validation sur toutes les requêtes POST
-- 4. Nettoyage automatique des tokens expirés
-- 5. Logging des tentatives suspectes

-- Exemples d'utilisation:
-- protectFormFromCSRF() - Protection automatique
-- csrf_hidden_input() - Champ hidden pour formulaires
-- validateCSRFSubmission() - Validation manuelle
-- secure_form_start() - Wrapper formulaire sécurisé
-- requireStrictCSRFProtection() - Protection renforcée

-- Messages générés:
-- "Erreur de sécurité : Requête non autorisée. Veuillez réessayer."
-- "Accès refusé : requête externe non autorisée."

-- Sécurité:
-- ✓ Tokens cryptographiquement sécurisés
-- ✓ Comparaison sécurisée avec hash_equals()
-- ✓ Protection même pour requêtes internes
-- ✓ Validation obligatoire pour toutes les actions
-- ✓ Logging des tentatives d'attaque

-- Cas d'utilisation:
-- Formulaires de login/inscription
-- Modifications de profil
-- Actions administratives
-- Requêtes AJAX sensibles
-- Toute soumission de formulaire

-- Structure de protection:
-- Toutes les requêtes POST → Validation CSRF obligatoire
-- Tokens à usage unique → Sécurité maximale
-- Expiration automatique → Prévention des réutilisations