<?php
require_once 'admin_auth.php';
require_once 'db_admin.php';

$page_title = 'Modifier un Cours';
$path_prefix = '../';
include '../includes/header.php';

// Récupération de l'ID du cours
$courseId = (int)($_GET['id'] ?? 0);

// Vérification si le cours existe
$stmt = $pdo->prepare("SELECT * FROM courses WHERE id = ?");
$stmt->execute([$courseId]);
$course = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$course) {
    header('Location: manage_courses.php');
    exit();
}

// Traitement du formulaire
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Récupération des données du formulaire
    $title = trim($_POST['title'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $price_htg = (int)($_POST['price_htg'] ?? 0);
    $level = trim($_POST['level'] ?? '');
    $image_url = trim($_POST['image_url'] ?? '');
    $popular = isset($_POST['popular']) ? 1 : 0;
    $description = trim($_POST['description'] ?? '');
    $instructor = trim($_POST['instructor'] ?? 'Instructeur');
    $duration = trim($_POST['duration'] ?? 'N/A');
    $language = trim($_POST['language'] ?? 'Français');
    $certificate = isset($_POST['certificate']) ? 1 : 0;
    $curriculum = trim($_POST['curriculum'] ?? '');
    $requirements = trim($_POST['requirements'] ?? '');
    $learning_outcomes = trim($_POST['learning_outcomes'] ?? '');
    $thumbnail_url = trim($_POST['thumbnail_url'] ?? '');

    // Validation des données
    if (empty($title)) {
        $error = 'Le titre du cours est requis.';
    } elseif (empty($category)) {
        $error = 'La catégorie du cours est requise.';
    } elseif (empty($level)) {
        $error = 'Le niveau du cours est requis.';
    } elseif (empty($description)) {
        $error = 'La description du cours est requise.';
    } else {
        // Mise à jour du cours dans la base de données
        try {
            $stmt = $pdo->prepare("UPDATE courses SET title = ?, category = ?, price_htg = ?, level = ?, image_url = ?, popular = ?, description = ?, instructor = ?, duration = ?, language = ?, certificate = ?, curriculum = ?, requirements = ?, learning_outcomes = ?, thumbnail_url = ? WHERE id = ?");
            $result = $stmt->execute([
                $title, $category, $price_htg, $level, $image_url, $popular, 
                $description, $instructor, $duration, $language, $certificate, $curriculum,
                $requirements, $learning_outcomes, $thumbnail_url, $courseId
            ]);
            
            if ($result) {
                $message = 'Cours mis à jour avec succès.';
                // Recharger les données du cours
                $stmt = $pdo->prepare("SELECT * FROM courses WHERE id = ?");
                $stmt->execute([$courseId]);
                $course = $stmt->fetch(PDO::FETCH_ASSOC);
            } else {
                $error = 'Erreur lors de la mise à jour du cours.';
            }
        } catch (Exception $e) {
            $error = 'Erreur lors de la mise à jour du cours : ' . $e->getMessage();
        }
    }
}
?>

<main>
<div class="container-fluid mt-5 pt-4">
    <div class="row">
        <div class="col-12">
            <nav aria-label="breadcrumb" class="mt-4">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="../dashboard.php">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="dashboard.php">Administration</a></li>
                    <li class="breadcrumb-item"><a href="manage_courses.php">Gestion des cours</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Modifier un cours</li>
                </ol>
            </nav>
            
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1>Modifier le cours : <?php echo htmlspecialchars($course['title']); ?></h1>
                <div>
                    <a href="manage_courses.php" class="btn btn-outline-secondary btn-sm me-2">
                        <i class="fas fa-arrow-left me-1"></i>Retour
                    </a>
                    <span class="badge bg-primary">Connecté en tant qu'administrateur</span>
                </div>
            </div>
        </div>
    </div>
    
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
    
    <div class="card border-0 shadow-sm mb-5">
        <div class="card-header bg-white">
            <h5 class="card-title mb-0"><i class="fas fa-book me-2"></i>Informations du cours</h5>
        </div>
        <div class="card-body">
            <form method="POST">
                <div class="row">
                    <div class="col-md-8">
                        <div class="mb-3">
                            <label for="title" class="form-label">Titre du cours *</label>
                            <input type="text" class="form-control" id="title" name="title" value="<?php echo htmlspecialchars($course['title'] ?? ''); ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="description" class="form-label">Description *</label>
                            <textarea class="form-control" id="description" name="description" rows="4" required><?php echo htmlspecialchars($course['description'] ?? ''); ?></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label for="curriculum" class="form-label">Programme du cours</label>
                            <textarea class="form-control" id="curriculum" name="curriculum" rows="4" placeholder="Entrez le programme du cours (modules, chapitres, etc.)"><?php echo htmlspecialchars($course['curriculum'] ?? ''); ?></textarea>
                            <div class="form-text">Décrivez le contenu détaillé du cours, les modules, chapitres, etc.</div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="requirements" class="form-label">Prérequis</label>
                            <textarea class="form-control" id="requirements" name="requirements" rows="3" placeholder="Listez les prérequis pour ce cours..."><?php echo htmlspecialchars($course['requirements'] ?? ''); ?></textarea>
                            <div class="form-text">Compétences ou connaissances requises avant de suivre ce cours</div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="learning_outcomes" class="form-label">Objectifs d'apprentissage</label>
                            <textarea class="form-control" id="learning_outcomes" name="learning_outcomes" rows="3" placeholder="Décrivez ce que les étudiants apprendront..."><?php echo htmlspecialchars($course['learning_outcomes'] ?? ''); ?></textarea>
                            <div class="form-text">Ce que les étudiants seront capables de faire après avoir suivi ce cours</div>
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="category" class="form-label">Catégorie *</label>
                            <input type="text" class="form-control" id="category" name="category" value="<?php echo htmlspecialchars($course['category'] ?? ''); ?>" required>
                            <div class="form-text">Ex: Développement, Design, Marketing, etc.</div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="level" class="form-label">Niveau *</label>
                            <select class="form-select" id="level" name="level" required>
                                <option value="">Sélectionnez un niveau</option>
                                <option value="Débutant" <?php echo (isset($course['level']) && $course['level'] == 'Débutant') ? 'selected' : ''; ?>>Débutant</option>
                                <option value="Intermédiaire" <?php echo (isset($course['level']) && $course['level'] == 'Intermédiaire') ? 'selected' : ''; ?>>Intermédiaire</option>
                                <option value="Avancé" <?php echo (isset($course['level']) && $course['level'] == 'Avancé') ? 'selected' : ''; ?>>Avancé</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="price_htg" class="form-label">Prix (HTG)</label>
                            <input type="number" class="form-control" id="price_htg" name="price_htg" value="<?php echo htmlspecialchars($course['price_htg'] ?? 0); ?>" min="0">
                        </div>
                        
                        <div class="mb-3">
                            <label for="instructor" class="form-label">Instructeur</label>
                            <input type="text" class="form-control" id="instructor" name="instructor" value="<?php echo htmlspecialchars($course['instructor'] ?? 'Instructeur'); ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label for="duration" class="form-label">Durée</label>
                            <input type="text" class="form-control" id="duration" name="duration" value="<?php echo htmlspecialchars($course['duration'] ?? 'N/A'); ?>" placeholder="Ex: 8 heures, 2 semaines">
                        </div>
                        
                        <div class="mb-3">
                            <label for="language" class="form-label">Langue</label>
                            <input type="text" class="form-control" id="language" name="language" value="<?php echo htmlspecialchars($course['language'] ?? 'Français'); ?>">
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="image_url" class="form-label">URL de l'image</label>
                            <input type="url" class="form-control" id="image_url" name="image_url" value="<?php echo htmlspecialchars($course['image_url'] ?? ''); ?>" placeholder="https://example.com/image.jpg">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="thumbnail_url" class="form-label">URL de la miniature</label>
                            <input type="url" class="form-control" id="thumbnail_url" name="thumbnail_url" value="<?php echo htmlspecialchars($course['thumbnail_url'] ?? ''); ?>" placeholder="https://example.com/thumbnail.jpg">
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label">Options</label>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="popular" name="popular" <?php echo (isset($course['popular']) && $course['popular']) ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="popular">
                                    Cours populaire
                                </label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="certificate" name="certificate" <?php echo (isset($course['certificate']) && $course['certificate']) ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="certificate">
                                    Certificat disponible
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="d-flex justify-content-end">
                    <a href="manage_courses.php" class="btn btn-secondary me-2">Annuler</a>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-2"></i>Mettre à jour le cours
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
</main>

<?php include '../includes/footer.php'; ?>