-- Système de filtrage des entités actives
-- Les utilisateurs et compagnies inactifs sont ignorés par le système

-- Ce script documente le système de filtrage des entités actives

-- Configuration:
-- Critère: statut = 1 ou '1' ET statut IS NOT NULL
-- Exclusion: Entités avec statut NULL ou différent de 1
-- Comptage: Séparé actifs/inactifs
-- Validation: Avant toute comptabilisation

-- Fonctionnalités:
-- ✅ Filtrage automatique des entités inactives
-- ✅ Comptage séparé actifs/inactifs
-- ✅ Vérification individuelle des entités
-- ✅ Intégration dans les rapports
-- ✅ Clauses WHERE prêtes à utiliser
-- ✅ Support pour utilisateurs et compagnies

-- Implémentation:
-- Fichier principal: app/core/ActiveEntityFilter.php
-- Helpers: app/core/active_entity_filtering_helpers.php
-- Intégration: Rapports et statistiques

-- Processus:
-- 1. Filtrer par statut = 1 ou '1'
-- 2. Exclure les valeurs NULL
-- 3. Compter séparément actifs/inactifs
-- 4. Valider avant comptabilisation
-- 5. Appliquer dans les requêtes

-- Exemples d'utilisation:
-- getActiveUsersForReporting() - Utilisateurs actifs
-- countActiveCompanies() - Comptage compagnies actives
-- isActiveUser($userId) - Vérification individuelle
-- getEntityStatistics() - Statistiques complètes
-- applyActiveEntityFilter() - Middleware rapports

-- Messages générés:
-- Données filtrées automatiquement
-- Statistiques précises actifs/inactifs
-- Validation avant traitement

-- Sécurité:
-- ✓ Filtrage systématique des inactifs
-- ✓ Validation avant comptabilisation
-- ✓ Cohérence des données
-- ✓ Intégrité des rapports

-- Cas d'utilisation:
-- Rapports statistiques
-- Tableaux de bord
-- Analyses de données
-- Comptage d'entités
-- Validation d'accès

-- Structure de filtrage:
-- Utilisateurs: WHERE (statut = '1' OR statut = 1) AND statut IS NOT NULL
-- Compagnies: WHERE (statut = '1' OR statut = 1) AND statut IS NOT NULL