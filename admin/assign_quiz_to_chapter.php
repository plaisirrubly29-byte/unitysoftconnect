<?php
require_once 'admin_auth.php';
require_once 'db_admin.php';

// Traitement de l'assignation d'un quiz à un chapitre
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assign_quiz'])) {
    $quiz_id = (int)($_POST['quiz_id'] ?? 0);
    $chapter_id = (int)($_POST['chapter_id'] ?? 0);
    
    if ($quiz_id > 0 && $chapter_id > 0) {
        try {
            // Vérifier que le quiz appartient bien au cours du chapitre
            $stmt = $pdo->prepare("
                SELECT cq.course_id, c.id as chapter_course_id 
                FROM course_quizzes cq 
                JOIN course_chapters c ON c.id = ? 
                WHERE cq.id = ?
            ");
            $stmt->execute([$chapter_id, $quiz_id]);
            $result = $stmt->fetch();
            
            if ($result && $result['course_id'] == $result['chapter_course_id']) {
                // Mettre à jour le quiz pour le lier au chapitre
                $stmt = $pdo->prepare("UPDATE course_quizzes SET chapter_id = ? WHERE id = ?");
                $result = $stmt->execute([$chapter_id, $quiz_id]);
                
                if ($result) {
                    $message = "Quiz assigné au chapitre avec succès.";
                    $redirect_url = "manage_chapter_quizzes.php?chapter_id=" . $chapter_id;
                    header("Location: $redirect_url");
                    exit();
                } else {
                    $error = "Erreur lors de l'assignation du quiz.";
                }
            } else {
                $error = "Le quiz sélectionné n'appartient pas au cours de ce chapitre.";
            }
        } catch (Exception $e) {
            $error = "Erreur lors de l'assignation du quiz : " . $e->getMessage();
        }
    } else {
        $error = "Paramètres invalides pour l'assignation du quiz.";
    }
} else {
    // Rediriger si ce n'est pas une requête POST avec assign_quiz
    header("Location: manage_courses.php");
    exit();
}
?>