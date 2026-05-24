<?php
/**
 * Script pour créer ou modifier un compte réceptionniste
 */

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
    echo "\n========== CREATION/MODIFICATION COMPTE RECEPTIONNISTE ===========\n\n";
    
    // Récupérer le premier établissement disponible
    $stmt = $pdo->query("SELECT id_etablissement, nom FROM etablissement WHERE statut = 'Actif' LIMIT 1");
    $etablissement = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$etablissement) {
        echo "<span style='color: #f48771;'>❌ Erreur : Aucun établissement actif trouvé</span>\n";
        echo "</pre>";
        exit;
    }
    
    echo "<span style='color: #6a9955;'>✅ Établissement trouvé : " . htmlspecialchars($etablissement['nom']) . "</span>\n\n";
    
    // Vérifier si un compte réceptionniste existe déjà
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM login WHERE role = 'Receptionniste'");
    $count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    if ($count > 0) {
        echo "<span style='color: #ce9178;'>ℹ️ Un compte Receptionniste existe déjà</span>\n\n";
    }
    
    // Créer un nouvel utilisateur
    echo "<span style='color: #4ec9b0;'>1️⃣ Création d'un nouvel utilisateur...</span>\n";
    
    $stmt = $pdo->prepare("
        INSERT INTO utilisateur (nom, prenom, email, telephone, date_naissance, date_creation)
        VALUES ('Receptionniste', 'Test', 'receptionniste@hospinet.local', '0123456789', '1990-01-01', NOW())
    ");
    $stmt->execute();
    $idUtilisateur = $pdo->lastInsertId();
    
    echo "<span style='color: #6a9955;'>   ✅ Utilisateur créé avec ID : {$idUtilisateur}</span>\n\n";
    
    // Créer le compte login
    echo "<span style='color: #4ec9b0;'>2️⃣ Création du compte login...</span>\n";
    
    $username = 'receptionniste';
    $password = password_hash('receptionniste123', PASSWORD_DEFAULT);
    
    $stmt = $pdo->prepare("
        INSERT INTO login (username, password, role, statut, id_utilisateur, id_etablissement, date_creation)
        VALUES (:username, :password, 'Receptionniste', 'Actif', :id_utilisateur, :id_etablissement, NOW())
    ");
    $stmt->execute([
        ':username' => $username,
        ':password' => $password,
        ':id_utilisateur' => $idUtilisateur,
        ':id_etablissement' => $etablissement['id_etablissement']
    ]);
    
    echo "<span style='color: #6a9955;'>   ✅ Compte login créé</span>\n\n";
    
    // Afficher les informations de connexion
    echo "<span style='color: #dcdcaa;'>========== INFORMATIONS DE CONNEXION ==========</span>\n\n";
    echo "<span style='color: #ce9178;'>   Username : <strong>{$username}</strong></span>\n";
    echo "<span style='color: #ce9178;'>   Password : <strong>receptionniste123</strong></span>\n";
    echo "<span style='color: #ce9178;'>   Rôle     : <strong>Receptionniste</strong></span>\n";
    echo "<span style='color: #ce9178;'>   Établissement : <strong>" . htmlspecialchars($etablissement['nom']) . "</strong></span>\n\n";
    
    echo "<span style='color: #6a9955;'>✅ Compte réceptionniste créé avec succès !</span>\n";
    echo "<span style='color: #4ec9b0;'>🔗 Vous pouvez maintenant vous connecter à :</span>\n";
    echo "   <a href='/dashboard/Hospinet/public/' style='color: #569cd6;'>http://localhost/dashboard/Hospinet/public/</a>\n\n";
    
    echo "========== FIN ===========\n";
    echo "</pre>";
    
} catch (PDOException $e) {
    echo "<pre style='background: #1e1e1e; color: #f48771; padding: 20px; font-family: Consolas, monospace;'>";
    echo "❌ ERREUR: " . $e->getMessage() . "\n";
    echo "</pre>";
}
?>
