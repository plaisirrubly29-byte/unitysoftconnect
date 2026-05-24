<?php
/**
 * Manual Email Test Script
 * Direct test of email sending functionality
 */

$email = 'widsondelne7376@gmail.com';
$subject = 'Test Email Manuel - ' . date('Y-m-d H:i:s');
$message = "Test d'envoi d'email manuel.\n\nHeure: " . date('Y-m-d H:i:s') . "\nServeur: " . ($_SERVER['HTTP_HOST'] ?? 'localhost');

$headers = "From: TransInter <noreply@" . ($_SERVER['HTTP_HOST'] ?? 'localhost') . ">\r\n";
$headers .= "Reply-To: info@transinter.ht\r\n";
$headers .= "X-Mailer: PHP/" . phpversion() . "\r\n";
$headers .= "MIME-Version: 1.0\r\n";
$headers .= "Content-type: text/plain; charset=UTF-8\r\n";

echo "Tentative d'envoi à: {$email}\n";
echo "Sujet: {$subject}\n";
echo "Message:\n{$message}\n";
echo "Headers:\n{$headers}\n\n";

$result = mail($email, $subject, $message, $headers);

if ($result) {
    echo "✅ Email envoyé avec succès!\n";
    echo "Vérifiez votre boîte de réception.\n";
} else {
    echo "❌ Échec de l'envoi d'email\n";
    
    // Try alternative method
    echo "\n--- Tentative alternative ---\n";
    $alt_headers = "From: noreply@" . ($_SERVER['HTTP_HOST'] ?? 'localhost');
    $alt_result = mail($email, $subject, $message, $alt_headers);
    
    if ($alt_result) {
        echo "✅ Email envoyé avec headers alternatifs!\n";
    } else {
        echo "❌ Échec même avec headers alternatifs\n";
        
        // Log the failure
        $log_entry = date('Y-m-d H:i:s') . " - Email failed to: {$email}\n";
        file_put_contents(__DIR__ . '/logs/manual_email_test.log', $log_entry, FILE_APPEND);
        echo "Log enregistré dans manual_email_test.log\n";
    }
}

// Also test our ProductionEmailSender
echo "\n--- Test ProductionEmailSender ---\n";
require_once __DIR__ . '/app/core/ProductionEmailSender.php';

$html_body = '
<html>
<body>
    <h2>Test Email HTML</h2>
    <p>Ceci est un test du système de production.</p>
    <p><strong>Date:</strong> ' . date('Y-m-d H:i:s') . '</p>
    <p><strong>Serveur:</strong> ' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . '</p>
</body>
</html>';

$prod_result = ProductionEmailSender::sendEmail($email, 'Test Production - ' . date('Y-m-d H:i:s'), $html_body);

if ($prod_result) {
    echo "✅ ProductionEmailSender a réussi\n";
} else {
    echo "❌ ProductionEmailSender a échoué\n";
}

echo "\nDiagnostic terminé.\n";
?>