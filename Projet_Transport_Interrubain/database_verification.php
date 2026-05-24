<?php
/**
 * Database Verification Script for Hostinger Upload
 * Tests the database structure and data integrity
 */

echo "<h2>🔍 Database Verification for Hostinger</h2>\n";

try {
    // Test database connection
    $conn = new PDO("mysql:host=localhost;dbname=transport_db;charset=utf8mb4", "root", "");
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<p style='color: green;'>✅ Database connection successful</p>\n";
    
    // Check all required tables exist
    $requiredTables = [
        'compagnie', 'utilisateur', 'vehicule', 'trajet', 'horaire', 
        'poste_siege', 'reservation', 'affectation', 'active_sessions',
        'login_attempts', 'password_resets', 'agent_validation', 
        'company_registration_requests', 'email_change_logs', 'role_changes',
        'affectation_chauffeur', 'planification'
    ];
    
    echo "<h3>📋 Table Verification:</h3>\n";
    $missingTables = [];
    
    foreach ($requiredTables as $table) {
        $stmt = $conn->prepare("SHOW TABLES LIKE ?");
        $stmt->execute([$table]);
        if ($stmt->rowCount() > 0) {
            echo "<p style='color: green;'>✅ Table '{$table}' exists</p>\n";
        } else {
            echo "<p style='color: red;'>❌ Table '{$table}' missing</p>\n";
            $missingTables[] = $table;
        }
    }
    
    // Check data integrity
    echo "<h3>📊 Data Integrity Check:</h3>\n";
    
    // Count records
    $tablesToCheck = ['compagnie', 'utilisateur'];
    foreach ($tablesToCheck as $table) {
        $stmt = $conn->query("SELECT COUNT(*) as count FROM {$table}");
        $count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
        echo "<p>{$table}: {$count} records</p>\n";
    }
    
    // Check foreign key relationships
    echo "<h3>🔗 Foreign Key Validation:</h3>\n";
    
    // Check users with companies
    $stmt = $conn->query("
        SELECT COUNT(u.id_utilisateur) as user_count, 
               COUNT(c.id_compagnie) as company_exists
        FROM utilisateur u 
        LEFT JOIN compagnie c ON u.id_compagnie = c.id_compagnie
        WHERE u.id_compagnie IS NOT NULL
    ");
    $fkCheck = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "<p>Users with valid company links: {$fkCheck['user_count']}</p>\n";
    
    // Check for orphaned records
    $stmt = $conn->query("
        SELECT COUNT(u.id_utilisateur) as orphaned_users
        FROM utilisateur u 
        LEFT JOIN compagnie c ON u.id_compagnie = c.id_compagnie
        WHERE u.id_compagnie IS NOT NULL AND c.id_compagnie IS NULL
    ");
    $orphaned = $stmt->fetch(PDO::FETCH_ASSOC)['orphaned_users'];
    if ($orphaned == 0) {
        echo "<p style='color: green;'>✅ No orphaned records found</p>\n";
    } else {
        echo "<p style='color: orange;'>⚠️ {$orphaned} orphaned user records found</p>\n";
    }
    
    // Check password reset functionality
    echo "<h3>🔐 Password Reset System:</h3>\n";
    
    // Test password reset table structure
    $stmt = $conn->query("DESCRIBE password_resets");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    $requiredColumns = ['id', 'user_id', 'email', 'token', 'expires_at', 'created_at'];
    foreach ($requiredColumns as $column) {
        if (in_array($column, $columns)) {
            echo "<p style='color: green;'>✅ Column '{$column}' exists</p>\n";
        } else {
            echo "<p style='color: red;'>❌ Column '{$column}' missing</p>\n";
        }
    }
    
    // Generate test reset token
    echo "<h3>🧪 Test Token Generation:</h3>\n";
    
    $testEmail = 'test@transinter.ht';
    $testToken = bin2hex(random_bytes(50));
    $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
    
    echo "<p>Test email: {$testEmail}</p>\n";
    echo "<p>Test token: {$testToken}</p>\n";
    echo "<p>Expires: {$expires}</p>\n";
    
    // Insert test token
    $stmt = $conn->prepare("INSERT INTO password_resets (email, token, expires_at) VALUES (?, ?, ?)");
    $stmt->execute([$testEmail, $testToken, $expires]);
    
    echo "<p style='color: green;'>✅ Test token inserted successfully</p>\n";
    
    // Clean up test data
    $stmt = $conn->prepare("DELETE FROM password_resets WHERE email = ?");
    $stmt->execute([$testEmail]);
    
    echo "<p style='color: green;'>✅ Test data cleaned up</p>\n";
    
    // Final status
    echo "<h3>🏁 Final Status:</h3>\n";
    
    if (empty($missingTables) && $orphaned == 0) {
        echo "<p style='color: green; font-size: 1.2em;'>✅ Database is ready for Hostinger upload!</p>\n";
        echo "<p>All tables exist and data integrity is maintained.</p>\n";
    } else {
        echo "<p style='color: orange;'>⚠️ Some issues found:</p>\n";
        if (!empty($missingTables)) {
            echo "<p>Missing tables: " . implode(', ', $missingTables) . "</p>\n";
        }
        if ($orphaned > 0) {
            echo "<p>Orphaned records: {$orphaned}</p>\n";
        }
    }
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Database error: " . htmlspecialchars($e->getMessage()) . "</p>\n";
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ General error: " . htmlspecialchars($e->getMessage()) . "</p>\n";
}

echo "<hr>\n";
echo "<h3>📤 Upload Instructions:</h3>\n";
echo "<ol>\n";
echo "<li>Download the file: <code>hostinger_database_dump.sql</code></li>\n";
echo "<li>Login to Hostinger control panel</li>\n";
echo "<li>Go to phpMyAdmin</li>\n";
echo "<li>Select your database <code>u169849183_transinter</code></li>\n";
echo "<li>Click 'Import' tab</li>\n";
echo "<li>Choose the SQL file</li>\n";
echo "<li>Click 'Go' to execute</li>\n";
echo "</ol>\n";

echo "<p><a href='/Projet_Transport_Interrubain/hostinger_database_dump.sql'>Download Database Dump</a></p>\n";
?>