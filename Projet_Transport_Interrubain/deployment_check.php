<?php
// Online Deployment Configuration Checker
echo "<h2>Vérification de la configuration pour déploiement en ligne</h2>";

echo "<h3>1. Configuration de la base de données :</h3>";

// Check database config
$configFile = __DIR__ . '/app/config/config.php';
if (file_exists($configFile)) {
    require_once $configFile;
    
    echo "<ul>";
    echo "<li>DB_HOST: " . (defined('DB_HOST') ? DB_HOST : '<span style="color: red;">NON DÉFINI</span>') . "</li>";
    echo "<li>DB_NAME: " . (defined('DB_NAME') ? DB_NAME : '<span style="color: red;">NON DÉFINI</span>') . "</li>";
    echo "<li>DB_USER: " . (defined('DB_USER') ? DB_USER : '<span style="color: red;">NON DÉFINI</span>') . "</li>";
    echo "<li>DB_PASS: " . (defined('DB_PASS') ? (DB_PASS === '' ? '<span style="color: orange;">VIDE</span>' : '*** (défini)') : '<span style="color: red;">NON DÉFINI</span>') . "</li>";
    echo "</ul>";
    
    // Test if using online credentials - CORRIGÉ
    $isOnlineConfig = (defined('DB_USER') && DB_USER === 'u169849183_u169849183_roo');  // CORRIGÉ
    $hasPassword = (defined('DB_PASS') && DB_PASS !== '');
    
    if ($isOnlineConfig && $hasPassword) {
        echo "<p style='color: green;'>✓ Configuration pour hébergement en ligne détectée</p>";
    } else {
        echo "<p style='color: red;'>✗ Configuration incorrecte pour déploiement en ligne</p>";
        echo "<p><strong>Action requise :</strong> Vérifiez les identifiants dans app/config/config.php</p>";
        echo "<p>Nom d'utilisateur attendu: u169849183_u169849183_roo</p>";  // AJOUTÉ
    }
} else {
    echo "<p style='color: red;'>✗ Fichier de configuration introuvable</p>";
}

echo "<h3>2. Vérification des fichiers essentiels :</h3>";

$essentialFiles = [
    'app/config/config.php' => 'Configuration',
    'app/config/Database.php' => 'Connexion base de données',
    'app/config/session_config.php' => 'Configuration sessions',
    'app/core/App.php' => 'Application principale'
];

foreach ($essentialFiles as $file => $description) {
    $fullPath = __DIR__ . '/' . $file;
    if (file_exists($fullPath)) {
        echo "<p style='color: green;'>✓ {$description} ({$_SERVER['HTTP_HOST']}/{$file})</p>";
    } else {
        echo "<p style='color: red;'>✗ {$description} manquant</p>";
    }
}

echo "<h3>3. Vérification de la structure de la base de données :</h3>";
echo "<p>À exécuter une fois la connexion établie :</p>";
echo "<ul>";
echo "<li>Table 'utilisateur' avec colonnes : id_utilisateur, nom, prenom, email, mot_de_passe, rôle, statut, nom_utilisateur</li>";
echo "<li>Table 'compagnie' avec colonnes : id_compagnie, nom, matricule, adresse, telephone, email, statut</li>";
echo "</ul>";

echo "<h3>4. Étapes de déploiement :</h3>";
echo "<ol>";
echo "<li>Uploader tous les fichiers sur votre hébergement</li>";
echo "<li>Vérifier que la base de données existe sur Hostinger</li>";
echo "<li>Importer le schéma SQL si nécessaire</li>";
echo "<li>Tester la connexion via cette page</li>";
echo "<li>Vérifier les permissions des dossiers (logs/, uploads/)</li>";
echo "</ol>";

echo "<h3>5. URLs importantes :</h3>";
echo "<ul>";
echo "<li><a href='/Projet_Transport_Interrubain/admin/login.php'>Connexion Admin</a></li>";
echo "<li><a href='/Projet_Transport_Interrubain/admin/users.php'>Gestion des Utilisateurs</a></li>";
echo "<li><a href='/Projet_Transport_Interrubain/admin/companies.php'>Gestion des Compagnies</a></li>";
echo "</ul>";

echo "<p style='margin-top: 20px;'><a href='/Projet_Transport_Interrubain/'>← Retour à l'accueil</a></p>";
?>