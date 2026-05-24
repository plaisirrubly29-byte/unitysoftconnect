<?php
/**
 * User Creation Form Validation Helpers
 * Fonctions pour valider la création d'utilisateurs dans les formulaires
 */

require_once __DIR__ . '/UserCreationValidator.php';

/**
 * Valide si un utilisateur peut être créé pour une compagnie
 * @param int $companyId ID de la compagnie
 * @param PDO|null $pdo Connexion PDO optionnelle
 * @return array ['valid' => bool, 'message' => string]
 */
function validateUserCreationConditions($companyId, $pdo = null) {
    return UserCreationValidator::checkCreationAllowed($companyId, $pdo);
}

/**
 * Lance une exception si la création n'est pas autorisée
 * @param int $companyId ID de la compagnie
 * @param PDO|null $pdo Connexion PDO optionnelle
 * @throws Exception Si la création n'est pas autorisée
 */
function requireValidCompanyForUserCreation($companyId, $pdo = null) {
    UserCreationValidator::requireValidCompany($companyId, $pdo);
}

/**
 * Obtient la liste des compagnies actives pour le dropdown
 * @param PDO|null $pdo Connexion PDO optionnelle
 * @return array Liste des compagnies actives
 */
function getActiveCompaniesForDropdown($pdo = null) {
    return UserCreationValidator::getAvailableCompanies($pdo);
}

/**
 * Middleware pour les contrôleurs de création d'utilisateurs
 * @param array $postData Données POST du formulaire
 * @param PDO|null $pdo Connexion PDO optionnelle
 * @return array ['success' => bool, 'message' => string]
 */
function processUserCreationRequest($postData, $pdo = null) {
    try {
        // Extraire l'ID de la compagnie
        $companyId = $postData['id_compagnie'] ?? null;
        
        if (!$companyId) {
            return [
                'success' => false,
                'message' => 'Veuillez sélectionner une compagnie.'
            ];
        }
        
        // Valider les conditions de création
        $validation = validateUserCreationConditions($companyId, $pdo);
        
        if (!$validation['valid']) {
            return [
                'success' => false,
                'message' => $validation['message']
            ];
        }
        
        // Si la validation passe, continuer avec la création
        return [
            'success' => true,
            'message' => 'Conditions de création validées.'
        ];
        
    } catch (Exception $e) {
        return [
            'success' => false,
            'message' => 'Erreur de validation : ' . $e->getMessage()
        ];
    }
}

/**
 * Génère le HTML pour le dropdown des compagnies actives
 * @param PDO|null $pdo Connexion PDO optionnelle
 * @param string $selectedId ID sélectionné (optionnel)
 * @return string HTML du dropdown
 */
function generateActiveCompaniesDropdown($pdo = null, $selectedId = null) {
    $companies = getActiveCompaniesForDropdown($pdo);
    
    if (empty($companies)) {
        return '<option value="">Aucune compagnie active disponible</option>';
    }
    
    $html = '';
    foreach ($companies as $company) {
        $selected = ($selectedId == $company['id_compagnie']) ? 'selected' : '';
        $html .= "<option value=\"{$company['id_compagnie']}\" {$selected}>{$company['nom']}</option>";
    }
    
    return $html;
}
?>