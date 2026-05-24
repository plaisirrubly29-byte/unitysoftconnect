<?php
session_start();
require_once '../includes/db.php';

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Récupérer l'ID de la tentative depuis l'URL
$attempt_id = isset($_GET['attempt_id']) ? (int)$_GET['attempt_id'] : 0;

if ($attempt_id <= 0) {
    header('Location: user_dashboard.php');
    exit();
}

// Récupérer les détails de la tentative
try {
    $stmt = $pdo->prepare("
        SELECT qa.*, cq.title as quiz_title, c.title as course_title
        FROM quiz_attempts qa
        JOIN course_quizzes cq ON qa.quiz_id = cq.id
        JOIN courses c ON cq.course_id = c.id
        WHERE qa.id = ? AND qa.user_id = ?
    ");
    $stmt->execute([$attempt_id, $user_id]);
    $attempt = $stmt->fetch();
    
    if (!$attempt) {
        die("Tentative de quiz non trouvée.");
    }
} catch (Exception $e) {
    die("Erreur lors de la récupération des résultats : " . $e->getMessage());
}

// Récupérer les réponses de l'utilisateur pour cette tentative
try {
    $stmt = $pdo->prepare("
        SELECT uqa.*, qq.question_text, qq.question_type, qa.answer_text as correct_answer_text
        FROM user_quiz_answers uqa
        JOIN quiz_questions qq ON uqa.question_id = qq.id
        LEFT JOIN quiz_answers qa ON uqa.selected_answer_id = qa.id
        WHERE uqa.attempt_id = ?
        ORDER BY qq.sort_order, qq.id
    ");
    $stmt->execute([$attempt_id]);
    $userAnswers = $stmt->fetchAll();
} catch (Exception $e) {
    die("Erreur lors de la récupération des réponses : " . $e->getMessage());
}

$page_title = 'Résultats du Quiz - ' . $attempt['quiz_title'];
$path_prefix = '../';
include '../includes/header.php';

// Calculer le pourcentage
$percentage = $attempt['max_score'] > 0 ? ($attempt['score'] / $attempt['max_score']) * 100 : 0;
$passed = $percentage >= 70; // 70% pour réussir le quiz
?>

<div class="container py-4">
    <div class="row">
        <div class="col-12">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="../dashboard/user_dashboard.php">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="course_detail.php?course_id=<?php echo $attempt['course_id']; ?>">Cours</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Résultats du quiz</li>
                </ol>
            </nav>
            
            <div class="card mb-4">
                <div class="card-header">
                    <h1 class="card-title mb-0">Résultats du Quiz : <?php echo htmlspecialchars($attempt['quiz_title']); ?></h1>
                    <p class="mb-0 text-muted">Cours : <?php echo htmlspecialchars($attempt['course_title']); ?></p>
                </div>
                <div class="card-body">
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <h4>Score : <?php echo $attempt['score']; ?>/<?php echo $attempt['max_score']; ?></h4>
                            <p class="fs-3">
                                <span class="badge <?php echo $passed ? 'bg-success' : 'bg-danger'; ?> fs-4">
                                    <?php echo number_format($percentage, 2); ?>%
                                </span>
                            </p>
                            <p class="lead">
                                <?php echo $passed ? '<i class="fas fa-check-circle text-success me-2"></i> Réussi' : '<i class="fas fa-times-circle text-danger me-2"></i> Échoué'; ?>
                            </p>
                        </div>
                        <div class="col-md-6">
                            <div class="card bg-light">
                                <div class="card-body">
                                    <h5 class="card-title">Détails de la tentative</h5>
                                    <p class="card-text">
                                        <i class="fas fa-calendar-alt me-2"></i>
                                        <?php echo date('d/m/Y H:i', strtotime($attempt['started_at'])); ?>
                                        <?php if ($attempt['completed_at']): ?>
                                            <br>
                                            <i class="fas fa-check-circle me-2"></i>
                                            Terminé : <?php echo date('d/m/Y H:i', strtotime($attempt['completed_at'])); ?>
                                        <?php endif; ?>
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <h3>Détail des réponses</h3>
                    <div class="accordion" id="quizResultsAccordion">
                        <?php foreach ($userAnswers as $index => $answer): ?>
                            <div class="accordion-item">
                                <h2 class="accordion-header" id="heading<?php echo $index; ?>">
                                    <button class="accordion-button <?php echo $answer['is_correct'] ? '' : 'collapsed bg-light'; ?>" 
                                            type="button" 
                                            data-bs-toggle="collapse" 
                                            data-bs-target="#collapse<?php echo $index; ?>" 
                                            aria-expanded="<?php echo $index === 0 ? 'true' : 'false'; ?>" 
                                            aria-controls="collapse<?php echo $index; ?>">
                                        <span class="me-2">
                                            <?php if ($answer['is_correct']): ?>
                                                <i class="fas fa-check text-success"></i>
                                            <?php else: ?>
                                                <i class="fas fa-times text-danger"></i>
                                            <?php endif; ?>
                                        </span>
                                        <?php echo htmlspecialchars(substr($answer['question_text'], 0, 100)); ?><?php echo strlen($answer['question_text']) > 100 ? '...' : ''; ?>
                                        <span class="ms-2 badge bg-<?php echo $answer['is_correct'] ? 'success' : 'danger'; ?>">
                                            <?php echo $answer['points_earned']; ?>/<?php echo $answer['question_points']; ?> pts
                                        </span>
                                    </button>
                                </h2>
                                <div id="collapse<?php echo $index; ?>" 
                                     class="accordion-collapse collapse <?php echo $index === 0 ? 'show' : ''; ?>" 
                                     aria-labelledby="heading<?php echo $index; ?>" 
                                     data-bs-parent="#quizResultsAccordion">
                                    <div class="accordion-body">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <h6>Votre réponse :</h6>
                                                <?php if ($answer['question_type'] === 'multiple_choice'): ?>
                                                    <p class="mb-0"><?php echo htmlspecialchars($answer['answer_text'] ?? 'Aucune réponse'); ?></p>
                                                <?php elseif ($answer['question_type'] === 'true_false'): ?>
                                                    <p class="mb-0"><?php echo htmlspecialchars($answer['user_answer'] ?? 'Aucune réponse'); ?></p>
                                                <?php else: ?>
                                                    <p class="mb-0"><?php echo htmlspecialchars($answer['user_answer'] ?? 'Aucune réponse'); ?></p>
                                                <?php endif; ?>
                                            </div>
                                            <div class="col-md-6">
                                                <h6>Réponse correcte :</h6>
                                                <?php if ($answer['question_type'] === 'multiple_choice'): ?>
                                                    <?php 
                                                    // Récupérer la bonne réponse pour cette question
                                                    $stmt = $pdo->prepare("
                                                        SELECT answer_text 
                                                        FROM quiz_answers 
                                                        WHERE question_id = ? AND is_correct = 1
                                                    ");
                                                    $stmt->execute([$answer['question_id']]);
                                                    $correctAnswer = $stmt->fetch();
                                                    ?>
                                                    <p class="mb-0"><?php echo htmlspecialchars($correctAnswer['answer_text'] ?? 'N/A'); ?></p>
                                                <?php elseif ($answer['question_type'] === 'true_false'): ?>
                                                    <p class="mb-0">Voir explication</p>
                                                <?php else: ?>
                                                    <p class="mb-0">Voir explication</p>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <?php if ($answer['explanation']): ?>
                                            <div class="mt-2">
                                                <h6>Explication :</h6>
                                                <p class="mb-0"><?php echo htmlspecialchars($answer['explanation']); ?></p>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <div class="text-center mt-4">
                        <a href="course_detail.php?course_id=<?php echo $attempt['course_id']; ?>" class="btn btn-primary">
                            <i class="fas fa-arrow-left me-2"></i>Retour au cours
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>