<?php
/**
 * Enhanced Email Sending System for Production Use
 * This replaces the logging-only EmailNotification with actual email sending capability
 */

class ProductionEmailSender {
    
    /**
     * Send actual email using PHP's mail() function or SMTP
     * Falls back to logging if email sending fails
     * 
     * @param string $to Recipient email address
     * @param string $subject Email subject
     * @param string $body HTML email body
     * @param array $headers Optional additional headers
     * @return bool True if email was sent successfully
     */
    public static function sendEmail($to, $subject, $body, $headers = []) {
        // Default headers
        $defaultHeaders = [
            'MIME-Version: 1.0',
            'Content-type: text/html; charset=UTF-8',
            'From: TransInter <noreply@' . ($_SERVER['HTTP_HOST'] ?? 'transinter.ht') . '>',
            'Reply-To: info@transinter.ht',
            'X-Mailer: PHP/' . phpversion()
        ];
        
        // Merge with custom headers
        $allHeaders = array_merge($defaultHeaders, $headers);
        $headerString = implode("\r\n", $allHeaders);
        
        try {
            // Attempt to send email
            $mailSent = @mail($to, $subject, $body, $headerString);
            
            if ($mailSent) {
                error_log("Email sent successfully to: {$to}");
                return true;
            } else {
                error_log("Failed to send email to: {$to} - Server may not have SMTP configured");
                
                // Create a log entry in the logs folder
                self::logEmail($to, $subject, $body);
                return false;
            }
            
        } catch (Exception $e) {
            error_log("Email sending exception: " . $e->getMessage());
            // Fall back to logging
            self::logEmail($to, $subject, $body);
            return false;
        }
    }
    
    /**
     * Log email content for debugging purposes
     * 
     * @param string $to Recipient email
     * @param string $subject Email subject
     * @param string $body Email body
     */
    private static function logEmail($to, $subject, $body) {
        $logMessage = "=== EMAIL LOG ===\n";
        $logMessage .= "Date: " . date('Y-m-d H:i:s') . "\n";
        $logMessage .= "To: " . $to . "\n";
        $logMessage .= "Subject: " . $subject . "\n";
        $logMessage .= "Body (first 500 chars): " . substr(strip_tags($body), 0, 500) . "...\n";
        $logMessage .= "==================\n\n";
        
        $logFile = __DIR__ . '/../../logs/emails_sent.log';
        file_put_contents($logFile, $logMessage, FILE_APPEND | LOCK_EX);
    }
    
    /**
     * Send password reset email with enhanced template
     * 
     * @param string $email Recipient email
     * @param string $userName Recipient name
     * @param string $resetLink Password reset URL
     * @return bool Success status
     */
    public static function sendPasswordResetEmail($email, $userName, $resetLink) {
        $subject = "Réinitialisation de votre mot de passe - TransInter";
        
        $body = '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="utf-8">
            <title>Réinitialisation de mot de passe</title>
        </head>
        <body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;">
            <div style="background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%); padding: 30px; text-align: center; border-radius: 10px 10px 0 0;">
                <h1 style="color: white; margin: 0; font-size: 28px;">🔐 Réinitialisation de mot de passe</h1>
                <p style="color: #e0f2fe; margin: 10px 0 0 0; font-size: 18px;">TransInter - Plateforme de Transport</p>
            </div>
            
            <div style="background: white; padding: 30px; border: 1px solid #e5e7eb; border-top: none; border-radius: 0 0 10px 10px;">
                <h2 style="color: #1f2937; margin-top: 0;">Bonjour ' . htmlspecialchars($userName) . ',</h2>
                
                <p>Vous recevez cet email car une demande de réinitialisation de mot de passe a été effectuée pour votre compte TransInter.</p>
                
                <div style="text-align: center; margin: 30px 0;">
                    <a href="' . htmlspecialchars($resetLink) . '" 
                       style="background: #2563eb; color: white; padding: 15px 30px; text-decoration: none; border-radius: 6px; font-weight: bold; display: inline-block;">
                        🔄 Réinitialiser mon mot de passe
                    </a>
                </div>
                
                <p style="text-align: center;"><strong>Ou copiez ce lien dans votre navigateur :</strong></p>
                <p style="word-break: break-all; background: #f3f4f6; padding: 15px; border-radius: 4px; font-size: 14px; text-align: center;">
                    ' . htmlspecialchars($resetLink) . '
                </p>
                
                <div style="margin-top: 30px; padding: 20px; background: #fef3c7; border-radius: 8px; border-left: 4px solid #f59e0b;">
                    <h3 style="color: #92400e; margin-top: 0;">⚠️ Informations importantes :</h3>
                    <ul style="color: #92400e;">
                        <li>Ce lien expire dans 1 heure</li>
                        <li>Ne partagez jamais ce lien avec qui que ce soit</li>
                        <li>Si vous n\'avez pas demandé cette réinitialisation, ignorez simplement cet email</li>
                    </ul>
                </div>
                
                <div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #e5e7eb;">
                    <p>Besoin d\'aide ? Contactez notre support :</p>
                    <p>📧 <a href="mailto:info@transinter.ht" style="color: #2563eb;">info@transinter.ht</a></p>
                    <p>📞 +509 23 45 67 89</p>
                </div>
            </div>
            
            <div style="text-align: center; padding: 20px; color: #6b7280; font-size: 14px;">
                <p>© 2026 TransInter - Tous droits réservés</p>
                <p>Port-au-Prince, Haïti</p>
            </div>
        </body>
        </html>';
        
        return self::sendEmail($email, $subject, $body);
    }
    
