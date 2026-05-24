-- Protection CSRF pour le formulaire de login
-- Sécurité contre les attaques par formulaire

-- Ce script documente le système de protection CSRF

-- Configuration:
-- Taille du token: 32 octets (64 caractères hexadécimaux)
-- Stockage: En session PHP
-- Validation: Sur les requêtes POST de login
-- Méthode: Comparaison sécurisée avec hash_equals()

-- Fonctionnalités:
-- ✅ Génération automatique de tokens uniques
-- ✅ Validation des requêtes POST
-- ✅ Détection et logging des attaques CSRF
-- ✅ Protection du formulaire de login
-- ✅ Régénération sécurisée des tokens

-- Implémentation:
-- Fichier principal: app/core/CSRFTokenManager.php
-- Intégration: Formulaire de login dans home.php
-- Validation: HomeController.php

-- Processus:
-- 1. Génération du token lors de l'affichage du formulaire
-- 2. Inclusion du token dans un champ hidden
-- 3. Validation du token lors de la soumission
-- 4. Rejet des requêtes avec token invalide
-- 5. Logging des tentatives d'attaque

-- Exemples d'utilisation:
-- CSRFTokenManager::generateToken() - Génération du token
-- CSRFTokenManager::getTokenField() - Champ HTML
-- CSRFTokenManager::validateLoginForm() - Validation spécifique login
-- CSRFTokenManager::validateToken($token) - Validation générale

-- Sécurité:
-- ✓ Tokens cryptographiquement sécurisés
-- ✓ Comparaison timing-attack résistante
-- ✓ Logging des tentatives d'attaque
-- ✓ Stockage sécurisé en session
-- ✓ Régénération après utilisation

-- Messages d'erreur:
-- "Requête invalide - Protection CSRF activée"
-- Logging: "CSRF attack detected from IP: X.X.X.X"

-- Structure du token:
-- Longueur: 32 octets aléatoires
-- Encodage: Hexadécimal (64 caractères)
-- Source: random_bytes() de PHP 7+
-- Stockage: $_SESSION['csrf_token']