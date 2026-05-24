<?php
require_once 'admin_auth.php';
require_once 'db_admin.php';

$page_title = 'Gestion des Chapitres de Cours';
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

// Traitement du formulaire d'ajout de chapitre
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_chapter'])) {
    $chapter_title = trim($_POST['chapter_title'] ?? '');
    $chapter_description = trim($_POST['chapter_description'] ?? '');
    $chapter_number = (int)($_POST['chapter_number'] ?? 0);
    $sort_order = (int)($_POST['sort_order'] ?? 0);
    
    if (empty($chapter_title)) {
        $error = 'Le titre du chapitre est requis.';
    } elseif ($chapter_number <= 0) {
        $error = 'Le numéro du chapitre doit être supérieur à zéro.';
    } else {
        try {
            // Vérifier si le numéro de chapitre existe déjà pour ce cours
            $stmt = $pdo->prepare("SELECT id FROM course_chapters WHERE course_id = ? AND chapter_number = ?");
            $stmt->execute([$course_id, $chapter_number]);
            if ($stmt->fetch()) {
                $error = 'Ce numéro de chapitre existe déjà pour ce cours.';
            } else {
                $stmt = $pdo->prepare("INSERT INTO course_chapters (course_id, chapter_title, chapter_description, chapter_number, sort_order) VALUES (?, ?, ?, ?, ?)");
                $result = $stmt->execute([$course_id, $chapter_title, $chapter_description, $chapter_number, $sort_order]);
                
                if ($result) {
                    $message = 'Chapitre ajouté avec succès.';
                } else {
                    $error = 'Erreur lors de l\'ajout du chapitre.';
                }
            }
        } catch (Exception $e) {
            $error = 'Erreur lors de l\'ajout du chapitre : ' . $e->getMessage();
        }
    }
}

// Suppression d'un chapitre
if (isset($_GET['delete_chapter']) && (int)$_GET['delete_chapter'] > 0) {
    $chapter_id = (int)$_GET['delete_chapter'];
    try {
        $stmt = $pdo->prepare("DELETE FROM course_chapters WHERE id = ? AND course_id = ?");
        $result = $stmt->execute([$chapter_id, $course_id]);
        
        if ($result) {
            $message = 'Chapitre supprimé avec succès.';
        } else {
            $error = 'Erreur lors de la suppression du chapitre.';
        }
    } catch (Exception $e) {
        $error = 'Erreur lors de la suppression du chapitre : ' . $e->getMessage();
    }
}

// Récupération d'un chapitre pour modification
$editing_chapter = null;
if (isset($_GET['edit_chapter']) && (int)$_GET['edit_chapter'] > 0) {
    $chapter_id = (int)$_GET['edit_chapter'];
    try {
        $stmt = $pdo->prepare("SELECT * FROM course_chapters WHERE id = ? AND course_id = ?");
        $stmt->execute([$chapter_id, $course_id]);
        $editing_chapter = $stmt->fetch();
    } catch (Exception $e) {
        $error = 'Erreur lors de la récupération du chapitre : ' . $e->getMessage();
    }
}

// Traitement du formulaire de modification
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_chapter'])) {
    $chapter_id = (int)$_POST['chapter_id'];
    $chapter_title = trim($_POST['chapter_title'] ?? '');
    $chapter_description = trim($_POST['chapter_description'] ?? '');
    $chapter_number = (int)($_POST['chapter_number'] ?? 0);
    $sort_order = (int)($_POST['sort_order'] ?? 0);
    
    if (empty($chapter_title)) {
        $error = 'Le titre du chapitre est requis.';
    } elseif ($chapter_number <= 0) {
        $error = 'Le numéro du chapitre doit être supérieur à zéro.';
    } else {
        try {
            // Vérifier si le numéro de chapitre existe déjà pour ce cours (sauf pour le chapitre en cours de modification)
            $stmt = $pdo->prepare("SELECT id FROM course_chapters WHERE course_id = ? AND chapter_number = ? AND id != ?");
            $stmt->execute([$course_id, $chapter_number, $chapter_id]);
            if ($stmt->fetch()) {
                $error = 'Ce numéro de chapitre existe déjà pour ce cours.';
            } else {
                $stmt = $pdo->prepare("UPDATE course_chapters SET chapter_title = ?, chapter_description = ?, chapter_number = ?, sort_order = ?, updated_at = datetime('now') WHERE id = ? AND course_id = ?");
                $result = $stmt->execute([$chapter_title, $chapter_description, $chapter_number, $sort_order, $chapter_id, $course_id]);
                
                if ($result) {
                    $message = 'Chapitre mis à jour avec succès.';
                    $editing_chapter = null;
                } else {
                    $error = 'Erreur lors de la mise à jour du chapitre.';
                }
            }
        } catch (Exception $e) {
            $error = 'Erreur lors de la mise à jour du chapitre : ' . $e->getMessage();
        }
    }
}

