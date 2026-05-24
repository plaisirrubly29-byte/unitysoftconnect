<?php
// Cache Clearing Script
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

// Clear APC cache if available
if (function_exists('apc_clear_cache')) {
    if (function_exists('apc_clear_cache')) {
        apc_clear_cache();
    }
    if (function_exists('apc_clear_cache')) {
        apc_clear_cache('user');
    }
    if (function_exists('apc_clear_cache')) {
        apc_clear_cache('opcode');
    }
    echo "<p style='color: green;'>✓ Cache APC vidé</p>";
}

// Restart PHP-FPM (Hostinger specific)
echo "<h3>Instructions supplémentaires :</h3>";
echo "<ol>";
echo "<li>Dans votre panel Hostinger, allez dans 'Gestion des services'</li>";
echo "<li>Redémarrez PHP ou le service web</li>";
echo "<li>Attendez 1-2 minutes que le service redémarre</li>";
echo "</ol>";

echo "<h3>Vérification :</h3>";
echo "<p>Après ces étapes, les erreurs 'first_login_required' devraient disparaître des logs.</p>";

echo "<p><a href='/Projet_Transport_Interrubain/'>Retour à l'accueil</a></p>";
?>