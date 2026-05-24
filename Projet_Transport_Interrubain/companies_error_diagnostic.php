<?php
// Companies Management Error Diagnostic
session_start();
require_once __DIR__ . '/app/config/Database.php';

echo "<h2>Diagnostic des Erreurs de Gestion des Compagnies</h2>";

try {
    // Test database connection first
    echo "<h3>1. Test de connexion base de données :</h3>";
    $conn = getPDO();
    echo "<p style='color: green;'>✓ Connexion réussie</p>";
    
    // Test companies table
    echo "<h3>2. Vérification de la table 'compagnie' :</h3>";
    $stmt = $conn->query("SHOW TABLES LIKE 'compagnie'");
    if ($stmt->rowCount() > 0) {
        echo "<p style='color: green;'>✓ Table 'compagnie' existe</p>";
        
        // Show table structure
        $stmt = $conn->query("DESCRIBE compagnie");
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<h4>Structure de la table :</h4>";
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>Champ</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
        foreach ($columns as $col) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($col['Field']) . "</td>";
            echo "<td>" . htmlspecialchars($col['Type']) . "</td>";
            echo "<td>" . htmlspecialchars($col['Null']) . "</td>";
            echo "<td>" . htmlspecialchars($col['Key']) . "</td>";
            echo "<td>" . htmlspecialchars($col['Default'] ?? 'NULL') . "</td>";
            echo "</tr>";
        }
        echo "</table>";
        
    } else {
        echo "<p style='color: red;'>✗ Table 'compagnie' introuvable</p>";
        echo "<p>Vous devez créer la table avec la structure appropriée.</p>";
        exit;
    }
    
    // Test sample company insertion
    echo "<h3>3. Test d'ajout de compagnie (simulation) :</h3>";
    
    $testData = [
        'nom' => 'Test Company Diagnostic',
        'matricule' => 'TEST' . time(),
        'adresse' => '123 Test Street',
        'telephone' => '123456789',
        'email' => 'test_' . time() . '@example.com'
    ];
    
    echo "<p>Données de test :</p>";
    echo "<ul>";
    foreach ($testData as $key => $value) {
        echo "<li><strong>" . ucfirst($key) . ":</strong> " . htmlspecialchars($value) . "</li>";
    }
    echo "</ul>";
    
    // Validate the data
    $errors = [];
    
    // Required fields check
    $requiredFields = ['nom', 'matricule', 'adresse', 'telephone', 'email'];
    foreach ($requiredFields as $field) {
        if (empty($testData[$field])) {
            $errors[] = "Le champ '$field' est requis";
        }
    }
    
    // Email validation
    if (!filter_var($testData['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Format d'email invalide";
    }
    
    // Phone validation
    $cleanPhone = preg_replace('/[^0-9]/', '', $testData['telephone']);
    if (strlen($cleanPhone) < 8) {
        $errors[] = "Le numéro de téléphone doit contenir au moins 8 chiffres";
    }
    
    // Matricule validation
    if (strlen($testData['matricule']) < 6 || strlen($testData['matricule']) > 20) {
        $errors[] = "Le matricule doit contenir entre 6 et 20 caractères";
    } elseif (!preg_match('/^[A-Z0-9\-\/]+$/', $testData['matricule'])) {
        $errors[] = "Le matricule ne doit contenir que des lettres majuscules, chiffres, tirets (-) ou slashes (/)";
    }
    
    if (empty($errors)) {
        echo "<p style='color: green;'>✓ Validation réussie</p>";
        
        // Test actual insertion
        try {
            $stmt = $conn->prepare("INSERT INTO compagnie (nom, matricule, adresse, telephone, email, statut) VALUES (?, ?, ?, ?, ?, 1)");
            $result = $stmt->execute([
                $testData['nom'],
                $testData['matricule'],
                $testData['adresse'],
                $testData['telephone'],
                $testData['email']
            ]);
            
            if ($result) {
                $companyId = $conn->lastInsertId();
                echo "<p style='color: green;'>✓ Insertion réussie (ID: $companyId)</p>";
                
                // Clean up test record
                $stmt = $conn->prepare("DELETE FROM compagnie WHERE id_compagnie = ?");
                $stmt->execute([$companyId]);
                echo "<p style='color: green;'>✓ Nettoyage effectué</p>";
                
                echo "<h3 style='color: green;'>✅ Tout fonctionne correctement !</h3>";
                echo "<p>Le problème vient probablement des données saisies. Vérifiez :</p>";
                echo "<ul>";
                echo "<li>Format du matricule (6-20 caractères, majuscules/chiffres uniquement)</li>";
                echo "<li>Validité de l'email</li>";
                echo "<li>Longueur du téléphone (8 chiffres minimum)</li>";
                echo "<li>Absence de doublons (matricule/email existant)</li>";
                echo "</ul>";
            }
            
        } catch (Exception $e) {
            echo "<p style='color: red;'>✗ Erreur d'insertion: " . htmlspecialchars($e->getMessage()) . "</p>";
            
            // Specific error handling
            $errorMsg = $e->getMessage();
            if (strpos($errorMsg, 'Duplicate entry') !== false) {
                echo "<p><strong>Problème:</strong> Matricule ou email déjà utilisé</p>";
            } elseif (strpos($errorMsg, 'Unknown column') !== false) {
                echo "<p><strong>Problème:</strong> Structure de table incompatible</p>";
            } else {
                echo "<p><strong>Problème technique:</strong> " . htmlspecialchars($errorMsg) . "</p>";
            }
        }
        
    } else {
        echo "<p style='color: red;'>✗ Erreurs de validation :</p>";
        echo "<ul>";
        foreach ($errors as $error) {
            echo "<li>" . htmlspecialchars($error) . "</li>";
        }
        echo "</ul>";
    }
    
    // Check for duplicate entries
    echo "<h3>4. Vérification des doublons :</h3>";
    
    try {
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM compagnie WHERE matricule = ?");
        $stmt->execute([$testData['matricule']]);
        $count = $stmt->fetch()['count'];
        echo "<p>Matricule '{$testData['matricule']}' déjà utilisé: " . ($count > 0 ? '<span style="color: red;">OUI</span>' : '<span style="color: green;">NON</span>') . "</p>";
    } catch (Exception $e) {
        echo "<p style='color: red;'>Erreur vérification matricule: " . htmlspecialchars($e->getMessage()) . "</p>";
    }
    
    try {
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM compagnie WHERE email = ?");
        $stmt->execute([$testData['email']]);
        $count = $stmt->fetch()['count'];
        echo "<p>Email '{$testData['email']}' déjà utilisé: " . ($count > 0 ? '<span style="color: red;">OUI</span>' : '<span style="color: green;">NON</span>') . "</p>";
    } catch (Exception $e) {
        echo "<p style='color: red;'>Erreur vérification email: " . htmlspecialchars($e->getMessage()) . "</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Erreur de connexion: " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p>Problème de configuration de base de données. Exécutez d'abord le test de connexion.</p>";
}

echo "<h3>Solutions recommandées :</h3>";
echo "<ol>";
echo "<li><strong>Vérifiez les données saisies</strong> dans le formulaire</li>";
echo "<li><strong>Assurez-vous que tous les champs requis</strong> sont remplis</li>";
echo "<li><strong>Vérifiez le format</strong> du matricule et de l'email</li>";
echo "<li><strong>Évitez les doublons</strong> de matricule ou email</li>";
echo "</ol>";

echo "<p><a href='/Projet_Transport_Interrubain/admin/companies.php'>Retour à la gestion des compagnies</a></p>";
echo "<p><a href='/Projet_Transport_Interrubain/db_connection_tester.php'>Test de connexion base de données</a></p>";
?>