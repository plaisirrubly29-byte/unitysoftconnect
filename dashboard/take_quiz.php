<?php
session_start();
require_once '../includes/db.php';

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Récupérer l'ID du quiz depuis l'URL
$quiz_id = isset($_GET['quiz_id']) ? (int)$_GET['quiz_id'] : 0;

if ($quiz_id <= 0) {
    header('Location: user_dashboard.php');
    exit();
}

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
    
    if (empty($questions)) {
        die("Ce quiz ne contient aucune question.");
    }
} catch (Exception $e) {
    die("Erreur lors de la récupération des questions : " . $e->getMessage());
}

// Récupérer les réponses possibles pour chaque question
$questionAnswers = [];
foreach ($questions as $question) {
    if ($question['question_type'] === 'multiple_choice') {
        try {
            $stmt = $pdo->prepare("
                SELECT * FROM quiz_answers 
                WHERE question_id = ? 
                ORDER BY sort_order, id
            ");
            $stmt->execute([$question['id']]);
            $questionAnswers[$question['id']] = $stmt->fetchAll();
        } catch (Exception $e) {
            die("Erreur lors de la récupération des réponses : " . $e->getMessage());
        }
    }
}

$page_title = 'Passer le Quiz - ' . $quiz['title'] . ' | UnitySoftConnect';
$path_prefix = '../';
include '../includes/header.php';
?>

<div class="container py-4">
    <div class="row">
        <div class="col-12">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="user_dashboard.php">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="course_detail.php?course_id=<?php echo $quiz['course_id']; ?>"><?php echo htmlspecialchars($quiz['course_title']); ?></a></li>
                    <li class="breadcrumb-item"><a href="course_quizzes.php?course_id=<?php echo $quiz['course_id']; ?>">Quiz</a></li>
                    <li class="breadcrumb-item active" aria-current="page"><?php echo htmlspecialchars($quiz['title']); ?></li>
                </ol>
            </nav>
            
            <div class="card mb-4">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h1 class="h3"><?php echo htmlspecialchars($quiz['title']); ?></h1>
                        <span class="badge bg-info">Tentative <?php echo $attemptCount + 1; ?>/<?php echo $quiz['max_attempts']; ?></span>
                    </div>
                    
                    <p class="text-muted"><?php echo htmlspecialchars($quiz['description']); ?></p>
                    
                    <form method="POST" action="process_quiz.php" enctype="multipart/form-data">
                        <input type="hidden" name="quiz_id" value="<?php echo $quiz['id']; ?>">
                        
                        <?php foreach ($questions as $question): ?>
                            <div class="card mb-4">
                                <div class="card-body">
                                    <h5 class="card-title">
                                        <?php echo htmlspecialchars($question['question_text']); ?>
                                        <span class="badge bg-primary float-end"><?php echo $question['points']; ?> pts</span>
                                    </h5>
                                    
                                    <div class="mt-3">
                                        <?php if ($question['question_type'] === 'multiple_choice'): ?>
                                            <?php foreach ($questionAnswers[$question['id']] as $answer): ?>
                                                <div class="form-check mb-2">
                                                    <input class="form-check-input" type="radio" name="question_<?php echo $question['id']; ?>" id="answer_<?php echo $answer['id']; ?>" value="<?php echo $answer['id']; ?>" required>
                                                    <label class="form-check-label" for="answer_<?php echo $answer['id']; ?>">
                                                        <?php echo htmlspecialchars($answer['answer_text']); ?>
                                                    </label>
                                                </div>
                                            <?php endforeach; ?>
                                        <?php elseif ($question['question_type'] === 'true_false'): ?>
                                            <div class="form-check mb-2">
                                                <input class="form-check-input" type="radio" name="question_<?php echo $question['id']; ?>" id="true_<?php echo $question['id']; ?>" value="True" required>
                                                <label class="form-check-label" for="true_<?php echo $question['id']; ?>">
                                                    Vrai
                                                </label>
                                            </div>
                                            <div class="form-check mb-2">
                                                <input class="form-check-input" type="radio" name="question_<?php echo $question['id']; ?>" id="false_<?php echo $question['id']; ?>" value="False" required>
                                                <label class="form-check-label" for="false_<?php echo $question['id']; ?>">
                                                    Faux
                                                </label>
                                            </div>
                                        <?php elseif ($question['question_type'] === 'short_answer'): ?>
                                            <input type="text" class="form-control" name="question_<?php echo $question['id']; ?>" placeholder="Entrez votre réponse ici..." required>
                                        <?php elseif ($question['question_type'] === 'file_upload'): ?>
                                            <div class="mb-3">
                                                <label class="form-label">Télécharger un fichier</label>
                                                <input type="file" class="form-control" name="question_<?php echo $question['id']; ?>" accept=".pdf,.doc,.docx,.txt,.jpg,.jpeg,.png,.gif,.zip,.rar" required>
                                                <div class="form-text">Formats acceptés : PDF, DOC, DOCX, TXT, JPG, JPEG, PNG, GIF, ZIP, RAR. Taille max : 10 Mo.</div>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-success btn-lg">
                                <i class="fas fa-paper-plane me-2"></i> Soumettre le quiz
                            </button>
                            <a href="course_quizzes.php?course_id=<?php echo $quiz['course_id']; ?>" class="btn btn-secondary">Annuler</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>