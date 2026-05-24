<?php
// Test Page for Enhanced Error Messages
session_start();

echo "<h2>Test des Messages d'Erreur Améliorés</h2>";

echo "<h3>Scénarios de test :</h3>";

echo "<ol>";
echo "<li><a href='/Projet_Transport_Interrubain/admin/users.php?duplicate_test=1'>Test erreur email dupliqué</a></li>";
echo "<li><a href='/Projet_Transport_Interrubain/admin/users.php?column_test=1'>Test erreur colonne inexistante</a></li>";
echo "<li><a href='/Projet_Transport_Interrubain/admin/users.php?general_test=1'>Test erreur générale</a></li>";
echo "</ol>";

// Simulate different error scenarios
if (isset($_GET['duplicate_test'])) {
    echo "<h3>Simulation d'erreur email dupliqué :</h3>";
    echo "<p>Cette erreur affichera : 'Erreur: Cet email ou nom d'utilisateur existe déjà. Veuillez en choisir un différent.'</p>";
}

if (isset($_GET['column_test'])) {
    echo "<h3>Simulation erreur colonne inexistante :</h3>";
    echo "<p>Cette erreur affichera : 'Erreur: Problème de structure de base de données. Contactez l'administrateur.'</p>";
}

if (isset($_GET['general_test'])) {
    echo "<h3>Simulation erreur générale :</h3>";
    echo "<p>Cette erreur affichera le message technique exact pour faciliter le débogage.</p>";
}

echo "<h3>Améliorations apportées :</h3>";
echo "<ul>";
echo "<li><strong>Messages spécifiques</strong> pour les erreurs courantes</li>";
echo "<li><strong>Messages techniques</strong> affichés pour le débogage</li>";
echo "<li><strong>Meilleure expérience utilisateur</strong> avec des instructions claires</li>";
echo "<li><strong>Journalisation conservée</strong> pour l'analyse administrative</li>";
echo "</ul>";

echo "<p><a href='/Projet_Transport_Interrubain/admin/users.php'>Accéder à la gestion des utilisateurs</a></p>";
?>