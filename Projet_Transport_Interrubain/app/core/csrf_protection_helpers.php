<?php
/**
 * CSRF Protection Helpers
 * Fonctions simples pour protéger les formulaires contre les attaques CSRF
 */

require_once __DIR__ . '/CSRFProtectionManager.php';

/**
 * Protège automatiquement les formulaires POST
 */
function protectFormFromCSRF() {
    CSRFProtectionManager::protectCurrentForm();
}

/**
 * Valide un formulaire soumis
 */
function validateCSRFSubmission($formData = null) {
    return CSRFProtectionManager::validateCurrentForm($formData);
}

/**
 * Génère un champ input hidden CSRF
 */
function csrf_hidden_input() {
    return CSRFProtectionManager::hiddenInput();
}

/**
 * Génère un token CSRF pour utilisation manuelle
 */
function generate_csrf_token() {
    $manager = new CSRFProtectionManager();
    return $manager->generateToken();
}

/**
 * Valide un token CSRF manuellement
 */
function validate_csrf_token($token) {
    $manager = new CSRFProtectionManager();
    return $manager->validateToken($token);
}

/**
 * Génère un token pour requêtes AJAX
 */
function csrf_ajax_token() {
    $manager = new CSRFProtectionManager();
    return $manager->generateAjaxToken();
}

/**
 * Valide un token AJAX
 */
function validate_ajax_csrf($token) {
    $manager = new CSRFProtectionManager();
    return $manager->validateAjaxToken($token);
}

/**
 * Middleware pour les contrôleurs - protection CSRF
 */
function requireCSRFProtection() {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $validation = validateCSRFSubmission();
        if (!$validation['success']) {
            http_response_code(403);
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false,
                'message' => $validation['message']
            ]);
            exit();
        }
    }
}

/**
 * Génère les balises meta pour CSRF (pour JavaScript)
 */
function csrf_meta_tags() {
    $token = csrf_ajax_token();
    return '<meta name="csrf-token" content="' . htmlspecialchars($token) . '">' . "\n";
}

/**
 * Wrapper pour les formulaires avec protection intégrée
 */
function secure_form_start($action = '', $method = 'post', $attributes = '') {
    $csrfInput = csrf_hidden_input();
    $attrString = $attributes ? ' ' . trim($attributes) : '';
    
    return "<form action=\"$action\" method=\"$method\"$attrString>\n$csrfInput\n";
}

/**
 * Wrapper pour fermer le formulaire
 */
function secure_form_end() {
    return "</form>\n";
}

/**
 * Vérifie si la requête provient d'une source interne (même domaine)
 */
function isInternalRequest() {
    $referer = $_SERVER['HTTP_REFERER'] ?? '';
    $host = $_SERVER['HTTP_HOST'] ?? '';
    
    if (empty($referer) || empty($host)) {
        return false;
    }
    
    // Parse les URLs
    $refererHost = parse_url($referer, PHP_URL_HOST);
    
    // Vérifier si c'est le même domaine
    return $refererHost === $host || 
           str_ends_with($refererHost, '.' . $host) ||
           str_starts_with($host, $refererHost . '.');
}

/**
 * Protection renforcée pour les actions sensibles
 */
function requireStrictCSRFProtection($sensitiveAction = false) {
    // Toujours valider le token CSRF
    $validation = validateCSRFSubmission();
    
    if (!$validation['success']) {
        http_response_code(403);
        die($validation['message']);
    }
    
    // Pour les actions sensibles, vérifier aussi l'origine
    if ($sensitiveAction) {
        if (!isInternalRequest()) {
            http_response_code(403);
            die('Accès refusé : requête externe non autorisée.');
        }
    }
}

/**
 * Génère un message d'erreur CSRF formaté
 */
function csrf_error_message($customMessage = null) {
    $message = $customMessage ?: 'Erreur de sécurité : Requête non autorisée. Veuillez réessayer.';
    return "<div class='alert alert-danger'>
        <i class='fas fa-exclamation-triangle'></i>
        $message
    </div>";
}
?>