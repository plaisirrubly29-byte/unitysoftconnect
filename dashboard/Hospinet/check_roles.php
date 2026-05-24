<?php
/**
 * Script de vérification des rôles dans la base de données
 */

// Charger les variables d'environnement
require_once __DIR__ . '/app/Core/autoloader.php';

// Configuration de la base de données
$host = getenv('DB_HOST') ?: ($_ENV['DB_HOST'] ?? '127.0.0.1');
$name = getenv('DB_NAME') ?: ($_ENV['DB_NAME'] ?? 'hospinet');
$user = getenv('DB_USER') ?: ($_ENV['DB_USER'] ?? 'root');
$pass = getenv('DB_PASS') ?: ($_ENV['DB_PASS'] ?? '');
$port = getenv('DB_PORT') ?: ($_ENV['DB_PORT'] ?? '3306');
$charset = getenv('DB_CHARSET') ?: ($_ENV['DB_CHARSET'] ?? 'utf8mb4');

$dsn = "mysql:host={$host};port={$port};dbname={$name};charset={$charset}";

try {
    $pdo = new PDO($dsn, $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<pre style='background: #1e1e1e; color: #d4d4d4; padding: 20px; font-family: Consolas, monospace;'>";
    echo "\n========== VERIFICATION DES ROLES DANS LA BASE ===========\n\n";
    
    // 1. Vérifier les rôles distincts dans la table login
    echo "<span style='color: #4ec9b0;'>1️⃣ Rôles distincts dans la table 'login':</span>\n";
    echo "----------------------------------------\n";
    $stmt = $pdo->query("SELECT DISTINCT role FROM login WHERE role IS NOT NULL ORDER BY role");
    $roles = $stmt->fetchAll(PDO::FETCH_COLUMN);
    foreach ($roles as $role) {
        echo "   - <span style='color: #ce9178;'>" . htmlspecialchars($role) . "</span>\n";
    }
    
    // 2. Vérifier si une table 'role' existe
    echo "\n<span style='color: #4ec9b0;'>2️⃣ Vérifier si la table 'role' existe:</span>\n";
    echo "----------------------------------------\n";
    $stmt = $pdo->query("SHOW TABLES LIKE 'role'");
    if ($stmt->rowCount() > 0) {
        echo "   <span style='color: #6a9955;'>✅ Table 'role' trouvée</span>\n\n";
        echo "   Contenu de la table 'role':\n";
        $stmt = $pdo->query("SELECT * FROM role");
        $rolesTable = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rolesTable as $r) {
            echo "   - <span style='color: #dcdcaa;'>ID: {$r['id_role']}</span>, <span style='color: #ce9178;'>Nom: {$r['nom']}</span>\n";
        }
    } else {
        echo "   <span style='color: #f48771;'>❌ Table 'role' n'existe pas</span>\n";
    }
    
    // 3. Chercher spécifiquement Secretaire/Receptionniste
    echo "\n<span style='color: #4ec9b0;'>3️⃣ Comptes avec 'secretaire' ou 'receptionniste' (insensible à la casse):</span>\n";
    echo "----------------------------------------\n";
    $stmt = $pdo->query("
        SELECT l.id_login, l.username, l.role, u.prenom, u.nom, e.nom as etablissement
        FROM login l
        LEFT JOIN utilisateur u ON l.id_utilisateur = u.id_utilisateur
        LEFT JOIN etablissement e ON l.id_etablissement = e.id_etablissement
        WHERE LOWER(l.role) LIKE '%secretaire%' 
           OR LOWER(l.role) LIKE '%receptionniste%'
           OR LOWER(l.role) LIKE '%réceptionniste%'
           OR LOWER(l.role) LIKE '%secrétaire%'
    ");
    $comptes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($comptes) > 0) {
        foreach ($comptes as $c) {
            echo "   <span style='color: #6a9955;'>✅ Trouvé:</span>\n";
            echo "      - <span style='color: #dcdcaa;'>Username:</span> <span style='color: #ce9178;'>" . htmlspecialchars($c['username']) . "</span>\n";
            echo "      - <span style='color: #dcdcaa;'>Role:</span> '<span style='color: #ce9178; font-weight: bold;'>" . htmlspecialchars($c['role']) . "</span>'\n";
            echo "      - <span style='color: #dcdcaa;'>Nom:</span> " . htmlspecialchars($c['prenom'] . " " . $c['nom']) . "\n";
            echo "      - <span style='color: #dcdcaa;'>Etablissement:</span> " . htmlspecialchars($c['etablissement'] ?? 'N/A') . "\n\n";
        }
    } else {
        echo "   <span style='color: #f48771;'>❌ Aucun compte Secretaire/Receptionniste trouvé</span>\n";
        echo "   <span style='color: #ce9178;'>💡 Vous devez créer un compte avec l'un de ces rôles:</span>\n";
        echo "      - Receptionniste\n";
        echo "      - Secretaire\n";
        echo "      - Secrétaire\n";
        echo "      - Secretaire medicale\n";
        echo "      - Secrétaire médicale\n";
    }
    
    // 4. Afficher TOUS les comptes pour référence
    echo "\n<span style='color: #4ec9b0;'>4️⃣ TOUS les comptes utilisateurs (pour référence):</span>\n";
    echo "----------------------------------------\n";
    $stmt = $pdo->query("
        SELECT l.id_login, l.username, l.role, l.statut, u.prenom, u.nom
        FROM login l
        LEFT JOIN utilisateur u ON l.id_utilisateur = u.id_utilisateur
        ORDER BY l.role, l.username
        LIMIT 30
    ");
    $allComptes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table style='border-collapse: collapse; width: 100%; margin-top: 10px;'>";
    echo "<tr style='background: #2d2d30; color: #dcdcaa;'>";
    echo "<th style='padding: 8px; border: 1px solid #3e3e42;'>ID</th>";
    echo "<th style='padding: 8px; border: 1px solid #3e3e42;'>Username</th>";
    echo "<th style='padding: 8px; border: 1px solid #3e3e42;'>Rôle</th>";
    echo "<th style='padding: 8px; border: 1px solid #3e3e42;'>Statut</th>";
    echo "<th style='padding: 8px; border: 1px solid #3e3e42;'>Nom complet</th>";
    echo "</tr>";
    
    foreach ($allComptes as $c) {
        echo "<tr style='border: 1px solid #3e3e42;'>";
        echo "<td style='padding: 8px; border: 1px solid #3e3e42;'>" . $c['id_login'] . "</td>";
        echo "<td style='padding: 8px; border: 1px solid #3e3e42; color: #ce9178;'>" . htmlspecialchars($c['username']) . "</td>";
        echo "<td style='padding: 8px; border: 1px solid #3e3e42; color: #4ec9b0; font-weight: bold;'>" . htmlspecialchars($c['role']) . "</td>";
        echo "<td style='padding: 8px; border: 1px solid #3e3e42;'>" . htmlspecialchars($c['statut']) . "</td>";
        echo "<td style='padding: 8px; border: 1px solid #3e3e42;'>" . htmlspecialchars($c['prenom'] . " " . $c['nom']) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "\n\n========== FIN DE LA VERIFICATION ===========\n";
    echo "</pre>";
    
} catch (PDOException $e) {
    echo "<pre style='background: #1e1e1e; color: #f48771; padding: 20px; font-family: Consolas, monospace;'>";
    echo "❌ ERREUR: " . $e->getMessage() . "\n";
    echo "</pre>";
}
?>
