<?php
/**
 * Email Notification System for TransInter
 * This class handles sending email notifications for various events in the application
 */

class EmailNotification {
    
    /**
     * Send email notification for company registration request
     * 
     * @param array $requestData The company registration request data
     * @return bool True if email was sent successfully, false otherwise
     */
    public static function sendCompanyRegistrationRequestNotification($requestData) {
        // In a real implementation, you would use PHPMailer or similar library
        // For now, we'll just log the notification to a file
        
        $logMessage = "=== COMPANY REGISTRATION REQUEST ===\n";
        $logMessage .= "Date: " . date('Y-m-d H:i:s') . "\n";
        $logMessage .= "Company Name: " . $requestData['company_name'] . "\n";
        $logMessage .= "Contact Person: " . $requestData['contact_person'] . "\n";
        $logMessage .= "Email: " . $requestData['email'] . "\n";
        $logMessage .= "Phone: " . $requestData['phone'] . "\n";
        $logMessage .= "Address: " . $requestData['address'] . "\n";
        $logMessage .= "=====================================\n\n";
        
        // Log to file (in a real implementation, you would send an actual email)
        $logFile = __DIR__ . '/../../logs/company_registration_requests.log';
        file_put_contents($logFile, $logMessage, FILE_APPEND | LOCK_EX);
        
        // TODO: Implement actual email sending using PHPMailer or similar library
        // Example with PHPMailer:
        /*
        $mail = new PHPMailer\PHPMailer\PHPMailer();
        $mail->isSMTP();
        $mail->Host = 'smtp.example.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'your-email@example.com';
        $mail->Password = 'your-password';
        $mail->SMTPSecure = 'tls';
        $mail->Port = 587;
        
        $mail->setFrom('noreply@transinter.ht', 'TransInter');
        $mail->addAddress('admin@transinter.ht', 'Admin TransInter');
        
        $mail->isHTML(true);
        $mail->Subject = 'Nouvelle demande d\'inscription de compagnie';
        $mail->Body = self::generateCompanyRegistrationEmailBody($requestData);
        
        return $mail->send();
        */
        
        return true; // Simulate successful email sending
    }
    
    /**
     * Generate HTML email body for company registration request
     * 
     * @param array $requestData The company registration request data
     * @return string HTML email body
     */
    private static function generateCompanyRegistrationEmailBody($requestData) {
        $html = "
        <html>
        <head>
            <title>Nouvelle demande d'inscription de compagnie</title>
        </head>
        <body>
            <h2>Nouvelle demande d'inscription de compagnie</h2>
            <p>Une nouvelle compagnie a soumis une demande d'inscription :</p>
            <ul>
                <li><strong>Nom de la compagnie :</strong> " . htmlspecialchars($requestData['company_name']) . "</li>
                <li><strong>Personne de contact :</strong> " . htmlspecialchars($requestData['contact_person']) . "</li>
                <li><strong>Email :</strong> " . htmlspecialchars($requestData['email']) . "</li>
                <li><strong>Téléphone :</strong> " . htmlspecialchars($requestData['phone']) . "</li>
                <li><strong>Adresse :</strong> " . htmlspecialchars($requestData['address']) . "</li>
            </ul>
            <p>Veuillez vous connecter à votre interface d'administration pour examiner cette demande.</p>
        </body>
        </html>";
        
        return $html;
    }
    
    /**
     * Send email notification for approved company registration
     * 
     * @param array $companyData The approved company data
     * @return bool True if email was sent successfully, false otherwise
     */
    public static function sendCompanyApprovedNotification($companyData) {
        // Log the approval
        $logMessage = "=== COMPANY APPROVED ===\n";
        $logMessage .= "Date: " . date('Y-m-d H:i:s') . "\n";
        $logMessage .= "Company Name: " . $companyData['company_name'] . "\n";
        $logMessage .= "Email: " . $companyData['email'] . "\n";
        $logMessage .= "========================\n\n";
        
        $logFile = __DIR__ . '/../../logs/company_approvals.log';
        file_put_contents($logFile, $logMessage, FILE_APPEND | LOCK_EX);
        
        // TODO: Implement actual email sending to notify the company of their approval
        return true;
    }
    
    /**
     * Send email notification for password reset
     * 
     * @param string $email The user's email address
     * @param string $subject The email subject
     * @param string $body The HTML email body
     * @return bool True if email was sent successfully, false otherwise
     */
    public static function sendEmail($email, $subject, $body) {
        // Attempt to send actual email using PHP's mail() function
        
        // Prepare email headers
        $headers = [
            'MIME-Version: 1.0',
            'Content-type: text/html; charset=UTF-8',
            'From: TransInter <noreply@transinter.ht>',
            'Reply-To: info@transinter.ht',
            'X-Mailer: PHP/' . phpversion()
        ];
        
        $headerString = implode("\r\n", $headers);
        
        // Try to send the email
        $mailSent = @mail($email, $subject, $body, $headerString);
        
        // Log the attempt regardless of success
        $logMessage = "=== PASSWORD RESET EMAIL ATTEMPT ===\n";
        $logMessage .= "Date: " . date('Y-m-d H:i:s') . "\n";
        $logMessage .= "To: " . $email . "\n";
        $logMessage .= "Subject: " . $subject . "\n";
        $logMessage .= "Status: " . ($mailSent ? "SUCCESS" : "FAILED") . "\n";
        $logMessage .= "Method: PHP mail() function\n";
        $logMessage .= "===============================\n\n";
        
        // Log to file
        $logFile = __DIR__ . '/../../logs/email_attempts.log';
        file_put_contents($logFile, $logMessage, FILE_APPEND | LOCK_EX);
        
        // Also log the full email content for debugging
        if (!$mailSent) {
            $fullLogMessage = "=== FAILED EMAIL CONTENT ===\n";
            $fullLogMessage .= "Date: " . date('Y-m-d H:i:s') . "\n";
            $fullLogMessage .= "To: " . $email . "\n";
            $fullLogMessage .= "Subject: " . $subject . "\n";
            $fullLogMessage .= "Body: " . strip_tags($body) . "\n";
            $fullLogMessage .= "==========================\n\n";
            
            $fullLogFile = __DIR__ . '/../../logs/failed_emails.log';
            file_put_contents($fullLogFile, $fullLogMessage, FILE_APPEND | LOCK_EX);
        }
        
        return $mailSent;
    }
}
?>