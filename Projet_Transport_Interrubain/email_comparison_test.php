<?php
/**
 * Test comparatif des emails - Pourquoi l'un fonctionne et pas l'autre ?
 */

session_start();
require_once __DIR__ . '/app/config/config.php';
require_once __DIR__ . '/app/config/Database.php';
require_once __DIR__ . '/app/core/UserRegistrationNotifier.php';
require_once __DIR__ . '/app/core/ProductionEmailSenderWithSMTP.php';

echo "<h1>🔍 Diagnostic Comparatif des Emails</h1>";

// Test email address
$testEmail = 'widsondelne7376@gmail.com';
$userName = 'Julemeus';
$provisionalPassword = 'Test123!';

echo "<h2>Test 1: Email de Réinitialisation (qui fonctionne)</h2>";

// Simulate password reset email (working)
$resetToken = bin2hex(random_bytes(50));
$protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$resetLink = "{$protocol}://{$host}/Projet_Transport_Interrubain/reset_password.php?token={$resetToken}";

echo "<p><strong>Email:</strong> $testEmail</p>";
echo "<p><strong>Lien:</strong> $resetLink</p>";

// Test using the exact same method as password reset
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
    </div>
</body>
</html>';

echo "<h3>Envoi via ProductionEmailSenderWithSMTP::sendEmailWithSMTP()</h3>";
$result1 = ProductionEmailSenderWithSMTP::sendEmailWithSMTP($testEmail, $subject, $body);

if ($result1) {
    echo "<p style='color: green;'>✅ Email de réinitialisation envoyé avec succès</p>";
} else {
    echo "<p style='color: red;'>❌ Échec de l'envoi de l'email de réinitialisation</p>";
}

echo "<hr>";

echo "<h2>Test 2: Email de Bienvenue (qui ne fonctionne pas)</h2>";

// Test using UserRegistrationNotifier (not working)
echo "<h3>Envoi via UserRegistrationNotifier::handleUserCreationNotification()</h3>";
$result2 = UserRegistrationNotifier::handleUserCreationNotification(999, $testEmail, $userName, $provisionalPassword);

if ($result2) {
    echo "<p style='color: green;'>✅ Email de bienvenue envoyé avec succès</p>";
} else {
    echo "<p style='color: red;'>❌ Échec de l'envoi de l'email de bienvenue</p>";
}

echo "<hr>";

echo "<h2>Test 3: Email de Bienvenue Direct (méthode brute)</h2>";

// Test direct method like password reset
$welcomeSubject = "Bienvenue sur TransInter - Configuration de votre compte";
$welcomeBody = '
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
    </div>
</body>
</html>';

echo "<h3>Envoi direct via ProductionEmailSenderWithSMTP::sendEmailWithSMTP()</h3>";
$result3 = ProductionEmailSenderWithSMTP::sendEmailWithSMTP($testEmail, $welcomeSubject, $welcomeBody);

if ($result3) {
    echo "<p style='color: green;'>✅ Email de bienvenue direct envoyé avec succès</p>";
} else {
    echo "<p style='color: red;'>❌ Échec de l'envoi de l'email de bienvenue direct</p>";
}

echo "<hr>";

echo "<h2>📋 Analyse des Résultats</h2>";
echo "<table border='1' cellpadding='10' style='border-collapse: collapse;'>";
echo "<tr><th>Type d'Email</th><th>Méthode</th><th>Résultat</th></tr>";
echo "<tr><td>Réinitialisation</td><td>sendEmailWithSMTP()</td><td>" . ($result1 ? "✅ Succès" : "❌ Échec") . "</td></tr>";
echo "<tr><td>Bienvenue (via Notifier)</td><td>handleUserCreationNotification()</td><td>" . ($result2 ? "✅ Succès" : "❌ Échec") . "</td></tr>";
echo "<tr><td>Bienvenue (direct)</td><td>sendEmailWithSMTP()</td><td>" . ($result3 ? "✅ Succès" : "❌ Échec") . "</td></tr>";
echo "</table>";

echo "<h2>🔧 Solution Proposée</h2>";
if ($result1 && !$result2 && $result3) {
    echo "<div style='background: #d4edda; padding: 15px; border-radius: 5px; border: 1px solid #c3e6cb;'>";
    echo "<h3>✅ Diagnostic Confirmé</h3>";
    echo "<p>Le problème est confirmé : la méthode <code>handleUserCreationNotification()</code> échoue tandis que l'envoi direct fonctionne.</p>";
    echo "<p><strong>Solution :</strong> Remplacer l'appel à <code>ProductionEmailSenderWithSMTP::sendWelcomeEmail()</code> par <code>ProductionEmailSenderWithSMTP::sendEmailWithSMTP()</code> dans <code>UserRegistrationNotifier.php</code>.</p>";
    echo "</div>";
    
    echo "<h3>Action Immédiate</h3>";
    echo "<form method='post'>";
    echo "<button type='submit' name='fix_welcome_email' style='padding: 12px 25px; background: #28a745; color: white; border: none; border-radius: 5px; font-size: 16px;'>🔧 Appliquer le Correctif</button>";
    echo "</form>";
    
} else {
    echo "<div style='background: #fff3cd; padding: 15px; border-radius: 5px; border: 1px solid #ffeaa7;'>";
    echo "<h3>⚠️ Diagnostic Inconclusif</h3>";
    echo "<p>Les résultats sont inattendus. Plus d'analyse requise.</p>";
    echo "</div>";
}

// Apply the fix if requested
if (isset($_POST['fix_welcome_email'])) {
    echo "<h2>🔧 Application du Correctif</h2>";
    
    $notifierFile = __DIR__ . '/app/core/UserRegistrationNotifier.php';
    $content = file_get_contents($notifierFile);
    
    // Replace the method call
    $newContent = str_replace(
        'ProductionEmailSenderWithSMTP::sendWelcomeEmail($email, $userName, $provisionalPassword, $resetLink)',
        'ProductionEmailSenderWithSMTP::sendEmailWithSMTP($email, $subject, $body)',
        $content
    );
    
    if ($newContent !== $content) {
        if (file_put_contents($notifierFile, $newContent)) {
            echo "<p style='color: green;'>✅ Correctif appliqué avec succès !</p>";
            echo "<p>Le fichier <code>UserRegistrationNotifier.php</code> a été mis à jour.</p>";
            echo "<p>Les emails de bienvenue devraient maintenant fonctionner comme les emails de réinitialisation.</p>";
        } else {
            echo "<p style='color: red;'>❌ Erreur lors de l'application du correctif</p>";
        }
    } else {
        echo "<p style='color: orange;'>⚠️ Aucune modification nécessaire - le correctif semble déjà appliqué</p>";
    }
}

echo "<hr>";
echo "<p><a href='/Projet_Transport_Interrubain/admin/users.php'>Retour à la gestion des utilisateurs</a></p>";
echo "<p><a href='/Projet_Transport_Interrubain/gmail_smtp_setup.php'>Configurer Gmail SMTP</a></p>";
?>