-- Gestion des sessions actives uniques
-- Une seule session active par utilisateur

-- Ce script documente le système de gestion des sessions concurrentes

-- Configuration:
-- Limite: 1 session active par utilisateur
-- Action: Invalidation automatique des anciennes sessions
-- Vérification: Sur chaque page chargée
-- Nettoyage: Sessions expirées après 24h

-- Fonctionnalités:
-- ✅ Une seule session active par utilisateur
-- ✅ Nouvelle connexion invalide l'ancienne
-- ✅ Messages d'erreur clairs pour l'utilisateur
-- ✅ Nettoyage automatique des sessions expirées
-- ✅ Suivi par IP et user-agent

-- Implémentation:
-- Fichier principal: app/core/ActiveSessionManager.php
-- Table: active_sessions
-- Intégration: HomeController.php et index.php

-- Processus:
-- 1. Login réussi → Enregistrement de la nouvelle session
-- 2. Anciennes sessions de cet utilisateur → Invalidées
-- 3. Chaque page → Vérification de la session courante
-- 4. Session invalide → Déconnexion et redirection
-- 5. Activité → Mise à jour du timestamp

-- Exemples d'utilisation:
-- ActiveSessionManager::registerNewSession($userId) - Enregistrement après login
-- ActiveSessionManager::checkConcurrentLogin($userId) - Vérification sur pages
-- ActiveSessionManager::invalidateUserSessions($userId) - Invalidation manuelle

-- Messages générés:
-- "Votre compte est connecté depuis un autre appareil. Cette session a été déconnectée."

-- Sécurité:
-- ✓ Liaison utilisateur-session stricte
-- ✓ Suivi IP et user-agent
-- ✓ Invalidation immédiate des doublons
-- ✓ Nettoyage régulier des sessions orphelines
-- ✓ Protection contre les sessions fantômes

-- Structure de la table active_sessions:
-- user_id: Référence à l'utilisateur
-- session_id: ID de session PHP
-- ip_address: Adresse IP de connexion
-- user_agent: Informations navigateur
-- login_time: Heure de connexion
-- last_activity: Dernière activité
-- is_active: Statut de la session