<?php
require_once 'admin_auth.php';
require_once 'db_admin.php';

$page_title = 'Gestion des Questions de Quiz';
include 'admin_header.php';

// Récupérer l'ID du quiz depuis l'URL
$quiz_id = isset($_GET['quiz_id']) ? (int)$_GET['quiz_id'] : 0;

// Vérifier si le quiz existe
$quiz = null;
if ($quiz_id > 0) {
    try {
        $stmt = $pdo->prepare("SELECT cq.*, c.title as course_title FROM course_quizzes cq JOIN courses c ON cq.course_id = c.id WHERE cq.id = ?");
        $stmt->execute([$quiz_id]);
        $quiz = $stmt->fetch();
    } catch (Exception $e) {
        $error = "Erreur lors de la récupération du quiz : " . $e->getMessage();
    }
}

if (!$quiz) {
    die("Quiz non trouvé.");
}

// Traitement du formulaire d'ajout de question
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_question'])) {
    $question_text = trim($_POST['question_text'] ?? '');
    $question_type = trim($_POST['question_type'] ?? 'multiple_choice');
    $points = (int)($_POST['points'] ?? 1);
    $sort_order = (int)($_POST['sort_order'] ?? 0);
    
    if (empty($question_text)) {
        $error = 'Le texte de la question est requis.';
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO quiz_questions (quiz_id, question_text, question_type, points, sort_order) VALUES (?, ?, ?, ?, ?)");
            $result = $stmt->execute([$quiz_id, $question_text, $question_type, $points, $sort_order]);
            
            if ($result) {
                $message = 'Question ajoutée avec succès.';
            } else {
                $error = 'Erreur lors de l\'ajout de la question.';
            }
        } catch (Exception $e) {
            $error = 'Erreur lors de l\'ajout de la question : ' . $e->getMessage();
        }
    }
}

// Suppression d'une question
if (isset($_GET['delete_question']) && (int)$_GET['delete_question'] > 0) {
    $question_id = (int)$_GET['delete_question'];
    try {
        $stmt = $pdo->prepare("DELETE FROM quiz_questions WHERE id = ? AND quiz_id = ?");
        $result = $stmt->execute([$question_id, $quiz_id]);
        
        if ($result) {
            $message = 'Question supprimée avec succès.';
        } else {
            $error = 'Erreur lors de la suppression de la question.';
        }
    } catch (Exception $e) {
        $error = 'Erreur lors de la suppression de la question : ' . $e->getMessage();
    }
}

// Récupérer toutes les questions du quiz
$quizQuestions = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM quiz_questions WHERE quiz_id = ? ORDER BY sort_order, id");
    $stmt->execute([$quiz_id]);
    $quizQuestions = $stmt->fetchAll();
} catch (Exception $e) {
    $error = "Erreur lors de la récupération des questions : " . $e->getMessage();
}
?>

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <div>
                        <h3 class="card-title mb-0">Gestion des Questions pour "<?php echo htmlspecialchars($quiz['title']); ?>"</h3>
                        <p class="mb-0 text-muted">Cours : <?php echo htmlspecialchars($quiz['course_title']); ?></p>
                    </div>
                    <a href="manage_quizzes.php?course_id=<?php echo $quiz['course_id']; ?>" class="btn btn-secondary btn-sm">Retour aux quiz</a>
                </div>
                <div class="card-body">
                    <?php if ($message): ?>
                        <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
                    <?php endif; ?>
                    
                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                    <?php endif; ?>
                    
                    <form method="POST" class="mb-4">
                        <h4>Ajouter une nouvelle question</h4>
                        <div class="row">
                            <div class="col-md-8 mb-3">
                                <label for="question_text" class="form-label">Texte de la question *</label>
                                <textarea class="form-control" id="question_text" name="question_text" rows="3" required></textarea>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="question_type" class="form-label">Type de question *</label>
                                    <select class="form-select" id="question_type" name="question_type" required>
                                        <option value="multiple_choice">Choix multiples</option>
                                        <option value="true_false">Vrai/Faux</option>
                                        <option value="short_answer">Réponse courte</option>
                                        <option value="file_upload">Téléchargement de fichier</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label for="points" class="form-label">Points</label>
                                    <input type="number" class="form-control" id="points" name="points" min="1" value="1">
                                </div>
                                <div class="mb-3">
                                    <label for="sort_order" class="form-label">Ordre d'affichage</label>
                                    <input type="number" class="form-control" id="sort_order" name="sort_order" min="0" value="0">
                                </div>
                            </div>
                        </div>
                        
                        <button type="submit" name="add_question" class="btn btn-primary">Ajouter la question</button>
                    </form>
                    
                    <hr>
                    
                    <h4>Questions existantes</h4>
                    <?php if (empty($quizQuestions)): ?>
                        <p class="text-muted">Aucune question n'a encore été ajoutée à ce quiz.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Question</th>
                                        <th>Type</th>
                                        <th>Points</th>
                                        <th>Ordre</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($quizQuestions as $question): ?>
                                        <tr>
                                            <td><?php echo $question['id']; ?></td>
                                            <td><?php echo htmlspecialchars(substr($question['question_text'], 0, 100)); ?><?php echo strlen($question['question_text']) > 100 ? '...' : ''; ?></td>
                                            <td>
                                                <span class="badge bg-info">
                                                    <?php 
                                                    switch($question['question_type']) {
                                                        case 'multiple_choice': echo 'Choix multiples'; break;
                                                        case 'true_false': echo 'Vrai/Faux'; break;
                                                        case 'short_answer': echo 'Réponse courte'; break;
                                                        case 'file_upload': echo 'Téléchargement de fichier'; break;
                                                        default: echo ucfirst($question['question_type']);
                                                    }
                                                    ?>
                                                </span>
                                            </td>
                                            <td><?php echo $question['points']; ?></td>
                                            <td><?php echo $question['sort_order']; ?></td>
                                            <td>
                                                <a href="manage_quiz_answers.php?question_id=<?php echo $question['id']; ?>" 
                                                   class="btn btn-sm btn-info">Réponses</a>
                                                <a href="?quiz_id=<?php echo $quiz_id; ?>&delete_question=<?php echo $question['id']; ?>" 
                                                   class="btn btn-sm btn-danger" 
                                                   onclick="return confirm('Êtes-vous sûr de vouloir supprimer cette question ?')">Supprimer</a>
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