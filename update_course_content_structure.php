<?php
/**
 * Script pour mettre à jour la base de données avec les nouvelles tables pour les contenus de cours
 */

require_once 'includes/db.php';

echo "Mise à jour de la base de données pour les contenus de cours...\n";

try {
    // Créer la table course_contents pour stocker les contenus détaillés des cours
    $query = "CREATE TABLE IF NOT EXISTS course_contents (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        course_id INTEGER NOT NULL,
        chapter_title TEXT NOT NULL,
        chapter_number INTEGER NOT NULL,
        content_type TEXT NOT NULL, -- 'video', 'text', 'image', 'script', 'link'
        content TEXT, -- URL pour video/image/link, texte pour text/script
        description TEXT,
        sort_order INTEGER DEFAULT 0,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
    )";
    $pdo->exec($query);
    
    echo "✅ Table 'course_contents' créée avec succès\n";
    
    // Créer la table course_comments pour les commentaires sur les cours
    $query = "CREATE TABLE IF NOT EXISTS course_comments (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        course_id INTEGER NOT NULL,
        user_id INTEGER,
        author_name TEXT,
        author_email TEXT,
        comment TEXT NOT NULL,
        rating INTEGER DEFAULT 0, -- Note de 1 à 5
        approved INTEGER DEFAULT 0, -- 0 = en attente, 1 = approuvé
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
    )";
    $pdo->exec($query);
    
    echo "✅ Table 'course_comments' créée avec succès\n";
    
    // Ajouter une colonne 'thumbnail_url' à la table courses si elle n'existe pas
    try {
        $query = "ALTER TABLE courses ADD COLUMN thumbnail_url TEXT";
        $pdo->exec($query);
        echo "✅ Colonne 'thumbnail_url' ajoutée à la table 'courses'\n";
    } catch (Exception $e) {
        // La colonne existe probablement déjà
        echo "ℹ️  Colonne 'thumbnail_url' existe déjà dans la table 'courses'\n";
    }
    
    // Ajouter une colonne 'requirements' à la table courses si elle n'existe pas
    try {
        $query = "ALTER TABLE courses ADD COLUMN requirements TEXT";
        $pdo->exec($query);
        echo "✅ Colonne 'requirements' ajoutée à la table 'courses'\n";
    } catch (Exception $e) {
        // La colonne existe probablement déjà
        echo "ℹ️  Colonne 'requirements' existe déjà dans la table 'courses'\n";
    }
    
    // Ajouter une colonne 'learning_outcomes' à la table courses si elle n'existe pas
    try {
        $query = "ALTER TABLE courses ADD COLUMN learning_outcomes TEXT";
        $pdo->exec($query);
        echo "✅ Colonne 'learning_outcomes' ajoutée à la table 'courses'\n";
    } catch (Exception $e) {
        // La colonne existe probablement déjà
        echo "ℹ️  Colonne 'learning_outcomes' existe déjà dans la table 'courses'\n";
    }
    
    echo "✅ Base de données mise à jour avec succès !\n";
    
} catch (Exception $e) {
    echo "❌ Erreur lors de la mise à jour : " . $e->getMessage() . "\n";
}
?>