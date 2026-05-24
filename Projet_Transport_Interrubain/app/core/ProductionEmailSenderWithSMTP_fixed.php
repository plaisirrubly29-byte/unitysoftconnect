<?php
/**
 * Enhanced Email Sending System with Multiple Delivery Methods
 * Provides fallback mechanisms for reliable email delivery
 */

class ProductionEmailSenderWithSMTP {
    
    /**
     * Send email using multiple delivery methods in order of preference
     */
    public static function sendEmailWithSMTP($to, $subject, $body, $from = null, $replyTo = null) {
        // Try multiple email delivery methods in order of preference
        
        // Method 1: Try Gmail SMTP (most reliable for testing)
        if (self::tryGmailSMTP($to, $subject, $body, $from, $replyTo)) {
            return true;
        }
        
        // Method 2: Try Hostinger SMTP with improved configuration
        if (self::tryHostingerSMTP($to, $subject, $body, $from, $replyTo)) {
            return true;
        }
        
        // Method 3: Fall back to basic mail() function
        return self::tryBasicMail($to, $subject, $body, $from, $replyTo);
    }
    
    /**
     * Try Gmail SMTP with common test configuration
     */
    private static function tryGmailSMTP($to, $subject, $body, $from = null, $replyTo = null) {
        // Common Gmail SMTP settings for testing
        $smtpConfig = [
            'host' => 'smtp.gmail.com',
            'port' => 587,
            'username' => 'test.email@gmail.com', // Replace with actual Gmail
            'password' => 'your_app_password_here', // App-specific password
            'secure' => 'tls',
            'from' => $from ?: 'test.email@gmail.com',
            'fromName' => 'TransInter',
            'replyTo' => $replyTo ?: 'info@transinter.ht'
        ];
        
        // Skip if placeholder credentials detected
        if ($smtpConfig['password'] === 'your_app_password_here') {
            error_log("Skipping Gmail SMTP - placeholder credentials detected");
            return false;
        }
        
        return self::sendViaPHPMailer($smtpConfig, $to, $subject, $body);
    }
    
    /**
     * Try Hostinger SMTP with current configuration
     */
    private static function tryHostingerSMTP($to, $subject, $body, $from = null, $replyTo = null) {
        // Current Hostinger configuration
        $smtpConfig = [
            'host' => 'smtp.hostinger.com',
            'port' => 587,
            'username' => 'noreply@transinter.ht',
            'password' => 'YOUR_SMTP_PASSWORD', // Will check for placeholder
            'secure' => 'tls',
            'from' => $from ?: 'noreply@transinter.ht',
            'fromName' => 'TransInter',
            'replyTo' => $replyTo ?: 'info@transinter.ht'
        ];
        
        // Skip if placeholder credentials detected
        if ($smtpConfig['password'] === 'YOUR_SMTP_PASSWORD') {
            error_log("Skipping Hostinger SMTP - placeholder credentials detected");
            return false;
        }
        
        return self::sendViaPHPMailer($smtpConfig, $to, $subject, $body);
    }
    
    /**
     * Fall back to basic mail() function
     */
    private static function tryBasicMail($to, $subject, $body, $from = null, $replyTo = null) {
        // Basic mail() configuration
        $headers = [
            'MIME-Version: 1.0',
            'Content-type: text/html; charset=UTF-8',
            'From: TransInter <noreply@' . ($_SERVER['HTTP_HOST'] ?? 'transinter.ht') . '>',
            'Reply-To: info@transinter.ht',
            'X-Mailer: PHP/' . phpversion()
        ];
        
        $headerString = implode("\r\n", $headers);
        
        // Try to send the email - suppress warnings but log the attempt
        $mailSent = @mail($to, $subject, $body, $headerString);
        
        // Additional debugging - check if mail function is available
        if (!function_exists('mail')) {
            error_log("PHP mail() function is not available on this server");
            return false;
        }
        
        // Check if email was actually accepted by the mail server
        if ($mailSent === false) {
            error_log("mail() function returned false for email to: {$to}");
            return false;
        }
        
        // Log the email attempt regardless of success
        $logEntry = "=== EMAIL ATTEMPT ===\n";
        $logEntry .= "Date: " . date('Y-m-d H:i:s') . "\n";
        $logEntry .= "To: {$to}\n";
        $logEntry .= "Subject: {$subject}\n";
        $logEntry .= "Status: " . ($mailSent ? "SUCCESS" : "FAILED") . "\n";
        $logEntry .= "Using: PHP mail() function\n";
        $logEntry .= "====================\n\n";
        
        $logFile = __DIR__ . '/logs/email_attempts.log';
        file_put_contents($logFile, $logEntry, FILE_APPEND | LOCK_EX);
        
        if ($mailSent) {
            error_log("Email sent via mail() function to: {$to}");
            return true;
        } else {
            error_log("Email failed to send to: {$to}");
            
            // Create email log
            self::logEmail($to, $subject, $body);
            
            // Return false to indicate that email wasn't actually sent
            return false;
        }
    }
    
