<?php
/**
 * Active Entity Filtering Helpers
 * Fonctions pour ignorer les utilisateurs et compagnies inactifs dans les rapports
 */

require_once __DIR__ . '/ActiveEntityFilter.php';

/**
 * Filtre les utilisateurs actifs pour les rapports
 */
function getActiveUsersForReporting($additionalConditions = '', $params = [], $pdo = null) {
    $filter = new ActiveEntityFilter($pdo);
    return $filter->getActiveUsers($additionalConditions, $params);
}

/**
 * Compte uniquement les utilisateurs actifs
 */
function countActiveUsers($additionalConditions = '', $params = [], $pdo = null) {
    $filter = new ActiveEntityFilter($pdo);
    return $filter->countActiveUsers($additionalConditions, $params);
}

/**
 * Filtre les compagnies actives pour les rapports
 */
function getActiveCompaniesForReporting($additionalConditions = '', $params = [], $pdo = null) {
    $filter = new ActiveEntityFilter($pdo);
    return $filter->getActiveCompanies($additionalConditions, $params);
}

/**
 * Compte uniquement les compagnies actives
 */
function countActiveCompanies($additionalConditions = '', $params = [], $pdo = null) {
    $filter = new ActiveEntityFilter($pdo);
    return $filter->countActiveCompanies($additionalConditions, $params);
}

/**
 * Vérifie si un utilisateur est actif (peut être compté)
 */
function isActiveUser($userId, $pdo = null) {
    return ActiveEntityFilter::isActiveUser($userId, $pdo);
}

/**
 * Vérifie si une compagnie est active (peut être comptée)
 */
function isActiveCompany($companyId, $pdo = null) {
    return ActiveEntityFilter::isActiveCompany($companyId, $pdo);
}

/**
 * Filtre les réservations provenant d'utilisateurs actifs
 */
function getReservationsFromActiveUsers($additionalConditions = '', $params = [], $pdo = null) {
    $filter = new ActiveEntityFilter($pdo);
    return $filter->getReservationsFromActiveUsers($additionalConditions, $params);
}

/**
 * Filtre les trajets provenant de compagnies actives
 */
function getTripsFromActiveCompanies($additionalConditions = '', $params = [], $pdo = null) {
    $filter = new ActiveEntityFilter($pdo);
    return $filter->getTripsFromActiveCompanies($additionalConditions, $params);
}

/**
 * Middleware pour les rapports - applique automatiquement le filtre
 */
function applyActiveEntityFilter($reportQuery, $entityType = 'user', $pdo = null) {
    $filter = new ActiveEntityFilter($pdo);
    return $filter->excludeInactiveEntities($reportQuery, $entityType);
}

/**
 * Génère les clauses WHERE prêtes à utiliser
 */
function getActiveUserFilterClause() {
    return "(statut = '1' OR statut = 1) AND statut IS NOT NULL";
}

function getActiveCompanyFilterClause() {
    return "(statut = '1' OR statut = 1) AND statut IS NOT NULL";
}

/**
 * Wrapper pour les requêtes de reporting complexes
 */
function buildFilteredReportQuery($baseQuery, $filters = [], $pdo = null) {
    $filter = new ActiveEntityFilter($pdo);
    
    // Appliquer les filtres actifs par défaut
    $filteredQuery = $baseQuery;
    
    if (isset($filters['users']) && $filters['users']) {
        $filteredQuery = $filter->excludeInactiveEntities($filteredQuery, 'user');
    }
    
    if (isset($filters['companies']) && $filters['companies']) {
        $filteredQuery = $filter->excludeInactiveEntities($filteredQuery, 'company');
    }
    
    return $filteredQuery;
}

/**
 * Validation avant comptabilisation
 */
function validateEntityForCounting($entityType, $entityId, $pdo = null) {
    $filter = new ActiveEntityFilter($pdo);
    return $filter->canBeCounted($entityType, $entityId);
}

/**
 * Génère un résumé des entités actives
 */
function getActiveEntitiesSummary($pdo = null) {
    $filter = new ActiveEntityFilter($pdo);
    
    return [
        'active_users' => $filter->countActiveUsers(),
        'active_companies' => $filter->countActiveCompanies(),
        'total_users' => $filter->countAllUsers(),
        'total_companies' => $filter->countAllCompanies(),
        'inactive_users' => $filter->countAllUsers() - $filter->countActiveUsers(),
        'inactive_companies' => $filter->countAllCompanies() - $filter->countActiveCompanies()
    ];
}

/**
 * Fonction pratique pour obtenir le résumé
 */
function getEntityStatistics($pdo = null) {
    $filter = new ActiveEntityFilter($pdo);
    
    return [
        'users' => [
            'active' => $filter->countActiveUsers(),
            'total' => $filter->countAllUsers(),
            'inactive' => $filter->countAllUsers() - $filter->countActiveUsers()
        ],
        'companies' => [
            'active' => $filter->countActiveCompanies(),
            'total' => $filter->countAllCompanies(),
            'inactive' => $filter->countAllCompanies() - $filter->countActiveCompanies()
        ]
    ];
}
?>