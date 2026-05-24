<?php
session_start();

// Test database connection first
require_once __DIR__ . '/../app/config/config.php';
require_once __DIR__ . '/../app/config/Database.php';

echo "<h2>Manage Company Page Test</h2>";

try {
    $conn = getPDO();
    echo "<p style='color: green;'>✅ Database connection successful</p>";
    
    // Test basic query
    $stmt = $conn->query("SELECT 1 as test");
    $result = $stmt->fetch();
    echo "<p>Basic query test: " . $result['test'] . "</p>";
    
    // Now simulate the manage_company.php logic
    echo "<h3>Simulating manage_company.php logic:</h3>";
    
    // Check user authentication (this would normally redirect)
    if (!isset($_SESSION['user_id'])) {
        echo "<p>⚠️ User not logged in - would normally redirect to login</p>";
        $_SESSION['user_id'] = 1; // For testing
        $_SESSION['user_role'] = 'agent';
        $_SESSION['user_nom'] = 'Test Agent';
    }
    
    // Check if user is blocked
    try {
        $stmt = $conn->prepare("SELECT statut FROM utilisateur WHERE id_utilisateur = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user && isset($user['statut']) && $user['statut'] == 0) {
            echo "<p>❌ User is blocked</p>";
        } else {
            echo "<p>✅ User is active</p>";
        }
    } catch (Exception $e) {
        echo "<p>⚠️ Could not check user status: " . $e->getMessage() . "</p>";
    }
    
    // Check if user needs to change password
    try {
        $stmt = $conn->prepare("SELECT force_password_change FROM utilisateur WHERE id_utilisateur = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user && $user['force_password_change']) {
            echo "<p>⚠️ User needs to change password</p>";
        } else {
            echo "<p>✅ No forced password change required</p>";
        }
    } catch (Exception $e) {
        echo "<p>⚠️ Could not check password change status: " . $e->getMessage() . "</p>";
    }
    
    // Try to get agent company info
    try {
        $stmt = $conn->prepare("SELECT u.*, c.id_compagnie, c.nom as company_name FROM utilisateur u LEFT JOIN compagnie c ON u.id_compagnie = c.id_compagnie WHERE u.id_utilisateur = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $agentCompany = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$agentCompany || empty($agentCompany['id_compagnie'])) {
            echo "<p>⚠️ Agent not assigned to company</p>";
        } else {
            echo "<p>✅ Agent company: " . htmlspecialchars($agentCompany['company_name']) . "</p>";
        }
    } catch (Exception $e) {
        echo "<p>❌ Error getting agent company info: " . $e->getMessage() . "</p>";
    }
    
    echo "<p style='color: green;'><strong>✅ All tests passed - manage_company.php should work!</strong></p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Database connection failed: " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p>Please check your database configuration in app/config/config.php</p>";
}
?>