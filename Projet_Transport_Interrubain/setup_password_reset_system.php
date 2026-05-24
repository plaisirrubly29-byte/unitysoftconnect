<?php
/**
 * Database migration script for password reset functionality
 * Creates the password_resets table if it doesn't exist
 */

require_once __DIR__ . '/app/config/Database.php';

try {
    $conn = getPDO();
    
    // Check if table exists
    $stmt = $conn->query("SHOW TABLES LIKE 'password_resets'");
    if ($stmt->rowCount() == 0) {
        echo "Creating password_resets table...\n";
        
        // Create table
        $sql = "
        CREATE TABLE `password_resets` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `user_id` INT NULL,
            `email` VARCHAR(255) NOT NULL,
            `token` VARCHAR(100) NOT NULL UNIQUE,
            `expires_at` DATETIME NOT NULL,
            `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
            `used_at` DATETIME NULL,
            INDEX `idx_email` (`email`),
            INDEX `idx_token` (`token`),
            INDEX `idx_expires` (`expires_at`),
            FOREIGN KEY (`user_id`) REFERENCES `utilisateur`(`id_utilisateur`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ";
        
        $conn->exec($sql);
        echo "✅ password_resets table created successfully!\n";
    } else {
        echo "✅ password_resets table already exists.\n";
    }
    
    // Check if first_login_required column exists in utilisateur table
    $stmt = $conn->query("SHOW COLUMNS FROM `utilisateur` LIKE 'first_login_required'");
    if ($stmt->rowCount() == 0) {
        echo "Adding first_login_required column...\n";
        
        $sql = "ALTER TABLE `utilisateur` ADD COLUMN `first_login_required` TINYINT(1) DEFAULT 1";
        $conn->exec($sql);
        echo "✅ first_login_required column added successfully!\n";
    } else {
        echo "✅ first_login_required column already exists.\n";
    }
    
    echo "\n🎉 All required database structures are in place!\n";
    echo "The password reset email system is now ready to use.\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    exit(1);
}
?>