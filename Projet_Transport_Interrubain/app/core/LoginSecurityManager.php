<?php
/**
 * Login Security Manager
 * Gère la limitation des tentatives de connexion
 */

class LoginSecurityManager {
    private $pdo;
    private $maxAttempts = 3;
    private $lockoutDuration = 30; // secondes
    
    public function __construct($pdo = null) {
        if ($pdo === null) {
            require_once dirname(__DIR__) . '/config/Database.php';
            $this->pdo = getPDO();
        } else {
            $this->pdo = $pdo;
        }
    }
    
    /**
     * Vérifie si un utilisateur est bloqué
     */
    public function isUserLocked($username) {
        $ip = $this->getClientIP();
        
        $stmt = $this->pdo->prepare("
            SELECT attempts, locked_until 
            FROM login_attempts 
            WHERE username = ? AND ip_address = ? AND locked_until > NOW()
            ORDER BY last_attempt DESC 
            LIMIT 1
        ");
        $stmt->execute([$username, $ip]);
        $attempt = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($attempt) {
            // Vérifier si le blocage est encore actif
            $lockedUntil = new DateTime($attempt['locked_until']);
            $now = new DateTime();
            
            if ($now < $lockedUntil) {
                $remainingSeconds = $lockedUntil->getTimestamp() - $now->getTimestamp();
                return [
                    'locked' => true,
                    'remaining_seconds' => $remainingSeconds,
                    'message' => "Trop de tentatives échouées. Veuillez attendre " . ceil($remainingSeconds) . " secondes avant de réessayer."
                ];
            } else {
                // Le blocage a expiré, le nettoyer
                $this->clearExpiredLocks($username, $ip);
                return ['locked' => false];
            }
        }
        
        return ['locked' => false];
    }
    
    /**
     * Enregistre une tentative échouée
     */
    public function recordFailedAttempt($username) {
        $ip = $this->getClientIP();
        
        // Vérifier s'il existe déjà une entrée
        $stmt = $this->pdo->prepare("
            SELECT id, attempts, locked_until 
            FROM login_attempts 
            WHERE username = ? AND ip_address = ?
            ORDER BY last_attempt DESC 
            LIMIT 1
        ");
        $stmt->execute([$username, $ip]);
        $existing = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($existing) {
            $newAttempts = $existing['attempts'] + 1;
            
            if ($newAttempts >= $this->maxAttempts) {
                // Bloquer l'utilisateur
                $lockedUntil = new DateTime();
                $lockedUntil->modify("+{$this->lockoutDuration} seconds");
                
                $stmt = $this->pdo->prepare("
                    UPDATE login_attempts 
                    SET attempts = ?, last_attempt = NOW(), locked_until = ?
                    WHERE id = ?
                ");
                $stmt->execute([$newAttempts, $lockedUntil->format('Y-m-d H:i:s'), $existing['id']]);
                
                return [
                    'locked' => true,
                    'attempts' => $newAttempts,
                    'message' => "Trop de tentatives échouées. Compte bloqué pendant {$this->lockoutDuration} secondes."
                ];
            } else {
                // Incrémenter les tentatives
                $stmt = $this->pdo->prepare("
                    UPDATE login_attempts 
                    SET attempts = ?, last_attempt = NOW()
                    WHERE id = ?
                ");
                $stmt->execute([$newAttempts, $existing['id']]);
                
                $remaining = $this->maxAttempts - $newAttempts;
                return [
                    'locked' => false,
                    'attempts' => $newAttempts,
                    'remaining_attempts' => $remaining,
                    'message' => "Tentative échouée. Il vous reste {$remaining} tentatives avant le blocage."
                ];
            }
        } else {
            // Créer une nouvelle entrée
            $stmt = $this->pdo->prepare("
                INSERT INTO login_attempts (username, ip_address, attempts, last_attempt)
                VALUES (?, ?, 1, NOW())
            ");
            $stmt->execute([$username, $ip]);
            
            $remaining = $this->maxAttempts - 1;
            return [
                'locked' => false,
                'attempts' => 1,
                'remaining_attempts' => $remaining,
                'message' => "Première tentative échouée. Il vous reste {$remaining} tentatives."
            ];
        }
    }
    
    /**
     * Réinitialise les tentatives après une connexion réussie
     */
    public function clearAttempts($username) {
        $ip = $this->getClientIP();
        
        $stmt = $this->pdo->prepare("
            DELETE FROM login_attempts 
            WHERE username = ? AND ip_address = ?
        ");
        $stmt->execute([$username, $ip]);
    }
    
    /**
     * Nettoie les blocages expirés
     */
    private function clearExpiredLocks($username, $ip) {
        $stmt = $this->pdo->prepare("
            UPDATE login_attempts 
            SET locked_until = NULL 
            WHERE username = ? AND ip_address = ? AND locked_until <= NOW()
        ");
        $stmt->execute([$username, $ip]);
    }
    
    /**
     * Obtient l'adresse IP du client
     */
    private function getClientIP() {
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            return $_SERVER['HTTP_CLIENT_IP'];
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            return $_SERVER['HTTP_X_FORWARDED_FOR'];
        } else {
            return $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        }
    }
    
    /**
     * Obtient les statistiques des tentatives
     */
    public function getAttemptStats($username = null) {
        $ip = $this->getClientIP();
        
        if ($username) {
            $stmt = $this->pdo->prepare("
                SELECT attempts, last_attempt, locked_until
                FROM login_attempts 
                WHERE username = ? AND ip_address = ?
                ORDER BY last_attempt DESC 
                LIMIT 1
            ");
            $stmt->execute([$username, $ip]);
        } else {
            $stmt = $this->pdo->prepare("
                SELECT username, attempts, last_attempt, locked_until
                FROM login_attempts 
                WHERE ip_address = ?
                ORDER BY last_attempt DESC 
                LIMIT 5
            ");
            $stmt->execute([$ip]);
        }
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>