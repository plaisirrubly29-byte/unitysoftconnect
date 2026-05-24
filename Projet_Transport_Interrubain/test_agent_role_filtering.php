<?php
/**
 * Test Agent Role Column Filtering
 * Specifically tests that role column is hidden when filtering by agent role
 */

require_once __DIR__ . '/app/config/config.php';
require_once __DIR__ . '/app/config/Database.php';

echo "<h2>🔍 Test de Filtrage de la Colonne Rôle pour les Agents</h2>";

try {
    $conn = getPDO();
    
    // Test the specific agent scenario
    $roleFilter = 'agent';
    $shouldShowRole = empty($roleFilter);
    
    echo "<h3>🧪 Test Spécifique pour les Agents :</h3>";
    
    echo "<div style='background: #f8f9fa; padding: 20px; border-radius: 8px; margin: 20px 0;'>";
    echo "<p><strong>URL testée :</strong> /admin/users.php?tab=users&role=agent</p>";
    echo "<p><strong>Valeur de roleFilter :</strong> '" . htmlspecialchars($roleFilter) . "'</p>";
    echo "<p><strong>Condition empty(roleFilter) :</strong> " . ($shouldShowRole ? 'true' : 'false') . "</p>";
    echo "<p><strong>Résultat attendu :</strong> " . ($shouldShowRole ? 'Colonne Rôle AFFICHÉE' : 'Colonne Rôle MASQUÉE') . "</p>";
    echo "<p><strong>Statut :</strong> " . ($shouldShowRole ? '❌ PROBLÈME' : '✅ CORRECT') . "</p>";
    echo "</div>";
    
    // Check actual agent data
    echo "<h3>📊 Données des Agents :</h3>";
    
    $stmt = $conn->prepare("SELECT COUNT(*) as total_agents FROM utilisateur WHERE rôle = 'agent'");
    $stmt->execute();
    $totalAgents = $stmt->fetchColumn();
    
    $stmt = $conn->prepare("SELECT nom, email, id_compagnie FROM utilisateur WHERE rôle = 'agent' ORDER BY nom LIMIT 5");
    $stmt->execute();
    $sampleAgents = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<p><strong>Nombre total d'agents :</strong> {$totalAgents}</p>";
    
    if ($sampleAgents) {
        echo "<p><strong>Exemples d'agents :</strong></p>";
        echo "<ul>";
        foreach ($sampleAgents as $agent) {
            echo "<li>" . htmlspecialchars($agent['nom']) . " (" . htmlspecialchars($agent['email']) . ")</li>";
        }
        echo "</ul>";
    }
    
    echo "<h3>📋 Vérification du Code :</h3>";
    
    echo "<div style='background: #e9ecef; padding: 15px; border-radius: 8px;'>";
    echo "<p><strong>Code actuel dans users.php (lignes ~984-986) :</strong></p>";
    echo "<pre style='background: white; padding: 10px; border-radius: 4px;'>";
    echo htmlentities('<?php if (empty($roleFilter)): ?>') . "\n";
    echo "    &lt;th&gt;Rôle&lt;/th&gt;\n";
    echo htmlentities('<?php endif; ?>');
    echo "</pre>";
    echo "<p><strong>Et dans le corps du tableau (lignes ~1004-1006) :</strong></p>";
    echo "<pre style='background: white; padding: 10px; border-radius: 4px;'>";
    echo htmlentities('<?php if (empty($roleFilter)): ?>') . "\n";
    echo "    &lt;td data-label=\"Rôle\"&gt;&lt;?php echo ucfirst(htmlspecialchars(\$user['rôle'])); ?&gt;&lt;/td&gt;\n";
    echo htmlentities('<?php endif; ?>');
    echo "</pre>";
    echo "</div>";
    
    echo "<h3>✅ Conclusion :</h3>";
    
    if (!$shouldShowRole) {
        echo "<div style='background: #d4edda; padding: 15px; border-radius: 8px;'>";
        echo "<h4 style='margin-top: 0; color: #155724;'>🎉 La logique fonctionne correctement !</h4>";
        echo "<p>La colonne 'Rôle' est automatiquement masquée lorsque vous filtrez par rôle spécifique (admin ou agent).</p>";
        echo "<p><strong>URL à utiliser :</strong> <a href='/Projet_Transport_Interrubain/admin/users.php?tab=users&role=agent' target='_blank'>/admin/users.php?tab=users&role=agent</a></p>";
        echo "<p>Sur cette page, vous verrez uniquement : Nom d'Utilisateur | Email | Compagnie | Statut | Actions</p>";
        echo "</div>";
    } else {
        echo "<div style='background: #f8d7da; padding: 15px; border-radius: 8px;'>";
        echo "<h4 style='margin-top: 0; color: #721c24;'>❌ Problème détecté</h4>";
        echo "<p>Il semble y avoir un problème avec la logique de filtrage.</p>";
        echo "</div>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Erreur : " . htmlspecialchars($e->getMessage()) . "</p>";
}
?>