// Récupérer tous les chapitres du cours
$courseChapters = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM course_chapters WHERE course_id = ? ORDER BY chapter_number, sort_order");
    $stmt->execute([$course_id]);
    $courseChapters = $stmt->fetchAll();
} catch (Exception $e) {
    $error = "Erreur lors de la récupération des chapitres : " . $e->getMessage();
}
?>

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title mb-0">Gestion des Chapitres pour "<?php echo htmlspecialchars($course['title']); ?>"</h3>
                    <a href="manage_courses.php" class="btn btn-secondary btn-sm">Retour aux cours</a>
                </div>
                <div class="card-body">
                    <?php if ($message): ?>
                        <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
                    <?php endif; ?>
                    
                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                    <?php endif; ?>
                    
                    <form method="POST" class="mb-4">
                        <h4><?php echo $editing_chapter ? 'Modifier le chapitre' : 'Ajouter un nouveau chapitre'; ?></h4>
                        <input type="hidden" name="<?php echo $editing_chapter ? 'update_chapter' : 'add_chapter'; ?>" value="1">
                        <?php if ($editing_chapter): ?>
                            <input type="hidden" name="chapter_id" value="<?php echo htmlspecialchars($editing_chapter['id']); ?>">
                        <?php endif; ?>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="chapter_title" class="form-label">Titre du chapitre *</label>
                                <input type="text" class="form-control" id="chapter_title" name="chapter_title" 
                                       value="<?php echo $editing_chapter ? htmlspecialchars($editing_chapter['chapter_title']) : ''; ?>" required>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label for="chapter_number" class="form-label">Numéro du chapitre *</label>
                                <input type="number" class="form-control" id="chapter_number" name="chapter_number" min="1" 
                                       value="<?php echo $editing_chapter ? htmlspecialchars($editing_chapter['chapter_number']) : '1'; ?>" required>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label for="sort_order" class="form-label">Ordre d'affichage</label>
                                <input type="number" class="form-control" id="sort_order" name="sort_order" min="0" 
                                       value="<?php echo $editing_chapter ? htmlspecialchars($editing_chapter['sort_order']) : '0'; ?>">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="chapter_description" class="form-label">Description</label>
                            <textarea class="form-control" id="chapter_description" name="chapter_description" rows="2" placeholder="Description optionnelle du chapitre"><?php echo $editing_chapter ? htmlspecialchars($editing_chapter['chapter_description']) : ''; ?></textarea>
                        </div>
                        
                        <button type="submit" class="btn btn-primary"><?php echo $editing_chapter ? 'Mettre à jour le chapitre' : 'Ajouter le chapitre'; ?></button>
                        <?php if ($editing_chapter): ?>
                            <a href="?course_id=<?php echo $course_id; ?>" class="btn btn-secondary">Annuler</a>
                        <?php endif; ?>
                    </form>
                    
                    <hr>
                    
                    <h4>Chapitres existants</h4>
                    <?php if (empty($courseChapters)): ?>
                        <p class="text-muted">Aucun chapitre n'a encore été ajouté à ce cours.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Titre</th>
                                        <th>Description</th>
                                        <th>Ordre</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($courseChapters as $chapter): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($chapter['chapter_number']); ?></td>
                                            <td><?php echo htmlspecialchars($chapter['chapter_title']); ?></td>
                                            <td><?php echo htmlspecialchars(substr($chapter['chapter_description'], 0, 50)); ?><?php echo strlen($chapter['chapter_description']) > 50 ? '...' : ''; ?></td>
                                            <td><?php echo htmlspecialchars($chapter['sort_order']); ?></td>
                                            <td>
                                                <a href="?course_id=<?php echo $course_id; ?>&edit_chapter=<?php echo $chapter['id']; ?>" 
                                                   class="btn btn-sm btn-warning">Modifier</a>
                                                <a href="manage_chapter_contents.php?chapter_id=<?php echo $chapter['id']; ?>" 
                                                   class="btn btn-sm btn-info me-1">Gérer le contenu</a>
                                                <a href="manage_chapter_quizzes.php?chapter_id=<?php echo $chapter['id']; ?>" 
                                                   class="btn btn-sm btn-warning me-1">Gérer les quiz</a>
                                                <a href="?course_id=<?php echo $course_id; ?>&delete_chapter=<?php echo $chapter['id']; ?>" 
                                                   class="btn btn-sm btn-danger" 
                                                   onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce chapitre ? Tous les contenus et quiz associés seront également supprimés.')">Supprimer</a>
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

<?php include 'admin_footer.php'; ?>

<?php include 'admin_footer.php'; ?>