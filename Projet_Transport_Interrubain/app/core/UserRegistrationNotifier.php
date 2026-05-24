<?php
/**
 * User Registration Email Notification System
 * Sends automatic password reset email when new users are created
 */

class UserRegistrationNotifier {
    
    /**
     * Send password reset email to newly registered user
     * 
     * @param array $userData User data including email, name, etc.
     * @param string $provisionalPassword The temporary password generated
     * @return bool True if email was queued successfully
     */
    public static function sendWelcomeAndResetEmail($userData, $provisionalPassword) {
        $email = $userData['email'];
        $userName = $userData['nom'];
        $userId = $userData['id_utilisateur'] ?? 0;
        
        // Generate secure reset token
        $token = bin2hex(random_bytes(50));
        $expires = date('Y-m-d H:i:s', strtotime('+24 hours')); // 24 hour expiration
        
        try {
            // Store token in database
            require_once __DIR__ . '/../config/Database.php';
            $conn = getPDO();
            
            // Insert or update password reset token
            $stmt = $conn->prepare("
                INSERT INTO password_resets (user_id, email, token, expires_at, created_at) 
                VALUES (?, ?, ?, ?, NOW())
                ON DUPLICATE KEY UPDATE 
                token = VALUES(token), 
                expires_at = VALUES(expires_at), 
                created_at = NOW()
            ");
            $stmt->execute([$userId, $email, $token, $expires]);
            
            // Generate reset link
            $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https' : 'http';
            $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
            $resetLink = "{$protocol}://{$host}/Projet_Transport_Interrubain/reset_password.php?token={$token}";
            
            // Email subject
            $subject = "Bienvenue sur TransInter - Configuration de votre mot de passe";
            
            // Email body (HTML)
            $body = self::generateWelcomeEmailTemplate($userName, $provisionalPassword, $resetLink);
            
            // Send email using Production Email Sender with SMTP support
            require_once __DIR__ . '/ProductionEmailSenderWithSMTP.php';
            $emailSent = ProductionEmailSenderWithSMTP::sendWelcomeEmail($email, $userName, $provisionalPassword, $resetLink);
            
            if ($emailSent) {
                error_log("Welcome email sent successfully to: {$email}");
                return true;
            } else {
                error_log("Failed to send welcome email to: {$email}");
                // Log additional debug information
                error_log("Debug - Email: {$email}, User: {$userName}, Link: {$resetLink}");
                // Return false to indicate email failure - admin should know the email wasn't sent
                return false;
            }
            
        } catch (Exception $e) {
            error_log("Error sending welcome email: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Generate HTML email template for welcome and password reset
     * 
     * @param string $userName Recipient's name
     * @param string $provisionalPassword Temporary password
     * @param string $resetLink Password reset link
     * @return string HTML email content
     */
    private static function generateWelcomeEmailTemplate($userName, $provisionalPassword, $resetLink) {
        $template = '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="utf-8">
            <title>Bienvenue sur TransInter</title>
        </head>
        <body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;">
            <div style="background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%); padding: 30px; text-align: center; border-radius: 10px 10px 0 0;">
                <h1 style="color: white; margin: 0; font-size: 28px;">Bienvenue sur TransInter</h1>
                <p style="color: #e0f2fe; margin: 10px 0 0 0; font-size: 18px;">Votre plateforme de transport interurbain moderne</p>
            </div>
            
            <div style="background: white; padding: 30px; border: 1px solid #e5e7eb; border-top: none; border-radius: 0 0 10px 10px;">
                <h2 style="color: #1f2937; margin-top: 0;">Bonjour ' . htmlspecialchars($userName) . ',</h2>
                
                <p>Votre compte a été créé avec succès sur la plateforme TransInter.</p>
                
                <div style="background: #f9fafb; padding: 20px; border-radius: 8px; margin: 20px 0;">
                    <h3 style="color: #1f2937; margin-top: 0;">Informations de connexion temporaires :</h3>
                    <p><strong>Mot de passe provisoire :</strong> <span style="font-family: monospace; background: #e5e7eb; padding: 2px 6px; border-radius: 4px;">' . htmlspecialchars($provisionalPassword) . '</span></p>
                    <p><small style="color: #6b7280;">Ce mot de passe est temporaire et doit être changé dès votre première connexion.</small></p>
                </div>
                
                <div style="text-align: center; margin: 30px 0;">
                    <a href="' . htmlspecialchars($resetLink) . '" 
                       style="background: #2563eb; color: white; padding: 15px 30px; text-decoration: none; border-radius: 6px; font-weight: bold; display: inline-block;">
                        🔐 Configurer votre mot de passe sécurisé
                    </a>
                </div>
                
                <p>ou copiez ce lien dans votre navigateur :</p>
                <p style="word-break: break-all; background: #f3f4f6; padding: 10px; border-radius: 4px; font-size: 14px;">
                    ' . htmlspecialchars($resetLink) . '
                </p>
                
                <div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #e5e7eb;">
                    <h3 style="color: #1f2937;">Instructions importantes :</h3>
                    <ul>
                        <li>🔒 Ce lien expire dans 24 heures</li>
                        <li>🛡️ Votre mot de passe doit contenir au moins 8 caractères</li>
                        <li>📱 Vous pouvez accéder à votre compte depuis n\'importe quel appareil</li>
                        <li>❓ Besoin d\'aide ? Contactez notre support</li>
                    </ul>
                </div>
                
                <div style="margin-top: 30px; padding: 20px; background: #eff6ff; border-radius: 8px;">
                    <h3 style="color: #1f2937; margin-top: 0;">Pourquoi changer votre mot de passe ?</h3>
                    <p>La sécurité de votre compte est notre priorité. En créant un mot de passe personnalisé, vous :</p>
                    <ul>
                        <li>Renforcez la protection de vos données personnelles</li>
                        <li>Facilitez votre connexion future</li>
                        <li>Activez pleinement votre compte</li>
                    </ul>
                </div>
            </div>
            
            <div style="text-align: center; padding: 20px; color: #6b7280; font-size: 14px;">
                <p>© 2026 TransInter - Plateforme de Transport Interurbain</p>
                <p>Port-au-Prince, Haïti</p>
                <p><a href="mailto:info@transinter.ht" style="color: #2563eb;">info@transinter.ht</a> | +509 23 45 67 89</p>
            </div>
        </body>
        </html>';
        
        return $template;
    }
    
    /**
     * Handle user creation notification from admin panel
     * 
     * @param int $userId Newly created user ID
     * @param string $email User's email address
     * @param string $userName User's name
     * @param string $provisionalPassword Generated temporary password
     * @return bool Success status
     */
    public static function handleUserCreationNotification($userId, $email, $userName, $provisionalPassword) {
        $userData = [
            'id_utilisateur' => $userId,
            'email' => $email,
            'nom' => $userName
        ];
        
        return self::sendWelcomeAndResetEmail($userData, $provisionalPassword);
    }
}
?>