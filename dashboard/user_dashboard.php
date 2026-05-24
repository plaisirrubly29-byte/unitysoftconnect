<?php
/**
 * Dashboard utilisateur - Cours auxquels l'utilisateur est inscrit
 */

session_start();
require_once '../includes/db.php';

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Récupérer les informations de l'utilisateur
try {
    $stmt = $pdo->prepare("SELECT first_name, last_name, email FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    
    if (!$user) {
        header('Location: ../auth/login.php');
        exit();
    }
} catch (Exception $e) {
    die("Erreur lors de la récupération des informations utilisateur : " . $e->getMessage());
}

// Récupérer les cours auxquels l'utilisateur est inscrit
try {
    $stmt = $pdo->prepare("
        SELECT c.*, ce.enrollment_date, ce.payment_status, ce.payment_amount
        FROM courses c
        JOIN course_enrollments ce ON c.id = ce.course_id
        WHERE ce.user_id = ? AND ce.payment_status = 'completed'
        ORDER BY ce.enrollment_date DESC
    ");
    $stmt->execute([$user_id]);
    $enrolledCourses = $stmt->fetchAll();
} catch (Exception $e) {
    $error = "Erreur lors de la récupération des cours : " . $e->getMessage();
    $enrolledCourses = [];
}

$page_title = 'Mon Dashboard | UnitySoftConnect';
$path_prefix = '../';
include '../includes/header.php';
?>

<div class="container py-4">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1>Mon Dashboard</h1>
                <a href="../logout.php" class="btn btn-outline-danger">
                    <i class="fas fa-sign-out-alt me-1"></i>Déconnexion
                </a>
            </div>
            
            <div class="card mb-4">
                <div class="card-body">
                    <h5 class="card-title">Bienvenue, <?php echo htmlspecialchars($user['first_name']); ?>!</h5>
                    <p class="card-text">Voici vos cours auxquels vous êtes inscrit.</p>
                </div>
            </div>
            
            <?php if (isset($error)): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <?php if (empty($enrolledCourses)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-book-open fa-3x text-muted mb-3"></i>
                    <h3>Vous n'êtes inscrit à aucun cours</h3>
                    <p class="text-muted">Commencez par explorer nos cours et vous inscrire à ceux qui vous intéressent.</p>
                    <a href="../pages/courses.php" class="btn btn-primary">Explorer les cours</a>
                </div>
            <?php else: ?>
                <h3>Mes cours (<?php echo count($enrolledCourses); ?>)</h3>
                <div class="row g-4">
                    <?php foreach ($enrolledCourses as $course): ?>
                        <div class="col-md-6 col-lg-4">
                            <div class="card h-100 border-0 shadow-sm">
                                <img src="<?php echo htmlspecialchars($course['image_url']); ?>" 
                                     class="card-img-top" 
                                     alt="<?php echo htmlspecialchars($course['title']); ?>" 
                                     referrerpolicy="no-referrer" 
                                     crossorigin="anonymous" 
                                     onerror="this.src='/favicon.ico'"
                                     style="height: 200px; object-fit: cover;">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="badge bg-dark"><?php echo htmlspecialchars($course['category']); ?></span>
                                        <span class="badge bg-secondary"><?php echo htmlspecialchars($course['level']); ?></span>
                                    </div>
                                    <h5 class="card-title"><?php echo htmlspecialchars($course['title']); ?></h5>
                                    <p class="card-text text-muted small"><?php echo htmlspecialchars($course['description']); ?></p>
                                    
                                    <?php if (!empty($course['instructor'])): ?>
                                        <p class="small text-muted mb-1">
                                            <i class="fas fa-user-tie me-1"></i>
                                            <?php echo htmlspecialchars($course['instructor']); ?>
                                        </p>
                                    <?php endif; ?>
                                    
                                    <?php if (!empty($course['duration'])): ?>
                                        <p class="small text-muted mb-1">
                                            <i class="fas fa-clock me-1"></i>
                                            <?php echo htmlspecialchars($course['duration']); ?>
                                        </p>
                                    <?php endif; ?>
                                    
                                    <?php if (!empty($course['language'])): ?>
                                        <p class="small text-muted mb-1">
                                            <i class="fas fa-language me-1"></i>
                                            <?php echo htmlspecialchars($course['language']); ?>
                                        </p>
                                    <?php endif; ?>
                                    
                                    <div class="d-flex justify-content-between align-items-center mt-3">
                                        <small class="text-muted">
                                            Inscrit le <?php echo date('d/m/Y', strtotime($course['enrollment_date'])); ?>
                                        </small>
                                        <a href="course_detail.php?course_id=<?php echo $course['id']; ?>" 
                                           class="btn btn-sm btn-primary">
                                            Accéder au cours
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>