<?php
session_start();
require_once '../includes/db.php';

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Récupérer l'ID du cours depuis l'URL
$course_id = isset($_GET['course_id']) ? (int)$_GET['course_id'] : 0;

if ($course_id <= 0) {
    header('Location: user_dashboard.php');
    exit();
}

// Vérifier si l'utilisateur est inscrit à ce cours et a payé
try {
    $stmt = $pdo->prepare("
        SELECT c.*, ce.enrollment_date, ce.payment_status 
        FROM courses c 
        JOIN course_enrollments ce ON c.id = ce.course_id 
        WHERE c.id = ? AND ce.user_id = ? AND ce.payment_status = 'completed'
    ");
    $stmt->execute([$course_id, $user_id]);
    $course = $stmt->fetch();
    
    if (!$course) {
        die("Vous n'êtes pas autorisé à accéder à ce cours ou le paiement n'est pas confirmé.");
    }
} catch (Exception $e) {
    die("Erreur lors de la vérification de l'inscription : " . $e->getMessage());
}

// Récupérer les chapitres du cours avec leurs quiz
try {
    $stmt = $pdo->prepare("
        SELECT cc.*, COUNT(cq.id) as quiz_count
        FROM course_chapters cc
        LEFT JOIN course_quizzes cq ON cc.id = cq.chapter_id AND cq.is_active = 1
        WHERE cc.course_id = ? AND cc.is_active = 1
        GROUP BY cc.id
        ORDER BY cc.chapter_number, cc.sort_order
    ");
    $stmt->execute([$course_id]);
    $chapters = $stmt->fetchAll();
} catch (Exception $e) {
    $error = "Erreur lors de la récupération des chapitres du cours : " . $e->getMessage();
    $chapters = [];
}

$page_title = 'Quiz par Chapitre - ' . $course['title'] . ' | UnitySoftConnect';
$path_prefix = '../';
include '../includes/header.php';
?>

<div class="container py-4">
    <div class="row">
        <div class="col-12">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="user_dashboard.php">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="course_detail.php?course_id=<?php echo $course_id; ?>"><?php echo htmlspecialchars($course['title']); ?></a></li>
                    <li class="breadcrumb-item active" aria-current="page">Quiz par Chapitre</li>
                </ol>
            </nav>
            
            <div class="card mb-4">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h1 class="h3">Quiz du cours "<?php echo htmlspecialchars($course['title']); ?>"</h1>
                        <a href="course_detail.php?course_id=<?php echo $course_id; ?>" class="btn btn-secondary">Retour au cours</a>
                    </div>
                    
                    <?php if (isset($error)): ?>
                        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                    <?php endif; ?>
                    
                    <?php if (empty($chapters)): ?>
                        <div class="text-center py-5">
                            <i class="fas fa-question-circle fa-3x text-muted mb-3"></i>
                            <h4>Aucun chapitre avec quiz disponible</h4>
                            <p class="text-muted">Ce cours ne contient actuellement aucun quiz.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($chapters as $chapter): ?>
                            <?php if ($chapter['quiz_count'] > 0): ?>
                                <div class="card mb-4">
                                    <div class="card-header bg-light">
                                        <h4 class="mb-0">
                                            <i class="fas fa-folder text-warning me-2"></i>
                                            Chapitre <?php echo htmlspecialchars($chapter['chapter_number']); ?> : <?php echo htmlspecialchars($chapter['chapter_title']); ?>
                                        </h4>
                                    </div>
                                    <div class="card-body">
                                        <?php if (!empty($chapter['chapter_description'])): ?>
                                            <p class="text-muted"><?php echo htmlspecialchars($chapter['chapter_description']); ?></p>
                                        <?php endif; ?>
                                        
                                        <?php
                                        // Récupérer les quiz de ce chapitre
                                        try {
                                            $stmt = $pdo->prepare("
                                                SELECT cq.*, 
                                                       COUNT(qa.id) as attempt_count,
                                                       MAX(qa.score) as best_score,
                                                       (SELECT score FROM quiz_attempts WHERE user_id = ? AND quiz_id = cq.id ORDER BY score DESC LIMIT 1) as user_best_score
                                                FROM course_quizzes cq
                                                LEFT JOIN quiz_attempts qa ON cq.id = qa.quiz_id
                                                WHERE cq.chapter_id = ? AND cq.is_active = 1
                                                GROUP BY cq.id
                                                ORDER BY cq.created_at DESC
                                            ");
                                            $stmt->execute([$user_id, $chapter['id']]);
                                            $quizzes = $stmt->fetchAll();
                                        } catch (Exception $e) {
                                            $quizzes = [];
                                        }
                                        ?>
                                        
                                        <?php if (!empty($quizzes)): ?>
                                            <div class="row">
                                                <?php foreach ($quizzes as $quiz): ?>
                                                    <div class="col-md-6 mb-3">
                                                        <div class="card h-100">
                                                            <div class="card-body">
                                                                <h5 class="card-title"><?php echo htmlspecialchars($quiz['title']); ?></h5>
                                                                <?php if (!empty($quiz['description'])): ?>
                                                                    <p class="card-text small"><?php echo htmlspecialchars(substr($quiz['description'], 0, 100)); ?><?php echo strlen($quiz['description']) > 100 ? '...' : ''; ?></p>
                                                                <?php endif; ?>
                                                                
                                                                <div class="d-flex justify-content-between align-items-center mb-2">
                                                                    <small class="text-muted">
                                                                        <i class="fas fa-history me-1"></i>
                                                                        <?php echo $quiz['attempt_count']; ?> tentative(s)
                                                                    </small>
                                                                    <?php if ($quiz['user_best_score'] !== null): ?>
                                                                        <small class="text-success">
                                                                            <i class="fas fa-star me-1"></i>
                                                                            <?php echo round($quiz['user_best_score'], 1); ?>%
                                                                        </small>
                                                                    <?php endif; ?>
                                                                </div>
                                                                
                                                                <a href="take_quiz.php?quiz_id=<?php echo $quiz['id']; ?>" 
                                                                   class="btn btn-primary w-100">
                                                                    <?php if ($quiz['user_best_score'] !== null): ?>
                                                                        <i class="fas fa-redo me-1"></i>Repasser le quiz
                                                                    <?php else: ?>
                                                                        <i class="fas fa-play me-1"></i>Commencer le quiz
                                                                    <?php endif; ?>
                                                                </a>
                                                            </div>
                                                        </div>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                        
                        <?php
                        // Afficher les quiz qui ne sont pas assignés à un chapitre
                        try {
                            $stmt = $pdo->prepare("
                                SELECT cq.*, 
                                       COUNT(qa.id) as attempt_count,
                                       MAX(qa.score) as best_score,
                                       (SELECT score FROM quiz_attempts WHERE user_id = ? AND quiz_id = cq.id ORDER BY score DESC LIMIT 1) as user_best_score
                                FROM course_quizzes cq
                                LEFT JOIN quiz_attempts qa ON cq.id = qa.quiz_id
                                WHERE cq.course_id = ? AND cq.chapter_id IS NULL AND cq.is_active = 1
                                GROUP BY cq.id
                                ORDER BY cq.created_at DESC
                            ");
                            $stmt->execute([$user_id, $course_id]);
                            $unassignedQuizzes = $stmt->fetchAll();
                        } catch (Exception $e) {
                            $unassignedQuizzes = [];
                        }
                        ?>
                        
                        <?php if (!empty($unassignedQuizzes)): ?>
                            <div class="card mb-4">
                                <div class="card-header bg-light">
                                    <h4 class="mb-0">
                                        <i class="fas fa-list text-info me-2"></i>
                                        Quiz supplémentaires
                                    </h4>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <?php foreach ($unassignedQuizzes as $quiz): ?>
                                            <div class="col-md-6 mb-3">
                                                <div class="card h-100">
                                                    <div class="card-body">
                                                        <h5 class="card-title"><?php echo htmlspecialchars($quiz['title']); ?></h5>
                                                        <?php if (!empty($quiz['description'])): ?>
                                                            <p class="card-text small"><?php echo htmlspecialchars(substr($quiz['description'], 0, 100)); ?><?php echo strlen($quiz['description']) > 100 ? '...' : ''; ?></p>
                                                        <?php endif; ?>
                                                        
                                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                                            <small class="text-muted">
                                                                <i class="fas fa-history me-1"></i>
                                                                <?php echo $quiz['attempt_count']; ?> tentative(s)
                                                            </small>
                                                            <?php if ($quiz['user_best_score'] !== null): ?>
                                                                <small class="text-success">
                                                                    <i class="fas fa-star me-1"></i>
                                                                    <?php echo round($quiz['user_best_score'], 1); ?>%
                                                                </small>
                                                            <?php endif; ?>
                                                        </div>
                                                        
                                                        <a href="take_quiz.php?quiz_id=<?php echo $quiz['id']; ?>" 
                                                           class="btn btn-primary w-100">
                                                            <?php if ($quiz['user_best_score'] !== null): ?>
                                                                <i class="fas fa-redo me-1"></i>Repasser le quiz
                                                            <?php else: ?>
                                                                <i class="fas fa-play me-1"></i>Commencer le quiz
                                                            <?php endif; ?>
                                                        </a>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>