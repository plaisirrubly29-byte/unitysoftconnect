-- Configuration de l'expiration automatique des sessions
-- Timeout après 30 minutes d'inactivité

-- Ce script documente le système d'expiration des sessions

-- Configuration:
-- Durée: 30 minutes d'inactivité
-- Action: Déconnexion automatique et redirection
-- Vérification: Sur chaque page chargée
-- Mise à jour: Automatique à chaque activité

-- Fonctionnalités:
-- ✅ Expiration automatique après inactivité
-- ✅ Ré-authentification obligatoire
-- ✅ Messages d'avertissement clairs
-- ✅ Logs d'activité de session
-- ✅ Destruction sécurisée des sessions

-- Implémentation:
-- Fichier principal: app/core/SessionTimeoutManager.php
-- Helpers: app/core/session_timeout_helpers.php
-- Intégration: Ajouté dans index.php

-- Exemples d'utilisation:
-- enforceSessionTimeout(30) - Vérification principale
-- updateSessionActivity(30) - Mise à jour de l'activité
-- isSessionTimedOut(30) - Vérification d'état
-- getSessionTimeRemaining(30) - Temps restant
-- requireActiveSession(30) - Middleware complet

-- Messages générés:
-- "Votre session a expiré en raison d'inactivité. Veuillez vous reconnecter."
-- "Session expire dans X minutes et Y secondes"
-- "Votre session a expiré."

-- Processus:
-- 1. Chaque page vérifie l'activité
-- 2. Si inactivité > 30 min: expiration
-- 3. Destruction sécurisée de la session
-- 4. Redirection vers page de login
-- 5. Message d'erreur affiché

-- Sécurité:
-- ✓ Sessions détruites proprement
-- ✓ Cookies supprimés avec paramètres sécurisés
-- ✓ Logs d'expiration enregistrés
-- ✓ Protection contre les sessions fantômes