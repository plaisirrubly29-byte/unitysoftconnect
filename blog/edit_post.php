<?php
session_start();
$path_prefix = "../";

// Vérification de l'admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    header('Location: ../index.php');
    exit;
}

require_once __DIR__ . '/../includes/db.php';

$id = $_GET['id'] ?? null;
$post = null;
$error = null;
$success = null;

// Récupérer les catégories
$stmt = $pdo->query("SELECT * FROM blog_categories ORDER BY name ASC");
$categories = $stmt->fetchAll();

// Si mode édition, récupérer l'article
if ($id) {
    $stmt = $pdo->prepare("SELECT * FROM blog_posts WHERE id = ?");
    $stmt->execute([$id]);
    $post = $stmt->fetch();
    if (!$post) {
        header('Location: admin_pro.php');
        exit;
    }
}

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $slug = trim($_POST['slug']);
    $content = $_POST['content'];
    $category_id = $_POST['category_id'] ?: null;
    $status = $_POST['status'];
    $featured_image = trim($_POST['featured_image']);
    $excerpt = trim($_POST['excerpt']);

    // Générer le slug si vide
    if (empty($slug)) {
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title)));
    }

    if (empty($title) || empty($content)) {
        $error = "Le titre et le contenu sont obligatoires.";
    } else {
        try {
            if ($id) {
                // Update
                $stmt = $pdo->prepare("UPDATE blog_posts SET title = ?, slug = ?, content = ?, category_id = ?, status = ?, featured_image = ?, excerpt = ?, updated_at = datetime('now') WHERE id = ?");
                $stmt->execute([$title, $slug, $content, $category_id, $status, $featured_image, $excerpt, $id]);
                $success = "Article mis à jour avec succès.";
                // Re-fetch post
                $stmt = $pdo->prepare("SELECT * FROM blog_posts WHERE id = ?");
                $stmt->execute([$id]);
                $post = $stmt->fetch();
            } else {
                // Insert
                $stmt = $pdo->prepare("INSERT INTO blog_posts (title, slug, content, category_id, status, featured_image, excerpt, author_id, published_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, datetime('now'))");
                $stmt->execute([$title, $slug, $content, $category_id, $status, $featured_image, $excerpt, $_SESSION['user_id']]);
                $id = $pdo->lastInsertId();
                $success = "Article créé avec succès.";
                header("Location: edit_post.php?id=$id&success=created");
                exit;
            }
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) { // Duplicate slug
                $error = "Ce slug existe déjà. Veuillez en choisir un autre.";
            } else {
                $error = "Erreur base de données : " . $e->getMessage();
            }
        }
    }
}

if (isset($_GET['success']) && $_GET['success'] == 'created') {
    $success = "Article créé avec succès.";
}

$page_title = $post ? "Modifier l'article" : "Nouvel Article";
require_once __DIR__ . '/../includes/header.php';
?>

<main class="container mt-5 mb-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1><?php echo $page_title; ?></h1>
        <a href="admin_pro.php" class="btn btn-outline-secondary">Retour</a>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>

    <form method="POST" class="card shadow-sm">
        <div class="card-body">
            <div class="row">
                <div class="col-md-8">
                    <div class="mb-3">
                        <label for="title" class="form-label">Titre</label>
                        <input type="text" class="form-control" id="title" name="title" value="<?php echo htmlspecialchars($post['title'] ?? ''); ?>" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="slug" class="form-label">Slug (URL)</label>
                        <input type="text" class="form-control" id="slug" name="slug" value="<?php echo htmlspecialchars($post['slug'] ?? ''); ?>" placeholder="Laisser vide pour générer automatiquement">
                    </div>

                    <div class="mb-3">
                        <label for="content" class="form-label">Contenu</label>
                        <textarea class="form-control" id="content" name="content" rows="15" required><?php echo htmlspecialchars($post['content'] ?? ''); ?></textarea>
                        <div class="form-text">HTML autorisé.</div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="excerpt" class="form-label">Extrait (Optionnel)</label>
                        <textarea class="form-control" id="excerpt" name="excerpt" rows="3"><?php echo htmlspecialchars($post['excerpt'] ?? ''); ?></textarea>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="mb-3">
                        <label for="status" class="form-label">Statut</label>
                        <select class="form-select" id="status" name="status">
                            <option value="draft" <?php echo ($post['status'] ?? '') === 'draft' ? 'selected' : ''; ?>>Brouillon</option>
                            <option value="published" <?php echo ($post['status'] ?? '') === 'published' ? 'selected' : ''; ?>>Publié</option>
                            <option value="archived" <?php echo ($post['status'] ?? '') === 'archived' ? 'selected' : ''; ?>>Archivé</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="category_id" class="form-label">Catégorie</label>
                        <select class="form-select" id="category_id" name="category_id">
                            <option value="">Aucune</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>" <?php echo ($post['category_id'] ?? '') == $cat['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cat['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="featured_image" class="form-label">URL de l'image mise en avant</label>
                        <input type="text" class="form-control" id="featured_image" name="featured_image" value="<?php echo htmlspecialchars($post['featured_image'] ?? ''); ?>">
                    </div>
                    
                    <hr>
                    <button type="submit" class="btn btn-primary w-100">Enregistrer</button>
                </div>
            </div>
        </div>
    </form>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
