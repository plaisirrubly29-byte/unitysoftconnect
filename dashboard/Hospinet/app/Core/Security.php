<?php
namespace App\Core;

class Security
{
    /**
     * Générer un token CSRF
     */
    public static function generateCsrfToken(): string
    {
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    /**
     * Valider un token CSRF
     */
    public static function validateCsrfToken(string $token): bool
    {
        if (!isset($_SESSION['csrf_token'])) {
            error_log("CSRF validation failed: No session token found");
            return false;
        }
        
        $sessionToken = $_SESSION['csrf_token'];
        error_log("Comparing tokens - Session: " . substr($sessionToken, 0, 20) . "... POST: " . substr($token, 0, 20) . "...");
        
        $result = hash_equals($sessionToken, $token);
        if (!$result) {
            error_log("CSRF validation failed: Tokens do not match");
        }
        
        return $result;
    }

    /**
     * Implémenter un rate limiting basique
     */
    public static function checkRateLimit(string $key, int $maxAttempts = 5, int $windowSeconds = 300): bool
    {
        $now = time();
        $key = "ratelimit_" . $key;

        if (!isset($_SESSION[$key])) {
            $_SESSION[$key] = [];
        }

        // Nettoyer les anciennes tentatives
        $_SESSION[$key] = array_filter($_SESSION[$key], function($timestamp) use ($now, $windowSeconds) {
            return ($now - $timestamp) < $windowSeconds;
        });

        // Vérifier si le limite est atteinte
        if (count($_SESSION[$key]) >= $maxAttempts) {
            return false;
        }

        // Ajouter la nouvelle tentative
        $_SESSION[$key][] = $now;
        return true;
    }

    /**
     * Obtenir le nombre de tentatives restantes
     */
    public static function getRateLimitRemaining(string $key, int $maxAttempts = 5): int
    {
        $key = "ratelimit_" . $key;
        $attempts = isset($_SESSION[$key]) ? count($_SESSION[$key]) : 0;
        return max(0, $maxAttempts - $attempts);
    }

    /**
     * Réinitialiser le rate limit
     */
    public static function resetRateLimit(string $key): void
    {
        $key = "ratelimit_" . $key;
        unset($_SESSION[$key]);
    }

    /**
     * Hash un mot de passe de façon sécurisée
     */
    public static function hashPassword(string $password): string
    {
        return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    }

    /**
     * Vérifier un mot de passe
     */
    public static function verifyPassword(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }

    /**
     * Générer un token de "se souvenir de moi"
     */
    public static function generateRememberToken(int $userId): string
    {
        $token = bin2hex(random_bytes(32));
        $hash = hash_hmac('sha256', $token, $_ENV['APP_KEY'] ?? 'default-secret-key');
        
        // Stocker en session avec expiration (30 jours)
        $_SESSION['remember_tokens'][$userId] = [
            'hash' => $hash,
            'expires' => time() + (30 * 24 * 60 * 60)
        ];

        return $token;
    }

    /**
     * Valider un token de "se souvenir de moi"
     */
    public static function validateRememberToken(int $userId, string $token): bool
    {
        if (!isset($_SESSION['remember_tokens'][$userId])) {
            return false;
        }

        $data = $_SESSION['remember_tokens'][$userId];

        // Vérifier l'expiration
        if ($data['expires'] < time()) {
            unset($_SESSION['remember_tokens'][$userId]);
            return false;
        }

        // Vérifier le hash
        $hash = hash_hmac('sha256', $token, $_ENV['APP_KEY'] ?? 'default-secret-key');
        return hash_equals($data['hash'], $hash);
    }

    /**
     * Récupérer l'adresse IP de l'utilisateur
     */
    public static function getClientIp(): string
    {
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            $ip = $_SERVER['HTTP_CLIENT_IP'];
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ip = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0];
        } else {
            $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        }
        return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : 'unknown';
    }

    /**
     * Nettoyer les entrées utilisateur
     */
    public static function sanitizeInput(string $input): string
    {
        return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
    }

    /**
     * Valider une adresse email
     */
    public static function validateEmail(string $email): bool
    {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    public static function normalizeRole(string $role): string
    {
        $r = strtolower(trim($role));
        $r = str_replace(['é','è','ê'], 'e', $r);
        if (in_array($r, ['medecin','doctor','docteur','employe','employe','staff','agent'])) {
            return 'employee';
        }
        if (in_array($r, ['patient'])) {
            return 'patient';
        }
        return $r;
    }
    
    public static function isAdmin(string $role): bool
    {
        $r = strtolower(trim($role));
        $r = str_replace(['é','è','ê'], 'e', $r);
        return in_array($r, ['admin','administrateur','superadmin']);
    }

    /**
     * Logger une tentative de connexion (audit)
     */
    public static function logAuthAttempt(string $username, bool $success, string $reason = ''): void
    {
        $logFile = __DIR__ . '/../../storage/auth_log.txt';
        $timestamp = date('Y-m-d H:i:s');
        $ip = self::getClientIp();
        $status = $success ? 'SUCCESS' : 'FAILED';
        
        $logMessage = "[$timestamp] IP: $ip | User: $username | Status: $status | Reason: $reason\n";
        
        @error_log($logMessage, 3, $logFile);
    }
    
    /**
     * Valider l'âge d'un utilisateur (doit être entre 20 et 70 ans pour les non-patients)
     */
    public static function validateAge(string $dateOfBirth, string $role = 'Patient'): bool
    {
        // Pour les patients, aucune restriction d'âge
        if ($role === 'Patient') {
            return true;
        }
        
        // Pour les autres rôles (personnel du système), l'âge doit être entre 20 et 70 ans
        $birthDate = new \DateTime($dateOfBirth);
        $today = new \DateTime();
        $age = $birthDate->diff($today)->y;
        
        return $age >= 20 && $age <= 70;
    }
    
    /**
     * Valider un numéro de téléphone
     */
    public static function validatePhoneNumber(string $phone): bool
    {
        // Supprimer tous les caractères non numériques
        $cleanPhone = preg_replace('/[^0-9]/', '', $phone);
        
        // Vérifier la longueur
        $length = strlen($cleanPhone);
        if ($length < 8 || $length > 11) {
            return false;
        }
        
        // Si 11 chiffres, vérifier le format spécifique
        if ($length === 11) {
            // Doit commencer par 509
            if (substr($cleanPhone, 0, 3) !== '509') {
                return false;
            }
            
            // Vérifier le quatrième chiffre (doit être 3, 4 ou 5)
            $fourthDigit = substr($cleanPhone, 3, 1);
            $validPrefixes = ['3', '4', '5'];
            
            // Vérifier les préfixes spécifiques (31-39, 40-49, 55, 56)
            $secondTwoDigits = substr($cleanPhone, 3, 2);
            $validSecondPairs = ['31', '32', '33', '34', '35', '36', '37', '38', '39', '40', '41', '42', '43', '44', '45', '46', '47', '48', '49', '55', '56'];
            
            if (!in_array($secondTwoDigits, $validSecondPairs)) {
                return false;
            }
        }
        
        return true;
    }
}
