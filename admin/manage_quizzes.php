<?php
require_once 'admin_auth.php';
require_once 'db_admin.php';

$page_title = 'Gestion des Quiz';
include 'admin_header.php';

// Récupérer l'ID du cours depuis l'URL
$course_id = isset($_GET['course_id']) ? (int)$_GET['course_id'] : 0;

// Vérifier si le cours existe
$course = null;
if ($course_id > 0) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM courses WHERE id = ?");
        $stmt->execute([$course_id]);
        $course = $stmt->fetch();
    } catch (Exception $e) {
        $error = "Erreur lors de la récupération du cours : " . $e->getMessage();
    }
}

if (!$course) {
    die("Cours non trouvé.");
}

// Traitement du formulaire d'ajout de quiz
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_quiz'])) {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $is_active = (int)($_POST['is_active'] ?? 1);
    $max_attempts = (int)($_POST['max_attempts'] ?? 1);
    $time_limit = (int)($_POST['time_limit'] ?? 0);
    
    if (empty($title)) {
        $error = 'Le titre du quiz est requis.';
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO course_quizzes (course_id, title, description, is_active, max_attempts, time_limit) VALUES (?, ?, ?, ?, ?, ?)");
            $result = $stmt->execute([$course_id, $title, $description, $is_active, $max_attempts, $time_limit]);
            
            if ($result) {
                $message = 'Quiz ajouté avec succès.';
            } else {
                $error = 'Erreur lors de l\'ajout du quiz.';
            }
        } catch (Exception $e) {
            $error = 'Erreur lors de l\'ajout du quiz : ' . $e->getMessage();
        }
    }
}

// Suppression d'un quiz
if (isset($_GET['delete_quiz']) && (int)$_GET['delete_quiz'] > 0) {
    $quiz_id = (int)$_GET['delete_quiz'];
    try {
        $stmt = $pdo->prepare("DELETE FROM course_quizzes WHERE id = ? AND course_id = ?");
        $result = $stmt->execute([$quiz_id, $course_id]);
        
        if ($result) {
            $message = 'Quiz supprimé avec succès.';
        } else {
            $error = 'Erreur lors de la suppression du quiz.';
        }
    } catch (Exception $e) {
        $error = 'Erreur lors de la suppression du quiz : ' . $e->getMessage();
    }
}

// Récupérer tous les quiz du cours
$courseQuizzes = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM course_quizzes WHERE course_id = ? ORDER BY created_at DESC");
    $stmt->execute([$course_id]);
    $courseQuizzes = $stmt->fetchAll();
} catch (Exception $e) {
    $error = "Erreur lors de la récupération des quiz : " . $e->getMessage();
}
?>

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center">
                    <div class="mb-2 mb-md-0">
                        <h3 class="card-title mb-0">Gestion des Quiz pour "<?php echo htmlspecialchars($course['title']); ?>"</h3>
                        <p class="mb-0 text-muted">Cours : <?php echo htmlspecialchars($course['title']); ?></p>
                    </div>
                    <a href="manage_courses.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left me-1"></i>Retour aux cours
                    </a>
                </div>
                <div class="card-body">
                    <?php if ($message): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($message); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($error): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-triangle me-2"></i><?php echo htmlspecialchars($error); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" class="mb-4">
                        <h4>Ajouter un nouveau quiz</h4>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="title" class="form-label">Titre du quiz *</label>
                                <input type="text" class="form-control" id="title" name="title" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="max_attempts" class="form-label">Nombre de tentatives maximum</label>
                                <input type="number" class="form-control" id="max_attempts" name="max_attempts" min="1" value="1">
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="time_limit" class="form-label">Limite de temps (minutes, 0 pour illimité)</label>
                                <input type="number" class="form-control" id="time_limit" name="time_limit" min="0" value="0">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="is_active" class="form-label">Statut</label>
                                <select class="form-select" id="is_active" name="is_active">
                                    <option value="1" selected>Actif</option>
                                    <option value="0">Inactif</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="description" class="form-label">Description</label>
                            <textarea class="form-control" id="description" name="description" rows="2" placeholder="Description optionnelle du quiz"></textarea>
                        </div>
                        
                        <button type="submit" name="add_quiz" class="btn btn-primary">
                            <i class="fas fa-plus me-1"></i>Ajouter le quiz
                        </button>
                    </form>
                    
                    <hr>
                    
                    <h4>Quiz existants</h4>
                    <?php if (empty($courseQuizzes)): ?>
                        <div class="text-center py-4">
                            <i class="fas fa-clipboard-list fa-3x text-muted mb-3"></i>
                            <p class="text-muted">Aucun quiz n'a encore été ajouté à ce cours.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Titre</th>
                                        <th>Description</th>
                                        <th>Statut</th>
                                        <th>Tentatives</th>
                                        <th>Temps limite</th>
                                        <th>Créé le</th>
                                        <th class="text-center">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($courseQuizzes as $quiz): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($quiz['title']); ?></td>
                                            <td><?php echo htmlspecialchars(substr($quiz['description'], 0, 50)); ?><?php echo strlen($quiz['description']) > 50 ? '...' : ''; ?></td>
                                            <td>
                                                <span class="badge bg-<?php echo $quiz['is_active'] ? 'success' : 'secondary'; ?>">
                                                    <?php echo $quiz['is_active'] ? 'Actif' : 'Inactif'; ?>
                                                </span>
                                            </td>
                                            <td><?php echo $quiz['max_attempts']; ?></td>
                                            <td><?php echo $quiz['time_limit'] ? $quiz['time_limit'] . ' min' : 'Illimité'; ?></td>
                                            <td><?php echo date('d/m/Y H:i', strtotime($quiz['created_at'])); ?></td>
                                            <td class="text-center">
                                                <div class="btn-group btn-group-sm flex-wrap" role="group">
                                                    <a href="manage_quiz_questions.php?quiz_id=<?php echo $quiz['id']; ?>" 
                                                       class="btn btn-info" title="Gérer les questions">
                                                        <i class="fas fa-question-circle"></i>
                                                        <span class="d-none d-md-inline ms-1">Questions</span>
                                                    </a>
                                                    <a href="manage_quiz_answers.php?quiz_id=<?php echo $quiz['id']; ?>" 
                                                       class="btn btn-warning" title="Gérer les réponses">
                                                        <i class="fas fa-check-circle"></i>
                                                        <span class="d-none d-md-inline ms-1">Réponses</span>
                                                    </a>
                                                    <a href="manage_quiz_attempts.php?quiz_id=<?php echo $quiz['id']; ?>" 
                                                       class="btn btn-primary" title="Voir les tentatives">
                                                        <i class="fas fa-history"></i>
                                                        <span class="d-none d-md-inline ms-1">Tentatives</span>
                                                    </a>
                                                    <a href="?course_id=<?php echo $course_id; ?>&delete_quiz=<?php echo $quiz['id']; ?>" 
                                                       class="btn btn-danger" 
                                                       title="Supprimer"
                                                       onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce quiz ?')">
                                                        <i class="fas fa-trash"></i>
                                                        <span class="d-none d-md-inline ms-1">Supprimer</span>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'admin_footer.php'; ?>