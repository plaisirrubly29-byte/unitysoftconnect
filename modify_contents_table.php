<?php
require_once 'includes/db.php';

try {
    // Ajouter la colonne chapter_id à la table course_contents
    $sql = "ALTER TABLE course_contents ADD COLUMN chapter_id INTEGER REFERENCES course_chapters(id) ON DELETE CASCADE";
    $pdo->exec($sql);
    
    echo "Colonne chapter_id ajoutée à la table course_contents avec succès !\n";
    
} catch (PDOException $e) {
    // Si la colonne existe déjà, continuer
    if (strpos($e->getMessage(), 'duplicate column name') !== false) {
        echo "La colonne chapter_id existe déjà dans la table course_contents.\n";
    } else {
        echo "Erreur lors de l'ajout de la colonne chapter_id : " . $e->getMessage() . "\n";
    }
}

try {
    // Créer un index sur la colonne chapter_id pour améliorer les performances
    $sql = "CREATE INDEX IF NOT EXISTS idx_course_contents_chapter_id ON course_contents(chapter_id)";
    $pdo->exec($sql);
    
    echo "Index sur chapter_id créé avec succès !\n";
    
} catch (PDOException $e) {
    echo "Erreur lors de la création de l'index : " . $e->getMessage() . "\n";
}
?>