<?php
/**
 * CSRF Token Manager
 * Gère la génération et la vérification des tokens CSRF
 * Protection contre les attaques par formulaire
 */

class CSRFTokenManager {
    private static $tokenName = 'csrf_token';
    private static $tokenLength = 32; // Longueur du token en octets
    
    /**
     * Génère un nouveau token CSRF
     */
    public static function generateToken() {
        if (!isset($_SESSION[self::$tokenName])) {
            $_SESSION[self::$tokenName] = bin2hex(random_bytes(self::$tokenLength));
        }
        return $_SESSION[self::$tokenName];
    }
    
    /**
     * Vérifie si un token est valide
     */
    public static function validateToken($token) {
        if (!isset($_SESSION[self::$tokenName]) || empty($token)) {
            return false;
        }
        
        // Utiliser hash_equals pour une comparaison sécurisée
        return hash_equals($_SESSION[self::$tokenName], $token);
    }
    
    /**
     * Regénère le token (pour plus de sécurité)
     */
    public static function regenerateToken() {
        unset($_SESSION[self::$tokenName]);
        return self::generateToken();
    }
    
    /**
     * Obtient le nom du champ du token
     */
    public static function getTokenName() {
        return self::$tokenName;
    }
    
    /**
     * Génère le HTML pour le champ caché du token
     */
    public static function getTokenField() {
        $token = self::generateToken();
        return '<input type="hidden" name="' . self::$tokenName . '" value="' . $token . '">';
    }
    
    /**
     * Middleware de protection CSRF
     * À utiliser dans les formulaires POST
     */
    public static function protectForm() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $token = $_POST[self::$tokenName] ?? '';
            
            if (!self::validateToken($token)) {
                // Log l'attaque potentielle
                error_log("CSRF attack detected from IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
                
                // Répondre avec une erreur appropriée
                http_response_code(403);
                die('Requête invalide - Protection CSRF activée');
            }
            
            // Regénérer le token après utilisation pour plus de sécurité
            self::regenerateToken();
        }
    }
    
    /**
     * Vérification spécifique pour le login
     */
    public static function validateLoginForm() {
        // Ne vérifier que pour les requêtes POST de login
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
            $token = $_POST[self::$tokenName] ?? '';
            
            if (!self::validateToken($token)) {
                error_log("CSRF attack detected on login form from IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
                return false;
            }
            
            // Pour le login, on ne régénère pas le token immédiatement
            // car l'utilisateur pourrait avoir besoin de réessayer
            return true;
        }
        
        return true; // Pas de vérification nécessaire pour les autres requêtes
    }
    
    /**
     * Nettoie les tokens expirés (optionnel)
     */
    public static function cleanupTokens() {
        // Dans cette implémentation, les tokens sont stockés en session
        // Ils expirent automatiquement avec la session
        // Cette méthode peut être étendue pour un stockage personnalisé
        return true;
    }
    
    /**
     * Obtient des statistiques sur l'utilisation des tokens
     */
    public static function getStats() {
        return [
            'has_token' => isset($_SESSION[self::$tokenName]),
            'token_length' => isset($_SESSION[self::$tokenName]) ? strlen($_SESSION[self::$tokenName]) : 0
        ];
    }
}
?>