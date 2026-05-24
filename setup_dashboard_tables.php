<?php
// Force MySQL setup if possible
$host = 'localhost';
$dbname = 'unitysoftconnect';
$username = 'root';
$password = '';

echo "Attempting MySQL setup...\n";
try {
    $pdo = new PDO("mysql:host=$host", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `$dbname`");
    
    echo "MySQL Database created/selected.\n";
    
    // Create users table if not exists (from database.sql)
    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) NOT NULL,
        email VARCHAR(100) NOT NULL UNIQUE,
        password VARCHAR(255),
        oauth_provider VARCHAR(20) DEFAULT NULL,
        oauth_uid VARCHAR(255) DEFAULT NULL,
        avatar VARCHAR(255) DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    
    setupTables($pdo, 'mysql');
    
} catch (PDOException $e) {
    echo "MySQL setup failed: " . $e->getMessage() . "\n";
    echo "Falling back to SQLite...\n";
    
    try {
        $db_file = __DIR__ . '/database.sqlite';
        $pdo = new PDO("sqlite:$db_file");
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        $pdo->exec("CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username TEXT NOT NULL,
            email TEXT NOT NULL UNIQUE,
            password TEXT,
            oauth_provider TEXT DEFAULT NULL,
            oauth_uid TEXT DEFAULT NULL,
            avatar TEXT DEFAULT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");
        
        setupTables($pdo, 'sqlite');
        
    } catch (PDOException $e2) {
        die("SQLite setup failed: " . $e2->getMessage());
    }
}

function setupTables($pdo, $driver) {
    echo "Setting up tables for $driver...\n";
    
    // Projects
    $query = $driver === 'sqlite' ? 
        "CREATE TABLE IF NOT EXISTS projects (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            name TEXT NOT NULL,
            status TEXT DEFAULT 'En cours',
            tasks_total INTEGER DEFAULT 0,
            tasks_done INTEGER DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        )" :
        "CREATE TABLE IF NOT EXISTS projects (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            name VARCHAR(255) NOT NULL,
            status VARCHAR(50) DEFAULT 'En cours',
            tasks_total INT DEFAULT 0,
            tasks_done INT DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        )";
    $pdo->exec($query);

    // Tasks
    $query = $driver === 'sqlite' ?
        "CREATE TABLE IF NOT EXISTS tasks (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            title TEXT NOT NULL,
            due_date DATE,
            priority TEXT DEFAULT 'Moyenne',
            is_done INTEGER DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        )" :
        "CREATE TABLE IF NOT EXISTS tasks (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            title VARCHAR(255) NOT NULL,
            due_date DATE,
            priority VARCHAR(20) DEFAULT 'Moyenne',
            is_done TINYINT(1) DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        )";
    $pdo->exec($query);

    // Notifications
    $query = $driver === 'sqlite' ?
        "CREATE TABLE IF NOT EXISTS notifications (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            text TEXT NOT NULL,
            is_read INTEGER DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        )" :
        "CREATE TABLE IF NOT EXISTS notifications (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            text TEXT NOT NULL,
            is_read TINYINT(1) DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        )";
    $pdo->exec($query);

    // Messages
    $query = $driver === 'sqlite' ?
        "CREATE TABLE IF NOT EXISTS messages (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            sender_name TEXT NOT NULL,
            content TEXT NOT NULL,
            received_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        )" :
        "CREATE TABLE IF NOT EXISTS messages (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            sender_name VARCHAR(100) NOT NULL,
            content TEXT NOT NULL,
            received_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        )";
    $pdo->exec($query);

    // Enrollments & Courses
    if ($driver === 'sqlite') {
        $pdo->exec("CREATE TABLE IF NOT EXISTS courses (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            title TEXT NOT NULL,
            category TEXT NOT NULL,
            price_htg INTEGER NOT NULL,
            level TEXT NOT NULL,
            image_url TEXT NOT NULL,
            popular INTEGER DEFAULT 0,
            description TEXT NOT NULL,
            instructor TEXT NOT NULL DEFAULT 'Instructeur',
            duration TEXT NOT NULL DEFAULT 'N/A',
            language TEXT NOT NULL DEFAULT 'Français',
            certificate INTEGER DEFAULT 0,
            curriculum TEXT
        )");
        $pdo->exec("CREATE TABLE IF NOT EXISTS enrollments (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            course_id INTEGER NOT NULL,
            status TEXT DEFAULT 'pending',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");
    } else {
        $pdo->exec("CREATE TABLE IF NOT EXISTS courses (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(255) NOT NULL,
            category VARCHAR(100) NOT NULL,
            price_htg INT NOT NULL,
            level VARCHAR(50) NOT NULL,
            image_url VARCHAR(255) NOT NULL,
            popular TINYINT(1) DEFAULT 0,
            description TEXT NOT NULL,
            instructor VARCHAR(100) NOT NULL DEFAULT 'Instructeur',
            duration VARCHAR(50) NOT NULL DEFAULT 'N/A',
            language VARCHAR(50) NOT NULL DEFAULT 'Français',
            certificate TINYINT(1) DEFAULT 0,
            curriculum TEXT
        )");
        $pdo->exec("CREATE TABLE IF NOT EXISTS enrollments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            course_id INT NOT NULL,
            status VARCHAR(20) DEFAULT 'pending',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");
    }

    // Add progress column to enrollments
    try {
        $pdo->exec("ALTER TABLE enrollments ADD COLUMN progress INT DEFAULT 0");
    } catch (Exception $e) {
        // Ignore if exists
    }

    echo "Tables setup complete for $driver.\n";
}
?>
