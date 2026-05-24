<?php
/**
 * Email Configuration Guide for Hostinger
 * Instructions to properly configure email sending on your hosting
 */

echo "<h2>📧 Guide de Configuration Email pour Hostinger</h2>";

echo "<h3>1. Configuration Requise:</h3>";
echo "<p>Vous devez configurer un compte email avec votre domaine transinter.ht</p>";

echo "<h3>2. Paramètres SMTP Hostinger:</h3>";
echo "<ul>";
echo "<li><strong>SMTP Host:</strong> smtp.hostinger.com</li>";
echo "<li><strong>SMTP Port:</strong> 587 (pour TLS) ou 465 (pour SSL)</li>";
echo "<li><strong>Encryption:</strong> TLS ou SSL</li>";
echo "<li><strong>Username:</strong> votre@email.com (ex: noreply@transinter.ht)</li>";
echo "<li><strong>Password:</strong> mot de passe de votre compte email</li>";
echo "</ul>";

echo "<h3>3. Étapes pour Créer un Compte Email:</h3>";
echo "<ol>";
echo "<li>Connectez-vous à votre panel Hostinger</li>";
echo "<li>Allez dans 'Email Accounts' ou 'Boîtes aux lettres'</li>";
echo "<li>Créez un compte email comme: noreply@transinter.ht ou info@transinter.ht</li>";
echo "<li>Notez le mot de passe que vous définissez</li>";
echo "</ol>";

echo "<h3>4. Mise à Jour du Code:</h3>";
echo "<p>Dans le fichier <code>app/core/ProductionEmailSenderWithSMTP.php</code>, mettez à jour les paramètres:</p>";
echo "<pre>username => 'noreply@transinter.ht',  // Votre email créé
password => 'votre_mot_de_passe',   // Mot de passe de votre email</pre>";

echo "<h3>5. Alternative: Service d'Email Externe:</h3>";
echo "<p>Si Hostinger bloque l'envoi d'emails, utilisez un service externe comme:</p>";
echo "<ul>";
echo "<li><strong>Gmail SMTP:</strong> smtp.gmail.com:587 (avec compte Gmail activé pour accès moins sécurisé)</li>";
echo "<li><strong>SendGrid:</strong> Service professionnel d'envoi d'emails</li>";
echo "<li><strong>Mailgun:</strong> Autre service professionnel</li>";
echo "</ul>";

echo "<h3>6. Test de Configuration:</h3>";
echo "<p>Après configuration, testez avec: <a href='comprehensive_email_diagnostic.php'>comprehensive_email_diagnostic.php</a></p>";

echo "<h3>7. Journalisation des Emails:</h3>";
echo "<p>Les emails sont toujours enregistrés dans <code>/logs/</code> comme sauvegarde.</p>";

echo "<h3 style='color: green;'>✅ Solution Actuelle:</h3>";
echo "<p>Notre système envoie maintenant des instructions de configuration SMTP dans <code>/logs/smtp_setup_instructions.log</code>.</p>";
echo "<p>Les emails sont également enregistrés dans <code>/logs/emails_sent.log</code> pour référence.</p>";

echo "<h3>Liens Utiles:</h3>";
echo "<ul>";
echo "<li><a href='comprehensive_email_diagnostic.php'>Diagnostic Complet d'Email</a></li>";
echo "<li><a href='admin/users.php'>Gestion des Utilisateurs</a></li>";
echo "</ul>";

?>