<?php
require_once 'includes/db.php';

try {
    // Create the table for electronic signatures
    $sql = "CREATE TABLE IF NOT EXISTS electronic_signatures (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_type TEXT NOT NULL, -- 'instructor', 'ceo'
        user_id INTEGER, -- reference to users table if applicable
        signature_data TEXT, -- base64 encoded signature image or path
        signature_name TEXT NOT NULL, -- name of the person
        signature_title TEXT, -- title of the person (e.g., Instructor, CEO)
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )";
    $pdo->exec($sql);
    
    // Create the table for certificates
    $sql = "CREATE TABLE IF NOT EXISTS course_certificates (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER NOT NULL,
        course_id INTEGER NOT NULL,
        quiz_score REAL, -- average score from quizzes
        completion_date DATETIME DEFAULT CURRENT_TIMESTAMP,
        certificate_code TEXT UNIQUE NOT NULL, -- unique certificate code
        is_verified BOOLEAN DEFAULT 0,
        file_path TEXT, -- path to the generated certificate file
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
    )";
    $pdo->exec($sql);
    
    // Create the table for course completion tracking
    $sql = "CREATE TABLE IF NOT EXISTS course_completions (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER NOT NULL,
        course_id INTEGER NOT NULL,
        completion_status TEXT DEFAULT 'in_progress', -- 'in_progress', 'completed'
        progress_percentage INTEGER DEFAULT 0,
        completed_at DATETIME,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
    )";
    $pdo->exec($sql);
    
    echo "Tables de certificats créées avec succès !\n";
    
} catch (PDOException $e) {
    echo "Erreur lors de la création des tables de certificats : " . $e->getMessage() . "\n";
}
?>