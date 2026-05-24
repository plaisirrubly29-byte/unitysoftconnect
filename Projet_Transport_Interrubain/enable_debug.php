<?php
// Temporary error display for debugging - REMOVE AFTER DEBUGGING
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Also log errors to a file
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/debug_errors.log');

echo "<h2>Debug Mode Activé - Erreurs Affichées</h2>";
echo "<p>Cette page affiche maintenant les erreurs PHP détaillées.</p>";
echo "<p>Essayez d'ajouter une compagnie et vous verrez l'erreur exacte.</p>";
echo "<p><strong>N'oubliez pas de supprimer ce code après le débogage !</strong></p>";

// Link back to companies page with debug mode
echo "<p><a href='/Projet_Transport_Interrubain/admin/companies.php'>Aller à la gestion des compagnies (avec debug)</a></p>";
echo "<p><a href='/Projet_Transport_Interrubain/admin/view_errors.php'>Voir les logs d'erreurs</a></p>";
?>