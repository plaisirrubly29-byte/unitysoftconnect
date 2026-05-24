<?php
require_once 'admin_auth.php';
require_once 'db_admin.php';

$page_title = 'Gestion des Quiz pour le Chapitre';
include 'admin_header.php';

// Récupérer l'ID du chapitre depuis l'URL
$chapter_id = isset($_GET['chapter_id']) ? (int)$_GET['chapter_id'] : 0;

// Vérifier si le chapitre existe
$chapter = null;
if ($chapter_id > 0) {
    try {
        $stmt = $pdo->prepare("
            SELECT cc.*, c.title as course_title 
            FROM course_chapters cc 
            JOIN courses c ON cc.course_id = c.id 
            WHERE cc.id = ?
        ");
        $stmt->execute([$chapter_id]);
        $chapter = $stmt->fetch();
    } catch (Exception $e) {
        $error = "Erreur lors de la récupération du chapitre : " . $e->getMessage();
    }
}

if (!$chapter) {
    die("Chapitre non trouvé.");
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
            $stmt = $pdo->prepare("INSERT INTO course_quizzes (course_id, chapter_id, title, description, is_active, max_attempts, time_limit) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $result = $stmt->execute([$chapter['course_id'], $chapter_id, $title, $description, $is_active, $max_attempts, $time_limit]);
            
            if ($result) {
                $message = 'Quiz ajouté avec succès au chapitre.';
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
        $stmt = $pdo->prepare("DELETE FROM course_quizzes WHERE id = ? AND chapter_id = ?");
        $result = $stmt->execute([$quiz_id, $chapter_id]);
        
        if ($result) {
            $message = 'Quiz supprimé avec succès.';
        } else {
            $error = 'Erreur lors de la suppression du quiz.';
        }
    } catch (Exception $e) {
        $error = 'Erreur lors de la suppression du quiz : ' . $e->getMessage();
    }
}

// Récupérer tous les quiz du chapitre
$chapterQuizzes = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM course_quizzes WHERE chapter_id = ? ORDER BY created_at DESC");
    $stmt->execute([$chapter_id]);
    $chapterQuizzes = $stmt->fetchAll();
} catch (Exception $e) {
    $error = "Erreur lors de la récupération des quiz : " . $e->getMessage();
}

// Récupérer également les quiz qui ne sont pas encore assignés à un chapitre pour ce cours
$unassignedQuizzes = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM course_quizzes WHERE course_id = ? AND chapter_id IS NULL ORDER BY created_at DESC");
    $stmt->execute([$chapter['course_id']]);
    $unassignedQuizzes = $stmt->fetchAll();
} catch (Exception $e) {
    $error = "Erreur lors de la récupération des quiz non assignés : " . $e->getMessage();
}
?>

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <div>
                        <h3 class="card-title mb-0">Gestion des Quiz pour "<?php echo htmlspecialchars($chapter['chapter_title']); ?>"</h3>
                        <p class="mb-0 text-muted">Cours : <?php echo htmlspecialchars($chapter['course_title']); ?></p>
                    </div>
                    <a href="manage_course_chapters.php?course_id=<?php echo $chapter['course_id']; ?>" class="btn btn-secondary btn-sm">Retour aux chapitres</a>
                </div>
                <div class="card-body">
                    <?php if ($message): ?>
                        <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
                    <?php endif; ?>
                    
                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                    <?php endif; ?>
                    
                    <form method="POST" class="mb-4">
                        <h4>Ajouter un nouveau quiz au chapitre</h4>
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
                        
                        <button type="submit" name="add_quiz" class="btn btn-primary">Ajouter le quiz au chapitre</button>
                    </form>
                    
                    <?php if (!empty($unassignedQuizzes)): ?>
                        <form method="POST" action="assign_quiz_to_chapter.php" class="mb-4">
                            <h4>Assigner un quiz existant au chapitre</h4>
                            <div class="row">
                                <div class="col-md-8 mb-3">
                                    <label for="quiz_id" class="form-label">Sélectionner un quiz existant</label>
                                    <select class="form-select" id="quiz_id" name="quiz_id">
                                        <option value="">Sélectionnez un quiz</option>
                                        <?php foreach ($unassignedQuizzes as $quiz): ?>
                                            <option value="<?php echo $quiz['id']; ?>"><?php echo htmlspecialchars($quiz['title']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">&nbsp;</label>
                                    <input type="hidden" name="chapter_id" value="<?php echo $chapter_id; ?>">
                                    <button type="submit" name="assign_quiz" class="btn btn-info w-100">Assigner au chapitre</button>
                                </div>
                            </div>
                        </form>
                    <?php endif; ?>
                    
                    <hr>
                    
                    <h4>Quiz du chapitre</h4>
                    <?php if (empty($chapterQuizzes)): ?>
                        <p class="text-muted">Aucun quiz n'a encore été ajouté à ce chapitre.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Titre</th>
                                        <th>Description</th>
                                        <th>Statut</th>
                                        <th>Tentatives</th>
                                        <th>Temps limite</th>
                                        <th>Créé le</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($chapterQuizzes as $quiz): ?>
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
                                            <td>
                                                <a href="manage_quiz_questions.php?quiz_id=<?php echo $quiz['id']; ?>" 
                                                   class="btn btn-sm btn-info">Questions</a>
                                                <a href="?chapter_id=<?php echo $chapter_id; ?>&delete_quiz=<?php echo $quiz['id']; ?>" 
                                                   class="btn btn-sm btn-danger" 
                                                   onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce quiz ?')">Supprimer</a>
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