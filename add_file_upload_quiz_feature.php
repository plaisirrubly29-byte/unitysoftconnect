<?php
require_once 'includes/db.php';

try {
    // Créer la table pour stocker les réponses de type fichier
    $sql = "CREATE TABLE IF NOT EXISTS quiz_file_responses (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        attempt_id INTEGER NOT NULL,
        question_id INTEGER NOT NULL,
        file_path TEXT NOT NULL,
        original_filename TEXT NOT NULL,
        file_size INTEGER,
        upload_date DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (attempt_id) REFERENCES quiz_attempts(id) ON DELETE CASCADE,
        FOREIGN KEY (question_id) REFERENCES quiz_questions(id) ON DELETE CASCADE
    )";
    $pdo->exec($sql);
    
    echo "Table quiz_file_responses créée avec succès !\n";
    
    // Créer un index sur les colonnes importantes
    $sql = "CREATE INDEX IF NOT EXISTS idx_quiz_file_responses_attempt ON quiz_file_responses(attempt_id)";
    $pdo->exec($sql);
    
    $sql = "CREATE INDEX IF NOT EXISTS idx_quiz_file_responses_question ON quiz_file_responses(question_id)";
    $pdo->exec($sql);
    
    echo "Index créés avec succès !\n";
    
} catch (PDOException $e) {
    echo "Erreur lors de la création de la table : " . $e->getMessage() . "\n";
}

// Mettre à jour le type de question pour inclure le type 'file_upload'
try {
    // On n'a pas besoin de modifier la structure de la base de données pour cela
    // Le type de question est stocké comme une chaîne de caractères dans la colonne question_type
    echo "Le type de question 'file_upload' peut être ajouté directement dans l'interface.\n";
} catch (PDOException $e) {
    echo "Erreur lors de la mise à jour du type de question : " . $e->getMessage() . "\n";
}
?>