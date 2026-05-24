<?php
/**
 * Simple Token Validation Test
 * Tests if the password reset token is valid without database connection
 */

echo "<h2>🔍 Test de Validité du Jeton de Réinitialisation</h2>";

$testToken = '0387c32463bd0d1ef9e313bd30ebc41388b342252224a0dfab47a09e3e8a4288b9f968a331e17f9954767339415ca779a12e';

echo "<h3>Informations sur le Jeton :</h3>";
echo "<p><strong>Jeton fourni:</strong></p>";
echo "<textarea style='width: 100%; height: 100px;'>" . htmlspecialchars($testToken) . "</textarea>";

echo "<h3>Instructions de Test :</h3>";
echo "<ol>";
echo "<li>Copiez le jeton ci-dessus</li>";
echo "<li>Visitez l'URL : <a href='https://unitysoftconnect.com/Projet_Transport_Interrubain/reset_password.php?token=" . urlencode($testToken) . "' target='_blank'>Lien de réinitialisation</a></li>";
echo "<li>Vérifiez si la page s'affiche correctement (pas de message 'invalide ou expiré')</li>";
echo "<li>Si la page s'affiche, entrez un nouveau mot de passe</li>";
echo "<li>Après la réinitialisation, testez la connexion avec l'email associé</li>";
echo "</ol>";

echo "<h3>Problèmes Potentiels :</h3>";
echo "<ul>";
echo "<li>✅ Jeton peut être expiré (durée de vie limitée)</li>";
echo "<li>✅ Jeton peut avoir déjà été utilisé</li>";
echo "<li>✅ Problèmes de connexion base de données sur le serveur</li>";
echo "<li>✅ Email associé au jeton peut ne plus exister</li>";
echo "</ul>";

echo "<h3>Solution Recommandée :</h3>";
echo "<p>Si le jeton est invalide/expiré, générez un nouveau jeton via l'interface admin :</p>";
echo "<ol>";
echo "<li>Connectez-vous à l'admin</li>";
echo "<li>Allez dans 'Gestion des Utilisateurs'</li>";
echo "<li>Trouvez l'utilisateur concerné</li>";
echo "<li>Cliquez sur 'Réinitialiser le mot de passe'</li>";
echo "<li>Utilisez le nouveau lien généré</li>";
echo "</ol>";

echo "<p><a href='/Projet_Transport_Interrubain/'>Retour à l'accueil</a></p>";
?>