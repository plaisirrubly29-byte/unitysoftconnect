<?php
// Test : Vérifier l'établissement de l'utilisateur
require_once __DIR__ . '/config/database.php';

try {
    $pdo = getPDO();
    
    echo "<h2>Vérification de l'utilisateur rosemond.louis</h2>";
    
    $stmt = $pdo->prepare("
        SELECT l.id_login, l.username, l.role, l.id_etablissement, l.statut,
               u.nom, u.prenom, u.email,
               e.nom as etablissement_nom, e.id_etablissement as etab_id
        FROM login l
        LEFT JOIN utilisateur u ON l.id_utilisateur = u.id_utilisateur
        LEFT JOIN etablissement e ON l.id_etablissement = e.id_etablissement
        WHERE l.username = :username
    ");
    $stmt->execute(['username' => 'rosemond.louis']);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user) {
        echo "<p style='color: green;'>✅ Utilisateur trouvé !</p>";
        echo "<table border='1' cellpadding='10'>";
        echo "<tr><th>Champ</th><th>Valeur</th></tr>";
        foreach ($user as $key => $value) {
            $displayValue = $value === null ? '<span style="color: red;">NULL</span>' : htmlspecialchars($value);
            echo "<tr><td><strong>$key</strong></td><td>$displayValue</td></tr>";
        }
        echo "</table>";
        
        echo "<br><h3>Analyse :</h3>";
        if ($user['id_etablissement'] === null || $user['id_etablissement'] == 0) {
            echo "<p style='color: blue;'>ℹ️ Cet utilisateur est un <strong>ADMINISTRATEUR CENTRAL</strong> (pas d'établissement associé)</p>";
        } else {
            echo "<p style='color: green;'>✅ Cet utilisateur est un <strong>ADMINISTRATEUR LOCAL</strong> de l'établissement ID: <strong>" . $user['id_etablissement'] . "</strong></p>";
            echo "<p>Nom de l'établissement : <strong>" . htmlspecialchars($user['etablissement_nom']) . "</strong></p>";
        }
    } else {
        echo "<p style='color: red;'>❌ Utilisateur rosemond.louis non trouvé !</p>";
    }
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>Erreur : " . $e->getMessage() . "</p>";
}
?>
