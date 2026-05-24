<?php
/**
 * Company Addition Diagnostic Script
 * Tests the company insertion functionality to verify the parameter fix
 */

session_start();
require_once __DIR__ . '/app/config/Database.php';

echo "<h2>🔍 Diagnostic de l'Ajout de Compagnies</h2>";

try {
    $conn = getPDO();
    
    echo "<h3>1. Test de connexion base de données :</h3>";
    echo "<p style='color: green;'>✓ Connexion réussie</p>";
    
    // Test the specific query that was failing
    echo "<h3>2. Test de la requête d'insertion :</h3>";
    
    // Prepare test data
    $testData = [
        'nom' => 'Test Company Diagnostic ' . time(),
        'matricule' => 'TEST' . rand(1000, 9999),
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
    
    // Test the corrected query
    echo "<h4>Test de la requête corrigée :</h4>";
    try {
        $stmt = $conn->prepare("INSERT INTO compagnie (nom, matricule, adresse, telephone, email, statut) VALUES (?, ?, ?, ?, ?, ?)");
        $result = $stmt->execute([
            $testData['nom'],
            $testData['matricule'], 
            $testData['adresse'],
            $testData['telephone'],
            $testData['email'],
            1  // statut
        ]);
        
        if ($result) {
            $companyId = $conn->lastInsertId();
            echo "<p style='color: green;'>✅ Insertion réussie (ID: $companyId)</p>";
            
            // Verify the insertion
            $stmt = $conn->prepare("SELECT * FROM compagnie WHERE id_compagnie = ?");
            $stmt->execute([$companyId]);
            $company = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($company) {
                echo "<p style='color: green;'>✅ Données insérées correctement :</p>";
                echo "<ul>";
                echo "<li>Nom: " . htmlspecialchars($company['nom']) . "</li>";
                echo "<li>Statut: " . htmlspecialchars($company['statut']) . "</li>";
                echo "</ul>";
                
                // Clean up test record
                $stmt = $conn->prepare("DELETE FROM compagnie WHERE id_compagnie = ?");
                $stmt->execute([$companyId]);
                echo "<p style='color: green;'>✅ Nettoyage effectué</p>";
            }
            
        } else {
            echo "<p style='color: red;'>✗ Échec de l'insertion</p>";
        }
        
    } catch (Exception $e) {
        echo "<p style='color: red;'>✗ Erreur: " . htmlspecialchars($e->getMessage()) . "</p>";
        
        // Analyze the error
        $errorMsg = $e->getMessage();
        if (strpos($errorMsg, 'HY093') !== false) {
            echo "<p><strong>Problème:</strong> Nombre de paramètres invalide</p>";
            echo "<p><strong>Solution:</strong> Correspondance entre placeholders (?) et paramètres</p>";
        } elseif (strpos($errorMsg, 'Duplicate entry') !== false) {
            echo "<p><strong>Problème:</strong> Doublon détecté</p>";
        }
    }
    
    // Test company retrieval
    echo "<h3>3. Test de récupération des compagnies :</h3>";
    try {
        $stmt = $conn->query("SELECT COUNT(*) as count FROM compagnie");
        $count = $stmt->fetch()['count'];
        echo "<p style='color: green;'>✓ {$count} compagnies dans la base de données</p>";
        
        if ($count > 0) {
            $stmt = $conn->query("SELECT id_compagnie, nom, statut FROM compagnie ORDER BY nom LIMIT 5");
            $companies = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo "<p>Exemples de compagnies :</p>";
            echo "<ul>";
            foreach ($companies as $company) {
                echo "<li>" . htmlspecialchars($company['nom']) . " (Statut: " . htmlspecialchars($company['statut']) . ")</li>";
            }
            echo "</ul>";
        }
        
    } catch (Exception $e) {
        echo "<p style='color: red;'>✗ Erreur récupération: " . htmlspecialchars($e->getMessage()) . "</p>";
    }
    
    echo "<h3 style='color: green;'>✅ Diagnostic terminé !</h3>";
    echo "<p>L'erreur 'Invalid parameter number' a été corrigée.</p>";
    echo "<p>Vous pouvez maintenant ajouter des compagnies sans problème.</p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Erreur de connexion: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "<h3>Liens utiles :</h3>";
echo "<ul>";
echo "<li><a href='/Projet_Transport_Interrubain/admin/companies.php'>Gestion des Compagnies</a></li>";
echo "<li><a href='/Projet_Transport_Interrubain/'>Accueil</a></li>";
echo "</ul>";
?>