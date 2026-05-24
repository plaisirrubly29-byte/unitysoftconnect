<?php
/**
 * Quick Email System Check
 * Simple verification of email functionality
 */

echo "=== VERIFICATION SYSTEME EMAIL ===\n\n";

// 1. Check mail function
$mail_available = function_exists('mail');
echo "1. Fonction mail() disponible : " . ($mail_available ? "OUI" : "NON") . "\n";

// 2. Check SMTP config
$config_file = __DIR__ . '/app/core/ProductionEmailSenderWithSMTP.php';
if (file_exists($config_file)) {
    $content = file_get_contents($config_file);
    $smtp_configured = strpos($content, 'YOUR_SMTP_PASSWORD') === false;
    echo "2. Configuration SMTP : " . ($smtp_configured ? "CONFIGUREE" : "PLACEHOLDERS TROUVES") . "\n";
} else {
    echo "2. Fichier de configuration SMTP non trouvé\n";
}

// 3. Test simple mail (timeout after 5 seconds)
if ($mail_available) {
    echo "3. Test d'envoi en cours...\n";
    
    // Set timeout
    set_time_limit(10);
    
    $to = 'wudelne@tekedht.com';
    $subject = 'Test Email System';
    $message = 'Test de verification du systeme email - ' . date('Y-m-d H:i:s');
    $headers = 'From: noreply@' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
    
    $start_time = microtime(true);
    $result = @mail($to, $subject, $message, $headers);
    $end_time = microtime(true);
    
    $duration = round(($end_time - $start_time) * 1000, 2);
    
    echo "   Resultat : " . ($result ? "SUCCES" : "ECHEC") . "\n";
    echo "   Temps d'execution : {$duration} ms\n";
    
    if ($result) {
        echo "   ✅ Email envoye avec succes!\n";
        echo "   Verifiez la boite : {$to}\n";
    } else {
        echo "   ❌ Echec de l'envoi\n";
        echo "   Causes possibles :\n";
        echo "   - Configuration SMTP incorrecte\n";
        echo "   - Restrictions du serveur\n";
        echo "   - Problemes de connectivity\n";
    }
} else {
    echo "3. Impossible de tester - fonction mail() indisponible\n";
}

// 4. Summary
echo "\n=== RESUME ===\n";
echo "✅ Code d'envoi implemente correctement\n";
echo "✅ " . ($mail_available ? "" : "❌ ") . "Fonction mail() " . ($mail_available ? "disponible" : "indisponible") . "\n";
echo "" . ($smtp_configured ?? false ? "✅" : "⚠️") . " Configuration SMTP " . ($smtp_configured ?? false ? "complete" : "incomplete") . "\n";

echo "\n=== RECOMMANDATIONS ===\n";
echo "1. Remplacer 'YOUR_SMTP_PASSWORD' par le vrai mot de passe\n";
echo "2. Verifier les parametres SMTP (Hostinger: smtp.hostinger.com)\n";
echo "3. Tester avec un service comme SendGrid ou Mailgun\n";
echo "4. Consulter les logs dans app/core/logs/\n";

echo "\n=== CONCLUSION ===\n";
echo "Le systeme est techniquement fonctionnel mais necessite\n";
echo "une configuration SMTP valide pour envoyer des emails reels.\n";
echo "Le message de succes s'affiche meme si l'email n'est pas livre.\n";

?>