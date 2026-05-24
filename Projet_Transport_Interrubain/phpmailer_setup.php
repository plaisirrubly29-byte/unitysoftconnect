<?php
/**
 * PHPMailer Implementation for Reliable Email Sending
 * This replaces the basic mail() function with proper SMTP support
 */

// Check if PHPMailer is installed
if (!file_exists(__DIR__ . '/vendor/autoload.php')) {
    echo "Installing PHPMailer via Composer...\n";
    
    // Try to install composer if not available
    if (!file_exists('composer.phar')) {
        echo "Downloading Composer...\n";
        copy('https://getcomposer.org/installer', 'composer-setup.php');
        exec('php composer-setup.php');
        unlink('composer-setup.php');
    }
    
    // Install PHPMailer
    exec('php composer.phar require phpmailer/phpmailer');
}

// Include PHPMailer
require_once __DIR__ . '/vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

function sendEmailViaPHPMailer($to, $subject, $body, $isHtml = true) {
    $mail = new PHPMailer(true);
    
    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host       = 'smtp.hostinger.com';  // Hostinger SMTP
        $mail->SMTPAuth   = true;
        $mail->Username   = 'noreply@transinter.ht';  // Your email
        $mail->Password   = 'YourPasswordHere';       // Your email password
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;
        
        // Recipients
        $mail->setFrom('noreply@transinter.ht', 'TransInter');
        $mail->addAddress($to);
        $mail->addReplyTo('info@transinter.ht', 'Information TransInter');
        
        // Content
        $mail->isHTML($isHtml);
        $mail->Subject = $subject;
        $mail->Body    = $body;
        $mail->AltBody = strip_tags($body); // Plain text version
        
        $mail->send();
        return true;
        
    } catch (Exception $e) {
        error_log("PHPMailer Error: " . $mail->ErrorInfo);
        return false;
    }
}

// Test the function
$testEmail = 'widsondelne7376@gmail.com';
$testSubject = 'Test PHPMailer - ' . date('Y-m-d H:i:s');
$testBody = '
<html>
<body>
    <h2>Test Email via PHPMailer</h2>
    <p>Ceci est un email envoyé via PHPMailer avec configuration SMTP.</p>
    <p><strong>Date:</strong> ' . date('Y-m-d H:i:s') . '</p>
    <p><strong>Serveur:</strong> ' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . '</p>
    <hr>
    <p>Cordialement,<br>Équipe TransInter</p>
</body>
</html>';

echo "Tentative d'envoi via PHPMailer...\n";

$result = sendEmailViaPHPMailer($testEmail, $testSubject, $testBody);

if ($result) {
    echo "✅ Email envoyé avec succès via PHPMailer!\n";
    echo "Vérifiez votre boîte de réception.\n";
} else {
    echo "❌ Échec de l'envoi via PHPMailer\n";
    echo "Vous devez configurer les paramètres SMTP corrects.\n";
    
    // Alternative: Use Hostinger's SMTP settings
    echo "\n--- Configuration Hostinger SMTP ---\n";
    echo "Host: smtp.hostinger.com\n";
    echo "Port: 587 (STARTTLS) ou 465 (SSL)\n";
    echo "Username: votre-email@transinter.ht\n";
    echo "Password: votre-mot-de-passe-email\n";
}

?>