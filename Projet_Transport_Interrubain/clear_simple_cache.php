<?php
// Simple Cache Clearing Script
echo "<h2>Nettoyage du Cache PHP</h2>";

// Clear OPcache if available
if (function_exists('opcache_reset')) {
    if (opcache_reset()) {
        echo "<p style='color: green;'>✓ OPcache vidé avec succès</p>";
    } else {
        echo "<p style='color: orange;'>⚠ OPcache déjà vide ou non disponible</p>";
    }
} else {
    echo "<p>OPcache non disponible sur ce serveur</p>";
}

echo "<h3>Actions manuelles à effectuer :</h3>";
echo "<ol>";
echo "<li><strong>Dans votre panel Hostinger :</strong></li>";
echo "<ul>";
echo "<li>Allez dans 'Gestion des services' ou 'Services'</li>";
echo "<li>Trouvez l'option 'Redémarrer PHP' ou 'Restart PHP-FPM'</li>";
echo "<li>Cliquez pour redémarrer le service</li>";
echo "</ul>";
echo "<li><strong>Attendez 1-2 minutes</strong> que le service redémarre complètement</li>";
echo "<li><strong>Vérifiez les logs</strong> après quelques minutes pour voir si l'erreur persiste</li>";
echo "</ol>";

echo "<h3>Pourquoi cela fonctionne :</h3>";
echo "<p>Votre base de données est correcte (first_login_required existe), mais le code PHP compilé en cache référence peut-être l'ancienne structure.</p>";

echo "<p><a href='/Projet_Transport_Interrubain/'>Retour à l'accueil</a></p>";
?>