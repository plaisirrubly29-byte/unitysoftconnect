<?php
require_once 'includes/db.php';

try {
    // Créer la table des chapitres de cours
    $sql = "CREATE TABLE IF NOT EXISTS course_chapters (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        course_id INTEGER NOT NULL,
        chapter_title TEXT NOT NULL,
        chapter_description TEXT,
        chapter_number INTEGER NOT NULL,
        sort_order INTEGER DEFAULT 0,
        is_active BOOLEAN DEFAULT 1,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
    )";
    $pdo->exec($sql);
    
    echo "Table des chapitres de cours créée avec succès !\n";
    
} catch (PDOException $e) {
    echo "Erreur lors de la création de la table des chapitres : " . $e->getMessage() . "\n";
}
?>