    /**
     * Send welcome email with password reset link for new users
     * 
     * @param string $email Recipient email
     * @param string $userName Recipient name
     * @param string $provisionalPassword Temporary password
     * @param string $resetLink Password reset URL
     * @return bool Success status
     */
    public static function sendWelcomeEmail($email, $userName, $provisionalPassword, $resetLink) {
        $subject = "Bienvenue sur TransInter - Configuration de votre compte";
        
        $body = '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="utf-8">
            <title>Bienvenue sur TransInter</title>
        </head>
        <body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;">
            <div style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); padding: 30px; text-align: center; border-radius: 10px 10px 0 0;">
                <h1 style="color: white; margin: 0; font-size: 28px;">🎉 Bienvenue sur TransInter</h1>
                <p style="color: #d1fae5; margin: 10px 0 0 0; font-size: 18px;">Votre plateforme de transport interurbain</p>
            </div>
            
            <div style="background: white; padding: 30px; border: 1px solid #e5e7eb; border-top: none; border-radius: 0 0 10px 10px;">
                <h2 style="color: #1f2937; margin-top: 0;">Bonjour ' . htmlspecialchars($userName) . ',</h2>
                
                <p>Votre compte a été créé avec succès sur la plateforme TransInter.</p>
                
                <div style="background: #f0fdf4; padding: 20px; border-radius: 8px; margin: 20px 0; border-left: 4px solid #10b981;">
                    <h3 style="color: #1f2937; margin-top: 0;">🔑 Informations de connexion temporaires :</h3>
                    <p><strong>Mot de passe provisoire :</strong> <span style="font-family: monospace; background: #bbf7d0; padding: 2px 6px; border-radius: 4px;">' . htmlspecialchars($provisionalPassword) . '</span></p>
                    <p><small style="color: #6b7280;">Ce mot de passe est temporaire et doit être changé dès votre première connexion.</small></p>
                </div>
                
                <div style="text-align: center; margin: 30px 0;">
                    <a href="' . htmlspecialchars($resetLink) . '" 
                       style="background: #10b981; color: white; padding: 15px 30px; text-decoration: none; border-radius: 6px; font-weight: bold; display: inline-block;">
                        🔐 Configurer votre mot de passe sécurisé
                    </a>
                </div>
                
                <p style="text-align: center;"><strong>Ou copiez ce lien :</strong></p>
                <p style="word-break: break-all; background: #f3f4f6; padding: 15px; border-radius: 4px; font-size: 14px; text-align: center;">
                    ' . htmlspecialchars($resetLink) . '
                </p>
                
                <div style="margin-top: 30px; padding: 20px; background: #eff6ff; border-radius: 8px;">
                    <h3 style="color: #1f2937; margin-top: 0;">Pourquoi changer votre mot de passe ?</h3>
                    <ul>
                        <li>🔒 Sécurité accrue de votre compte</li>
                        <li>📱 Connexion facilitée à l\'avenir</li>
                        <li>✅ Activation complète de votre compte</li>
                    </ul>
                </div>
            </div>
            
            <div style="text-align: center; padding: 20px; color: #6b7280; font-size: 14px;">
                <p>© 2026 TransInter - Plateforme de Transport Interurbain</p>
                <p>Port-au-Prince, Haïti</p>
            </div>
        </body>
        </html>';
        
        return self::sendEmail($email, $subject, $body);
    }
}
?>