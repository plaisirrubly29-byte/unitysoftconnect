<?php
require_once 'admin_auth.php';
require_once 'db_admin.php';

$page_title = 'Gestion des Réponses de Question';
include 'admin_header.php';

// Récupérer l'ID de la question depuis l'URL
$question_id = isset($_GET['question_id']) ? (int)$_GET['question_id'] : 0;

// Vérifier si la question existe
$question = null;
if ($question_id > 0) {
    try {
        $stmt = $pdo->prepare("SELECT qq.*, cq.title as quiz_title, c.title as course_title FROM quiz_questions qq JOIN course_quizzes cq ON qq.quiz_id = cq.id JOIN courses c ON cq.course_id = c.id WHERE qq.id = ?");
        $stmt->execute([$question_id]);
        $question = $stmt->fetch();
    } catch (Exception $e) {
        $error = "Erreur lors de la récupération de la question : " . $e->getMessage();
    }
}

if (!$question) {
    die("Question non trouvée.");
}

// Traitement du formulaire d'ajout de réponse
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_answer'])) {
    $answer_text = trim($_POST['answer_text'] ?? '');
    $is_correct = (int)($_POST['is_correct'] ?? 0);
    $explanation = trim($_POST['explanation'] ?? '');
    $sort_order = (int)($_POST['sort_order'] ?? 0);
    
    if (empty($answer_text)) {
        $error = 'Le texte de la réponse est requis.';
    } else {
        try {
            // Si c'est une réponse correcte et que la question est de type choix multiples, désactiver les autres réponses correctes
            if ($is_correct && $question['question_type'] === 'multiple_choice') {
                $stmt = $pdo->prepare("UPDATE quiz_answers SET is_correct = 0 WHERE question_id = ?");
                $stmt->execute([$question_id]);
            }
            
            $stmt = $pdo->prepare("INSERT INTO quiz_answers (question_id, answer_text, is_correct, explanation, sort_order) VALUES (?, ?, ?, ?, ?)");
            $result = $stmt->execute([$question_id, $answer_text, $is_correct, $explanation, $sort_order]);
            
            if ($result) {
                $message = 'Réponse ajoutée avec succès.';
            } else {
                $error = 'Erreur lors de l\'ajout de la réponse.';
            }
        } catch (Exception $e) {
            $error = 'Erreur lors de l\'ajout de la réponse : ' . $e->getMessage();
        }
    }
}

// Suppression d'une réponse
if (isset($_GET['delete_answer']) && (int)$_GET['delete_answer'] > 0) {
    $answer_id = (int)$_GET['delete_answer'];
    try {
        $stmt = $pdo->prepare("DELETE FROM quiz_answers WHERE id = ? AND question_id = ?");
        $result = $stmt->execute([$answer_id, $question_id]);
        
        if ($result) {
            $message = 'Réponse supprimée avec succès.';
        } else {
            $error = 'Erreur lors de la suppression de la réponse.';
        }
    } catch (Exception $e) {
        $error = 'Erreur lors de la suppression de la réponse : ' . $e->getMessage();
    }
}

// Récupérer toutes les réponses de la question
$questionAnswers = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM quiz_answers WHERE question_id = ? ORDER BY sort_order, id");
    $stmt->execute([$question_id]);
    $questionAnswers = $stmt->fetchAll();
} catch (Exception $e) {
    $error = "Erreur lors de la récupération des réponses : " . $e->getMessage();
}
?>

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <div>
                        <h3 class="card-title mb-0">Gestion des Réponses</h3>
                        <p class="mb-0 text-muted">
                            Question : <?php echo htmlspecialchars(substr($question['question_text'], 0, 50)); ?><?php echo strlen($question['question_text']) > 50 ? '...' : ''; ?><br>
                            Quiz : <?php echo htmlspecialchars($question['quiz_title']); ?> | Cours : <?php echo htmlspecialchars($question['course_title']); ?>
                        </p>
                    </div>
                    <a href="manage_quiz_questions.php?quiz_id=<?php echo $question['quiz_id']; ?>" class="btn btn-secondary btn-sm">Retour aux questions</a>
                </div>
                <div class="card-body">
                    <?php if ($message): ?>
                        <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
                    <?php endif; ?>
                    
                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                    <?php endif; ?>
                    
                    <form method="POST" class="mb-4">
                        <h4>Ajouter une nouvelle réponse</h4>
                        <div class="row">
                            <div class="col-md-8 mb-3">
                                <label for="answer_text" class="form-label">Texte de la réponse *</label>
                                <textarea class="form-control" id="answer_text" name="answer_text" rows="2" required></textarea>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="is_correct" class="form-label">Réponse correcte</label>
                                    <select class="form-select" id="is_correct" name="is_correct">
                                        <option value="0">Non</option>
                                        <option value="1">Oui</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label for="sort_order" class="form-label">Ordre d'affichage</label>
                                    <input type="number" class="form-control" id="sort_order" name="sort_order" min="0" value="0">
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="explanation" class="form-label">Explication (optionnelle)</label>
                            <textarea class="form-control" id="explanation" name="explanation" rows="2" placeholder="Explication de la réponse"></textarea>
                        </div>
                        
                        <button type="submit" name="add_answer" class="btn btn-primary">Ajouter la réponse</button>
                    </form>
                    
                    <hr>
                    
                    <h4>Réponses existantes</h4>
                    <?php if (empty($questionAnswers)): ?>
                        <p class="text-muted">Aucune réponse n'a encore été ajoutée à cette question.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Réponse</th>
                                        <th>Correcte</th>
                                        <th>Explication</th>
                                        <th>Ordre</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($questionAnswers as $answer): ?>
                                        <tr>
                                            <td><?php echo $answer['id']; ?></td>
                                            <td><?php echo htmlspecialchars(substr($answer['answer_text'], 0, 100)); ?><?php echo strlen($answer['answer_text']) > 100 ? '...' : ''; ?></td>
                                            <td>
                                                <span class="badge bg-<?php echo $answer['is_correct'] ? 'success' : 'secondary'; ?>">
                                                    <?php echo $answer['is_correct'] ? 'Oui' : 'Non'; ?>
                                                </span>
                                            </td>
                                            <td><?php echo htmlspecialchars(substr($answer['explanation'], 0, 50)); ?><?php echo strlen($answer['explanation']) > 50 ? '...' : ''; ?></td>
                                            <td><?php echo $answer['sort_order']; ?></td>
                                            <td>
                                                <a href="?question_id=<?php echo $question_id; ?>&delete_answer=<?php echo $answer['id']; ?>" 
                                                   class="btn btn-sm btn-danger" 
                                                   onclick="return confirm('Êtes-vous sûr de vouloir supprimer cette réponse ?')">Supprimer</a>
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