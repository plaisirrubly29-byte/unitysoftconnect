<?php
session_start();
require_once '../includes/db.php';

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Vérifier si le formulaire a été soumis
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['quiz_id'])) {
    header('Location: user_dashboard.php');
    exit();
}

$quiz_id = (int)$_POST['quiz_id'];

// Vérifier si le quiz existe et est actif
try {
    $stmt = $pdo->prepare("
        SELECT cq.*, c.title as course_title 
        FROM course_quizzes cq 
        JOIN courses c ON cq.course_id = c.id 
        WHERE cq.id = ? AND cq.is_active = 1
    ");
    $stmt->execute([$quiz_id]);
    $quiz = $stmt->fetch();
    
    if (!$quiz) {
        die("Quiz non trouvé ou non actif.");
    }
} catch (Exception $e) {
    die("Erreur lors de la récupération du quiz : " . $e->getMessage());
}

// Vérifier si l'utilisateur est inscrit à ce cours
try {
    $stmt = $pdo->prepare("
        SELECT * FROM course_enrollments 
        WHERE user_id = ? AND course_id = ? AND payment_status = 'completed'
    ");
    $stmt->execute([$user_id, $quiz['course_id']]);
    $enrollment = $stmt->fetch();
    
    if (!$enrollment) {
        die("Vous n'êtes pas inscrit à ce cours.");
    }
} catch (Exception $e) {
    die("Erreur lors de la vérification de l'inscription : " . $e->getMessage());
}

// Vérifier le nombre de tentatives
try {
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as attempt_count FROM quiz_attempts 
        WHERE user_id = ? AND quiz_id = ?
    ");
    $stmt->execute([$user_id, $quiz_id]);
    $attemptCount = $stmt->fetch()['attempt_count'];
    
    if ($attemptCount >= $quiz['max_attempts']) {
        die("Vous avez atteint le nombre maximum de tentatives pour ce quiz.");
    }
} catch (Exception $e) {
    die("Erreur lors de la vérification des tentatives : " . $e->getMessage());
}

// Récupérer les questions du quiz
try {
    $stmt = $pdo->prepare("
        SELECT * FROM quiz_questions 
        WHERE quiz_id = ? 
        ORDER BY sort_order, id
    ");
    $stmt->execute([$quiz_id]);
    $questions = $stmt->fetchAll();
} catch (Exception $e) {
    die("Erreur lors de la récupération des questions : " . $e->getMessage());
}

// Commencer une transaction
$pdo->beginTransaction();

try {
    // Créer une nouvelle tentative
    $stmt = $pdo->prepare("
        INSERT INTO quiz_attempts (user_id, quiz_id, attempt_number, started_at) 
        VALUES (?, ?, ?, datetime('now'))
    ");
    $stmt->execute([$user_id, $quiz_id, $attemptCount + 1]);
    $attempt_id = $pdo->lastInsertId();
    
    $totalScore = 0;
    $maxScore = 0;
    
    // Traiter chaque question
    foreach ($questions as $question) {
        $maxScore += $question['points'];
        $pointsEarned = 0;
        $isCorrect = false;
        $selectedAnswerId = null;
        $userAnswer = null;
        
        if ($question['question_type'] === 'file_upload') {
            // Traitement des questions de type téléchargement de fichier
            $inputName = 'question_' . $question['id'];
            
            if (isset($_FILES[$inputName]) && $_FILES[$inputName]['error'] === UPLOAD_ERR_OK) {
                $fileTmpPath = $_FILES[$inputName]['tmp_name'];
                $fileName = $_FILES[$inputName]['name'];
                $fileSize = $_FILES[$inputName]['size'];
                $fileType = $_FILES[$inputName]['type'];
                $fileNameCmps = explode(".", $fileName);
                $fileExtension = strtolower(end($fileNameCmps));

                // Extensions autorisées
                $allowedExtensions = ['pdf', 'doc', 'docx', 'txt', 'jpg', 'jpeg', 'png', 'gif', 'zip', 'rar'];
                
                // Vérifier l'extension du fichier
                if (in_array($fileExtension, $allowedExtensions)) {
                    // Vérifier la taille du fichier (10 Mo max)
                    if ($fileSize <= 10 * 1024 * 1024) { // 10 Mo = 10 * 1024 * 1024 octets
                        // Créer le répertoire s'il n'existe pas
                        $uploadDir = '../uploads/quiz_files/';
                        if (!is_dir($uploadDir)) {
                            mkdir($uploadDir, 0755, true);
                        }
                        
                        // Générer un nom de fichier unique
                        $newFileName = uniqid() . '_' . $fileName;
                        $destPath = $uploadDir . $newFileName;
                        
                        // Déplacer le fichier uploadé
                        if (move_uploaded_file($fileTmpPath, $destPath)) {
                            // Enregistrer les détails du fichier dans la base de données
                            $stmt = $pdo->prepare("
                                INSERT INTO quiz_file_responses (attempt_id, question_id, file_path, original_filename, file_size) 
                                VALUES (?, ?, ?, ?, ?)
                            ");
                            $stmt->execute([$attempt_id, $question['id'], $destPath, $fileName, $fileSize]);
                            
                            // Pour les fichiers uploadés, on attribue temporairement des points
                            // La notation se fera manuellement par l'enseignant
                            $pointsEarned = $question['points'];
                            $isCorrect = true;
                        } else {
                            // Erreur lors du déplacement du fichier
                            $userAnswer = "Erreur lors de l'upload du fichier";
                        }
                    } else {
                        $userAnswer = "Fichier trop volumineux (max 10 Mo)";
                    }
                } else {
                    $userAnswer = "Type de fichier non autorisé";
                }
            } else {
                // Aucun fichier uploadé
                $userAnswer = "Aucun fichier uploadé";
            }
        } else {
            // Traitement des autres types de questions
            $userResponse = $_POST['question_' . $question['id']] ?? null;
            
            if ($userResponse) {
                if ($question['question_type'] === 'multiple_choice') {
                    // Pour les questions à choix multiples
                    $selectedAnswerId = (int)$userResponse;
                    
                    // Vérifier si la réponse est correcte
                    $stmt = $pdo->prepare("SELECT is_correct FROM quiz_answers WHERE id = ? AND question_id = ?");
                    $stmt->execute([$selectedAnswerId, $question['id']]);
                    $answer = $stmt->fetch();
                    
                    if ($answer && $answer['is_correct']) {
                        $isCorrect = true;
                        $pointsEarned = $question['points'];
                    }
                } elseif ($question['question_type'] === 'true_false') {
                    // Pour les questions vrai/faux
                    $userAnswer = $userResponse;
                    
                    // Vérifier si la réponse est correcte
                    // On va chercher la bonne réponse dans la table quiz_answers
                    $stmt = $pdo->prepare("SELECT is_correct FROM quiz_answers WHERE question_id = ? AND answer_text = ?");
                    $stmt->execute([$question['id'], $userResponse]);
                    $answer = $stmt->fetch();
                    
                    if ($answer && $answer['is_correct']) {
                        $isCorrect = true;
                        $pointsEarned = $question['points'];
                    }
                } elseif ($question['question_type'] === 'short_answer') {
                    // Pour les questions à réponse courte
                    $userAnswer = trim($userResponse);
                    // Pour simplifier, on considère que toute réponse non vide vaut des points
                    // Dans une vraie application, on aurait une logique de comparaison plus complexe
                    if (!empty($userAnswer)) {
                        $isCorrect = true;
                        $pointsEarned = $question['points'];
                    }
                }
            }
        }
        
        // Enregistrer la réponse de l'utilisateur (sauf pour les fichiers uploadés)
        if ($question['question_type'] !== 'file_upload') {
            $stmt = $pdo->prepare("
                INSERT INTO user_quiz_answers (attempt_id, question_id, selected_answer_id, user_answer, is_correct, points_earned) 
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $attempt_id, 
                $question['id'], 
                $selectedAnswerId, 
                $userAnswer, 
                $isCorrect, 
                $pointsEarned
            ]);
        }
        
        $totalScore += $pointsEarned;
    }
    
    // Mettre à jour la tentative avec le score final
    $stmt = $pdo->prepare("
        UPDATE quiz_attempts 
        SET score = ?, max_score = ?, completed_at = datetime('now') 
        WHERE id = ?
    ");
    $stmt->execute([$totalScore, $maxScore, $attempt_id]);
    
    // Valider la transaction
    $pdo->commit();
    
    // Rediriger vers la page de résultats
    header("Location: quiz_results.php?attempt_id=" . $attempt_id);
    exit();
    
} catch (Exception $e) {
    // Annuler la transaction en cas d'erreur
    $pdo->rollback();
    die("Erreur lors du traitement du quiz : " . $e->getMessage());
}
?>