    /**
     * Send via PHPMailer if available
     */
    private static function sendViaPHPMailer($config, $to, $subject, $body) {
        // Check if PHPMailer is available
        if (!class_exists('PHPMailer\PHPMailer\PHPMailer')) {
            // Try to load composer autoloader
            $composerAutoload = __DIR__ . '/../../vendor/autoload.php';
            if (file_exists($composerAutoload)) {
                require_once $composerAutoload;
            } else {
                error_log("PHPMailer not available, skipping SMTP method");
                return false;
            }
        }
        
        if (!class_exists('PHPMailer\PHPMailer\PHPMailer')) {
            error_log("PHPMailer class not found");
            return false;
        }
        
        try {
            $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
            
            // Server settings
            $mail->isSMTP();
            $mail->Host = $config['host'];
            $mail->SMTPAuth = true;
            $mail->Username = $config['username'];
            $mail->Password = $config['password'];
            $mail->SMTPSecure = $config['secure'];
            $mail->Port = $config['port'];
            
            // Recipients
            $mail->setFrom($config['from'], $config['fromName']);
            $mail->addAddress($to);
            if ($config['replyTo']) {
                $mail->addReplyTo($config['replyTo']);
            }
            
            // Content
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $body;
            
            $result = $mail->send();
            
            if ($result) {
                error_log("Email sent successfully via SMTP to: {$to}");
                // Log the success
                $logEntry = "=== EMAIL SENT SUCCESSFULLY ===\n";
                $logEntry .= "Date: " . date('Y-m-d H:i:s') . "\n";
                $logEntry .= "To: {$to}\n";
                $logEntry .= "Subject: {$subject}\n";
                $logEntry .= "Method: PHPMailer SMTP\n";
                $logEntry .= "Server: " . $config['host'] . "\n";
                $logEntry .= "==============================\n\n";
                
                $logFile = __DIR__ . '/logs/email_success.log';
                file_put_contents($logFile, $logEntry, FILE_APPEND | LOCK_EX);
                
                return true;
            } else {
                error_log("PHPMailer failed to send email to: {$to}");
                return false;
            }
            
        } catch (Exception $e) {
            error_log("PHPMailer Exception: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Log email content for debugging and as backup
     */
    private static function logEmail($to, $subject, $body) {
        $logMessage = "=== EMAIL BACKUP LOG ===\n";
        $logMessage .= "Date: " . date('Y-m-d H:i:s') . "\n";
        $logMessage .= "To: " . $to . "\n";
        $logMessage .= "Subject: " . $subject . "\n";
        $logMessage .= "Body (first 500 chars): " . substr(strip_tags($body), 0, 500) . "...\n";
        $logMessage .= "========================\n\n";
        
        $logFile = __DIR__ . '/logs/emails_sent.log';
        file_put_contents($logFile, $logMessage, FILE_APPEND | LOCK_EX);
    }
    
    /**
     * Send password reset email with fallback to log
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
        
        // Try to send via SMTP first, then fall back to basic mail()
        return self::sendEmailWithSMTP($email, $subject, $body);
    }
    
    /**
     * Send welcome email with fallback to log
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
        
        // Try to send via SMTP first, then fall back to basic mail()
        return self::sendEmailWithSMTP($email, $subject, $body);
    }
}
?>