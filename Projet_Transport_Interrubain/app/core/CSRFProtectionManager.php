<?php
/**
 * CSRF Protection Manager
 * Gère la protection CSRF pour tous les formulaires
 * Même en interne de l'application
 */

class CSRFProtectionManager {
    private $tokenName = 'csrf_token';
    private $tokenExpiry = 3600; // 1 heure
    
    public function __construct() {
        // Démarrer la session si elle n'est pas déjà démarrée
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }
    
    /**
     * Génère un token CSRF unique
     */
    public function generateToken() {
        if (!isset($_SESSION['csrf_tokens'])) {
            $_SESSION['csrf_tokens'] = [];
        }
        
        // Créer un token unique
        $token = bin2hex(random_bytes(32));
        $tokenId = uniqid('csrf_', true);
        
        // Stocker le token avec timestamp
        $_SESSION['csrf_tokens'][$tokenId] = [
            'token' => $token,
            'created_at' => time(),
            'used' => false
        ];
        
        // Nettoyer les tokens expirés
        $this->cleanupExpiredTokens();
        
        return $tokenId . ':' . $token;
    }
    
    /**
     * Valide un token CSRF
     */
    public function validateToken($token) {
        if (empty($token) || !isset($_SESSION['csrf_tokens'])) {
            return false;
        }
        
        // Séparer l'ID du token et le token lui-même
        $parts = explode(':', $token, 2);
        if (count($parts) !== 2) {
            return false;
        }
        
        $tokenId = $parts[0];
        $tokenValue = $parts[1];
        
        // Vérifier si le token existe
        if (!isset($_SESSION['csrf_tokens'][$tokenId])) {
            return false;
        }
        
        $storedToken = $_SESSION['csrf_tokens'][$tokenId];
        
        // Vérifier si le token n'a pas expiré
        if (time() - $storedToken['created_at'] > $this->tokenExpiry) {
            unset($_SESSION['csrf_tokens'][$tokenId]);
            return false;
        }
        
        // Vérifier si le token correspond
        if (!hash_equals($storedToken['token'], $tokenValue)) {
            return false;
        }
        
        // Marquer comme utilisé (one-time use)
        $_SESSION['csrf_tokens'][$tokenId]['used'] = true;
        
        return true;
    }
    
    /**
     * Nettoie les tokens expirés
     */
    private function cleanupExpiredTokens() {
        if (!isset($_SESSION['csrf_tokens'])) {
            return;
        }
        
        $currentTime = time();
        foreach ($_SESSION['csrf_tokens'] as $tokenId => $tokenData) {
            if ($currentTime - $tokenData['created_at'] > $this->tokenExpiry) {
                unset($_SESSION['csrf_tokens'][$tokenId]);
            }
        }
    }
    
    /**
     * Génère un champ input hidden pour le formulaire
     */
    public function generateHiddenInput() {
        $token = $this->generateToken();
        return '<input type="hidden" name="' . $this->tokenName . '" value="' . htmlspecialchars($token) . '">';
    }
    
    /**
     * Middleware de protection pour les formulaires POST
     */
    public function protectForm() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $token = $_POST[$this->tokenName] ?? '';
            
            if (!$this->validateToken($token)) {
                // Log l'attaque potentielle
                $this->logCSRFAttempt();
                
                // Répondre avec une erreur appropriée
                http_response_code(403);
                die('Erreur de sécurité : Requête non autorisée. Veuillez réessayer.');
            }
        }
    }
    
    /**
     * Vérifie et protège un formulaire spécifique
     */
    public function validateFormSubmission($formData = null) {
        if ($formData === null) {
            $formData = $_POST;
        }
        
        $token = $formData[$this->tokenName] ?? '';
        
        if (!$this->validateToken($token)) {
            $this->logCSRFAttempt();
            return [
                'success' => false,
                'message' => 'Erreur de sécurité : Token CSRF invalide ou expiré.'
            ];
        }
        
        return [
            'success' => true,
            'message' => 'Token CSRF valide.'
        ];
    }
    
    /**
     * Enregistre une tentative CSRF suspecte
     */
    private function logCSRFAttempt() {
        $logData = [
            'timestamp' => date('Y-m-d H:i:s'),
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
            'request_uri' => $_SERVER['REQUEST_URI'] ?? 'unknown',
            'referer' => $_SERVER['HTTP_REFERER'] ?? 'unknown'
        ];
        
        $logMessage = json_encode($logData);
        error_log("CSRF Attack Attempt: " . $logMessage);
    }
    
    /**
     * Génère des tokens pour AJAX requests
     */
    public function generateAjaxToken() {
        return $this->generateToken();
    }
    
    /**
     * Valide un token AJAX
     */
    public function validateAjaxToken($token) {
        return $this->validateToken($token);
    }
    
    /**
     * Middleware statique pour utilisation facile
     */
    public static function protectCurrentForm() {
        $manager = new self();
        $manager->protectForm();
    }
    
    /**
     * Valide un formulaire et retourne le résultat
     */
    public static function validateCurrentForm($formData = null) {
        $manager = new self();
        return $manager->validateFormSubmission($formData);
    }
    
    /**
     * Génère un input hidden pour le formulaire courant
     */
    public static function hiddenInput() {
        $manager = new self();
        return $manager->generateHiddenInput();
    }
}
?>