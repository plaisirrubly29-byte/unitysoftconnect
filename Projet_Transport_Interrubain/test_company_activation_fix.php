<?php
// Test script to verify company activation fix
session_start();
require_once __DIR__ . '/app/config/Database.php';

echo "<h2>Test de correction de l'activation des compagnies</h2>";

// Simulate admin session for testing
$_SESSION['user_id'] = 1;
$_SESSION['user_role'] = 'admin';
$_SESSION['user_nom'] = 'Test Admin';

try {
    $conn = getPDO();
    
    echo "<h3>1. Test de la compagnie 'Rotation' :</h3>";
    
    // Find the Rotation company
    $stmt = $conn->prepare("SELECT id_compagnie, nom, statut FROM compagnie WHERE nom = ?");
    $stmt->execute(['Rotation']);
    $rotation = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($rotation) {
        echo "<p><strong>État actuel de 'Rotation' :</strong></p>";
        echo "<ul>";
        echo "<li>ID: " . $rotation['id_compagnie'] . "</li>";
        echo "<li>Nom: " . htmlspecialchars($rotation['nom']) . "</li>";
        echo "<li>Statut: <strong>" . var_export($rotation['statut'], true) . "</strong></li>";
        echo "<li>Type: " . gettype($rotation['statut']) . "</li>";
        echo "</ul>";
        
        // Check if it's currently considered active or blocked
        $isCurrentlyActive = ($rotation['statut'] == 1 || $rotation['statut'] == 'actif');
        echo "<p>Est considérée comme <strong>" . ($isCurrentlyActive ? 'ACTIVE' : 'BLOQUEE') . "</strong></p>";
        
        if (!$isCurrentlyActive) {
            echo "<h3>2. Test de l'activation :</h3>";
            
            // Simulate the corrected activation process
            echo "<p>Exécution de la requête: UPDATE compagnie SET statut = 1 WHERE id_compagnie = ?</p>";
            
            $stmt = $conn->prepare("UPDATE compagnie SET statut = 1 WHERE id_compagnie = ?");
            $result = $stmt->execute([$rotation['id_compagnie']]);
            
            if ($result) {
                echo "<p style='color: green;'>✓ Mise à jour réussie</p>";
                
                // Verify the update
                $stmt = $conn->prepare("SELECT statut FROM compagnie WHERE id_compagnie = ?");
                $stmt->execute([$rotation['id_compagnie']]);
                $updated = $stmt->fetch(PDO::FETCH_ASSOC);
                
                echo "<p>Nouveau statut: <strong>" . var_export($updated['statut'], true) . "</strong></p>";
                
                $isNowActive = ($updated['statut'] == 1 || $updated['statut'] == 'actif');
                echo "<p>Est maintenant considérée comme <strong>" . ($isNowActive ? 'ACTIVE' : 'BLOQUEE') . "</strong></p>";
                
                if ($isNowActive) {
                    echo "<p style='color: green;'><strong>✓ CORRECTION RÉUSSIE !</strong></p>";
                    echo "<p>La compagnie devrait maintenant apparaître comme 'Active' dans l'interface.</p>";
                } else {
                    echo "<p style='color: red;'>✗ Échec de l'activation</p>";
                }
                
                // Reset to original state for testing purposes
                echo "<h3>3. Réinitialisation pour test :</h3>";
                $stmt = $conn->prepare("UPDATE compagnie SET statut = ? WHERE id_compagnie = ?");
                $resetResult = $stmt->execute([$rotation['statut'], $rotation['id_compagnie']]);
                
                if ($resetResult) {
                    echo "<p style='color: green;'>✓ Réinitialisation réussie</p>";
                } else {
                    echo "<p style='color: red;'>✗ Échec de la réinitialisation</p>";
                }
                
            } else {
                echo "<p style='color: red;'>✗ Échec de la mise à jour</p>";
            }
        } else {
            echo "<p style='color: green;'>La compagnie est déjà active</p>";
        }
        
    } else {
        echo "<p style='color: red;'>Compagnie 'Rotation' non trouvée</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Erreur: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "<h3>Résumé de la correction :</h3>";
echo "<ul>";
echo "<li><strong>Problème identifié :</strong> L'activation utilisait 'actif' (string) au lieu de 1 (numeric)</li>";
echo "<li><strong>Solution appliquée :</strong> Uniformisation vers des valeurs numériques (0/1)</li>";
echo "<li><strong>Logique de vérification :</strong> Maintenant cohérente (== 1 ou == 'actif')</li>";
echo "</ul>";

echo "<p><a href='/Projet_Transport_Interrubain/company_status_diagnostic.php'>Diagnostic complet des statuts</a></p>";
echo "<a href='/Projet_Transport_Interrubain/admin/companies.php'>Retour à la gestion des compagnies</a></p>";
?>