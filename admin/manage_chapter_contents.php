<?php
require_once 'admin_auth.php';
require_once 'db_admin.php';

$page_title = 'Gestion du Contenu du Chapitre';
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

// Traitement du formulaire d'ajout de contenu
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_content'])) {
    $chapter_title = trim($_POST['chapter_title'] ?? '');
    $content_type = trim($_POST['content_type'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $sort_order = (int)($_POST['sort_order'] ?? 0);
    
    if (empty($chapter_title)) {
        $error = 'Le titre du contenu est requis.';
    } elseif (empty($content_type)) {
        $error = 'Le type de contenu est requis.';
    } elseif (empty($content)) {
        $error = 'Le contenu est requis.';
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO course_contents (course_id, chapter_id, chapter_title, chapter_number, content_type, content, description, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $result = $stmt->execute([
                $chapter['course_id'], $chapter_id, $chapter_title, $chapter['chapter_number'], $content_type, $content, $description, $sort_order
            ]);
            
            if ($result) {
                $message = 'Contenu ajouté avec succès.';
            } else {
                $error = 'Erreur lors de l\'ajout du contenu.';
            }
        } catch (Exception $e) {
            $error = 'Erreur lors de l\'ajout du contenu : ' . $e->getMessage();
        }
    }
}

// Suppression d'un contenu
if (isset($_GET['delete_content']) && (int)$_GET['delete_content'] > 0) {
    $content_id = (int)$_GET['delete_content'];
    try {
        $stmt = $pdo->prepare("DELETE FROM course_contents WHERE id = ? AND chapter_id = ? AND course_id = ?");
        $result = $stmt->execute([$content_id, $chapter_id, $chapter['course_id']]);
        
        if ($result) {
            $message = 'Contenu supprimé avec succès.';
        } else {
            $error = 'Erreur lors de la suppression du contenu.';
        }
    } catch (Exception $e) {
        $error = 'Erreur lors de la suppression du contenu : ' . $e->getMessage();
    }
}

// Récupération d'un contenu pour modification
$editing_content = null;
if (isset($_GET['edit_content']) && (int)$_GET['edit_content'] > 0) {
    $content_id = (int)$_GET['edit_content'];
    try {
        $stmt = $pdo->prepare("SELECT * FROM course_contents WHERE id = ? AND chapter_id = ? AND course_id = ?");
        $stmt->execute([$content_id, $chapter_id, $chapter['course_id']]);
        $editing_content = $stmt->fetch();
    } catch (Exception $e) {
        $error = 'Erreur lors de la récupération du contenu : ' . $e->getMessage();
    }
}

// Traitement du formulaire de modification
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_content'])) {
    $content_id = (int)$_POST['content_id'];
    $chapter_title = trim($_POST['chapter_title'] ?? '');
    $content_type = trim($_POST['content_type'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $sort_order = (int)($_POST['sort_order'] ?? 0);
    
    if (empty($chapter_title)) {
        $error = 'Le titre du contenu est requis.';
    } elseif (empty($content_type)) {
        $error = 'Le type de contenu est requis.';
    } elseif (empty($content)) {
        $error = 'Le contenu est requis.';
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE course_contents SET chapter_title = ?, content_type = ?, content = ?, description = ?, sort_order = ? WHERE id = ? AND chapter_id = ? AND course_id = ?");
            $result = $stmt->execute([
                $chapter_title, $content_type, $content, $description, $sort_order, $content_id, $chapter_id, $chapter['course_id']
            ]);
            
            if ($result) {
                $message = 'Contenu mis à jour avec succès.';
                $editing_content = null;
            } else {
                $error = 'Erreur lors de la mise à jour du contenu.';
            }
        } catch (Exception $e) {
            $error = 'Erreur lors de la mise à jour du contenu : ' . $e->getMessage();
        }
    }
}

// Récupérer tous les contenus du chapitre
$chapterContents = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM course_contents WHERE chapter_id = ? AND course_id = ? ORDER BY sort_order, created_at");
    $stmt->execute([$chapter_id, $chapter['course_id']]);
    $chapterContents = $stmt->fetchAll();
} catch (Exception $e) {
    $error = "Erreur lors de la récupération des contenus : " . $e->getMessage();
}
?>

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <div>
                        <h3 class="card-title mb-0">Gestion du Contenu du Chapitre "<?php echo htmlspecialchars($chapter['chapter_title']); ?>"</h3>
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
                        <h4><?php echo $editing_content ? 'Modifier le contenu' : 'Ajouter un nouveau contenu'; ?></h4>
                        <input type="hidden" name="<?php echo $editing_content ? 'update_content' : 'add_content'; ?>" value="1">
                        <?php if ($editing_content): ?>
                            <input type="hidden" name="content_id" value="<?php echo htmlspecialchars($editing_content['id']); ?>">
                        <?php endif; ?>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="chapter_title" class="form-label">Titre du contenu *</label>
                                <input type="text" class="form-control" id="chapter_title" name="chapter_title" 
                                       value="<?php echo $editing_content ? htmlspecialchars($editing_content['chapter_title']) : ''; ?>" required>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label for="content_type" class="form-label">Type de contenu *</label>
                                <select class="form-select" id="content_type" name="content_type" required>
                                    <option value="">Sélectionnez un type</option>
                                    <option value="video" <?php echo ($editing_content && $editing_content['content_type'] === 'video') ? 'selected' : ''; ?>>Vidéo (YouTube, Vimeo, etc.)</option>
                                    <option value="text" <?php echo ($editing_content && $editing_content['content_type'] === 'text') ? 'selected' : ''; ?>>Texte</option>
                                    <option value="image" <?php echo ($editing_content && $editing_content['content_type'] === 'image') ? 'selected' : ''; ?>>Image</option>
                                    <option value="script" <?php echo ($editing_content && $editing_content['content_type'] === 'script') ? 'selected' : ''; ?>>Script/Code</option>
                                    <option value="link" <?php echo ($editing_content && $editing_content['content_type'] === 'link') ? 'selected' : ''; ?>>Lien externe</option>
                                    <option value="pdf" <?php echo ($editing_content && $editing_content['content_type'] === 'pdf') ? 'selected' : ''; ?>>Document PDF</option>
                                </select>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label for="sort_order" class="form-label">Ordre d'affichage</label>
                                <input type="number" class="form-control" id="sort_order" name="sort_order" min="0" 
                                       value="<?php echo $editing_content ? htmlspecialchars($editing_content['sort_order']) : '0'; ?>">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="content" class="form-label">Contenu *</label>
                            <textarea class="form-control" id="content" name="content" rows="3" placeholder="URL de la vidéo, texte, URL de l'image, lien, etc."><?php echo $editing_content ? htmlspecialchars($editing_content['content']) : ''; ?></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label for="description" class="form-label">Description</label>
                            <textarea class="form-control" id="description" name="description" rows="2" placeholder="Description optionnelle du contenu"><?php echo $editing_content ? htmlspecialchars($editing_content['description']) : ''; ?></textarea>
                        </div>
                        
                        <button type="submit" class="btn btn-primary"><?php echo $editing_content ? 'Mettre à jour le contenu' : 'Ajouter le contenu'; ?></button>
                        <?php if ($editing_content): ?>
                            <a href="?chapter_id=<?php echo $chapter_id; ?>" class="btn btn-secondary">Annuler</a>
                        <?php endif; ?>
                    </form>
                    
                    <hr>
                    
                    <h4>Contenus existants</h4>
                    <?php if (empty($chapterContents)): ?>
                        <p class="text-muted">Aucun contenu n'a encore été ajouté à ce chapitre.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Titre</th>
                                        <th>Type</th>
                                        <th>Description</th>
                                        <th>Ordre</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($chapterContents as $content): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($content['chapter_title']); ?></td>
                                            <td>
                                                <span class="badge bg-<?php 
                                                    switch($content['content_type']) {
                                                        case 'video': echo 'primary'; break;
                                                        case 'text': echo 'secondary'; break;
                                                        case 'image': echo 'success'; break;
                                                        case 'script': echo 'warning'; break;
                                                        case 'link': echo 'info'; break;
                                                        case 'pdf': echo 'danger'; break;
                                                        default: echo 'dark';
                                                    }
                                                ?>">
                                                    <?php echo htmlspecialchars(ucfirst($content['content_type'])); ?>
                                                </span>
                                            </td>
                                            <td><?php echo htmlspecialchars(substr($content['description'], 0, 50)); ?><?php echo strlen($content['description']) > 50 ? '...' : ''; ?></td>
                                            <td><?php echo htmlspecialchars($content['sort_order']); ?></td>
                                            <td>
                                                <a href="?chapter_id=<?php echo $chapter_id; ?>&edit_content=<?php echo $content['id']; ?>" 
                                                   class="btn btn-sm btn-warning">Modifier</a>
                                                <a href="?chapter_id=<?php echo $chapter_id; ?>&delete_content=<?php echo $content['id']; ?>" 
                                                   class="btn btn-sm btn-danger" 
                                                   onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce contenu ?')">Supprimer</a>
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