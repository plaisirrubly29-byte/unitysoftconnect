<?php
require_once 'includes/db.php';

try {
    // Créer la table des quiz
    $sql = "CREATE TABLE IF NOT EXISTS course_quizzes (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        course_id INTEGER NOT NULL,
        title TEXT NOT NULL,
        description TEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        is_active BOOLEAN DEFAULT 1,
        max_attempts INTEGER DEFAULT 1,
        time_limit INTEGER, -- en minutes
        FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
    )";
    $pdo->exec($sql);
    
    // Créer la table des questions
    $sql = "CREATE TABLE IF NOT EXISTS quiz_questions (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        quiz_id INTEGER NOT NULL,
        question_text TEXT NOT NULL,
        question_type TEXT NOT NULL DEFAULT 'multiple_choice', -- multiple_choice, true_false, short_answer
        points INTEGER DEFAULT 1,
        sort_order INTEGER DEFAULT 0,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (quiz_id) REFERENCES course_quizzes(id) ON DELETE CASCADE
    )";
    $pdo->exec($sql);
    
    // Créer la table des réponses
    $sql = "CREATE TABLE IF NOT EXISTS quiz_answers (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        question_id INTEGER NOT NULL,
        answer_text TEXT NOT NULL,
        is_correct BOOLEAN DEFAULT 0,
        explanation TEXT,
        sort_order INTEGER DEFAULT 0,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (question_id) REFERENCES quiz_questions(id) ON DELETE CASCADE
    )";
    $pdo->exec($sql);
    
    // Créer la table des tentatives d'utilisateurs
    $sql = "CREATE TABLE IF NOT EXISTS quiz_attempts (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER NOT NULL,
        quiz_id INTEGER NOT NULL,
        attempt_number INTEGER DEFAULT 1,
        score REAL,
        max_score REAL,
        completed_at DATETIME,
        started_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (quiz_id) REFERENCES course_quizzes(id) ON DELETE CASCADE
    )";
    $pdo->exec($sql);
    
    // Créer la table des réponses des utilisateurs
    $sql = "CREATE TABLE IF NOT EXISTS user_quiz_answers (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        attempt_id INTEGER NOT NULL,
        question_id INTEGER NOT NULL,
        selected_answer_id INTEGER, -- pour les questions à choix multiples
        user_answer TEXT, -- pour les questions à réponse courte
        is_correct BOOLEAN,
        points_earned REAL,
        FOREIGN KEY (attempt_id) REFERENCES quiz_attempts(id) ON DELETE CASCADE,
        FOREIGN KEY (question_id) REFERENCES quiz_questions(id) ON DELETE CASCADE,
        FOREIGN KEY (selected_answer_id) REFERENCES quiz_answers(id) ON DELETE SET NULL
    )";
    $pdo->exec($sql);
    
    echo "Tables de quiz créées avec succès !\n";
    
} catch (PDOException $e) {
    echo "Erreur lors de la création des tables de quiz : " . $e->getMessage() . "\n";
}
?>