<br> <br> <br>
<?php

session_start();
$path_prefix = "../";

// Vérification de l'admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    header('Location: ../index.php');
    exit;
}

require_once __DIR__ . '/../includes/db.php';

// Gestion de la suppression d'article
if (isset($_POST['delete_post_id'])) {
    $deleteId = (int)$_POST['delete_post_id'];
    $stmt = $pdo->prepare("DELETE FROM blog_posts WHERE id = ?");
    $stmt->execute([$deleteId]);
    $message = "Article supprimé avec succès.";
}

// Gestion des commentaires (suppression / approbation)
if (isset($_POST['delete_comment_id'])) {
    $delCommentId = (int)$_POST['delete_comment_id'];
    $pdo->prepare("DELETE FROM blog_comments WHERE id = ?")->execute([$delCommentId]);
    $commentMessage = "Commentaire supprimé.";
}
if (isset($_POST['approve_comment_id'])) {
    $appCommentId = (int)$_POST['approve_comment_id'];
    $pdo->prepare("UPDATE blog_comments SET status = 'approved' WHERE id = ?")->execute([$appCommentId]);
    $commentMessage = "Commentaire approuvé.";
}

// Récupération des articles
$stmt = $pdo->query("SELECT p.*, c.name as category_name, u.first_name, u.last_name 
                     FROM blog_posts p 
                     LEFT JOIN blog_categories c ON p.category_id = c.id 
                     LEFT JOIN users u ON p.author_id = u.id 
                     ORDER BY p.created_at DESC");
$posts = $stmt->fetchAll();

// Récupération des commentaires récents
$stmtComments = $pdo->query("SELECT c.*, p.title as post_title, u.first_name, u.last_name 
                            FROM blog_comments c 
                            LEFT JOIN blog_posts p ON c.post_id = p.id 
                            LEFT JOIN users u ON c.user_id = u.id 
                            ORDER BY c.created_at DESC LIMIT 20");
$recentComments = $stmtComments->fetchAll();

// Statistiques
$stats = [
    'total_posts' => count($posts),
    'total_views' => $pdo->query("SELECT SUM(views) FROM blog_posts")->fetchColumn() ?: 0,
    'total_comments' => $pdo->query("SELECT COUNT(*) FROM blog_comments")->fetchColumn() ?: 0,
    'pending_comments' => $pdo->query("SELECT COUNT(*) FROM blog_comments WHERE status = 'pending'")->fetchColumn() ?: 0
];

$page_title = "Administration du Blog";
require_once __DIR__ . '/../includes/header.php';
?>

<main class="container-fluid py-4 bg-light">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="h2 fw-bold text-primary">Dashboard Blog</h1>
                <p class="text-muted">Gérez vos contenus et votre communauté</p>
            </div>
            <div>
                <a href="../admin/dashboard.php" class="btn btn-outline-secondary btn-lg shadow-sm me-2"><i class="fas fa-arrow-left me-2"></i> Admin Général</a>
                <a href="edit_post.php" class="btn btn-primary btn-lg shadow-sm"><i class="fas fa-plus-circle me-2"></i> Nouvel Article</a>
            </div>
        </div>

        <?php if (isset($message)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo $message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if (isset($commentMessage)): ?>
            <div class="alert alert-info alert-dismissible fade show" role="alert">
                <?php echo $commentMessage; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Stats Cards -->
        <div class="row g-4 mb-5">
            <div class="col-md-3">
                <div class="card border-0 shadow-sm h-100 border-start border-4 border-primary">
                    <div class="card-body">
                        <div class="d-flex align-items-center mb-2">
                            <div class="bg-primary bg-opacity-10 p-2 rounded me-3 text-primary">
                                <i class="fas fa-file-alt fa-lg"></i>
                            </div>
                            <h6 class="card-subtitle text-muted">Articles</h6>
                        </div>
                        <h2 class="card-title mb-0"><?php echo $stats['total_posts']; ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 shadow-sm h-100 border-start border-4 border-info">
                    <div class="card-body">
                        <div class="d-flex align-items-center mb-2">
                            <div class="bg-info bg-opacity-10 p-2 rounded me-3 text-info">
                                <i class="fas fa-eye fa-lg"></i>
                            </div>
                            <h6 class="card-subtitle text-muted">Vues Totales</h6>
                        </div>
                        <h2 class="card-title mb-0"><?php echo number_format($stats['total_views']); ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 shadow-sm h-100 border-start border-4 border-success">
                    <div class="card-body">
                        <div class="d-flex align-items-center mb-2">
                            <div class="bg-success bg-opacity-10 p-2 rounded me-3 text-success">
                                <i class="fas fa-comments fa-lg"></i>
                            </div>
                            <h6 class="card-subtitle text-muted">Commentaires</h6>
                        </div>
                        <h2 class="card-title mb-0"><?php echo $stats['total_comments']; ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 shadow-sm h-100 border-start border-4 border-warning">
                    <div class="card-body">
                        <div class="d-flex align-items-center mb-2">
                            <div class="bg-warning bg-opacity-10 p-2 rounded me-3 text-warning">
                                <i class="fas fa-clock fa-lg"></i>
                            </div>
                            <h6 class="card-subtitle text-muted">En attente</h6>
                        </div>
                        <h2 class="card-title mb-0"><?php echo $stats['pending_comments']; ?></h2>
                    </div>
                </div>
            </div>
        </div>

        <!-- Onglets -->
        <ul class="nav nav-tabs mb-4" id="adminTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="articles-tab" data-bs-toggle="tab" data-bs-target="#articles" type="button" role="tab">Gestion des Articles</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="comments-tab" data-bs-toggle="tab" data-bs-target="#comments" type="button" role="tab">
                    Modération Commentaires 
                    <?php if($stats['pending_comments'] > 0): ?>
                        <span class="badge bg-danger rounded-pill ms-1"><?php echo $stats['pending_comments']; ?></span>
                    <?php endif; ?>
                </button>
            </li>
        </ul>

        <div class="tab-content" id="adminTabsContent">
            <!-- Onglet Articles -->
            <div class="tab-pane fade show active" id="articles" role="tabpanel">
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-4">Article</th>
                                        <th>Catégorie</th>
                                        <th>Statut</th>
                                        <th>Stats</th>
                                        <th>Date</th>
                                        <th class="text-end pe-4">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($posts as $post): ?>
                                        <tr>
                                            <td class="ps-4">
                                                <div class="d-flex align-items-center">
                                                    <?php if ($post['featured_image']): ?>
                                                        <img src="<?php echo htmlspecialchars($post['featured_image']); ?>" class="rounded me-3" style="width: 50px; height: 50px; object-fit: cover;">
                                                    <?php else: ?>
                                                        <div class="rounded me-3 bg-secondary d-flex align-items-center justify-content-center text-white" style="width: 50px; height: 50px;"><i class="fas fa-image"></i></div>
                                                    <?php endif; ?>
                                                    <div>
                                                        <div class="fw-bold text-dark"><?php echo htmlspecialchars($post['title']); ?></div>
                                                        <small class="text-muted">Par <?php echo htmlspecialchars($post['first_name'] . ' ' . $post['last_name']); ?></small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td><span class="badge bg-light text-dark border"><?php echo htmlspecialchars($post['category_name'] ?? 'Non classé'); ?></span></td>
                                            <td>
                                                <?php if ($post['status'] === 'published'): ?>
                                                    <span class="badge bg-success-subtle text-success border border-success-subtle px-3 rounded-pill">Publié</span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle px-3 rounded-pill"><?php echo htmlspecialchars($post['status']); ?></span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <small class="text-muted"><i class="far fa-eye me-1"></i> <?php echo $post['views']; ?></small>
                                            </td>
                                            <td><small class="text-muted"><?php echo date('d/m/Y', strtotime($post['created_at'])); ?></small></td>
                                            <td class="text-end pe-4">
                                                <div class="btn-group">
                                                    <a href="article.php?slug=<?php echo htmlspecialchars($post['slug']); ?>" target="_blank" class="btn btn-sm btn-outline-secondary" title="Voir">
                                                        <i class="fas fa-external-link-alt"></i>
                                                    </a>
                                                    <a href="edit_post.php?id=<?php echo $post['id']; ?>" class="btn btn-sm btn-outline-primary" title="Modifier">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <form method="POST" class="d-inline" onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer cet article ?');">
                                                        <input type="hidden" name="delete_post_id" value="<?php echo $post['id']; ?>">
                                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Supprimer">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Onglet Commentaires -->
            <div class="tab-pane fade" id="comments" role="tabpanel">
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-4">Auteur</th>
                                        <th style="width: 40%;">Commentaire</th>
                                        <th>Article</th>
                                        <th>Statut</th>
                                        <th>Date</th>
                                        <th class="text-end pe-4">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if(empty($recentComments)): ?>
                                        <tr><td colspan="6" class="text-center py-4 text-muted">Aucun commentaire pour le moment.</td></tr>
                                    <?php else: ?>
                                        <?php foreach ($recentComments as $comment): ?>
                                            <tr>
                                                <td class="ps-4">
                                                    <div class="fw-bold">
                                                        <?php echo htmlspecialchars($comment['author_name']); ?>
                                                    </div>
                                                    <small class="text-muted"><?php echo htmlspecialchars($comment['author_email']); ?></small>
                                                </td>
                                                <td>
                                                    <div class="text-truncate" style="max-width: 300px;" title="<?php echo htmlspecialchars($comment['content']); ?>">
                                                        <?php echo htmlspecialchars($comment['content']); ?>
                                                    </div>
                                                </td>
                                                <td>
                                                    <small class="text-primary"><?php echo htmlspecialchars($comment['post_title']); ?></small>
                                                </td>
                                                <td>
                                                    <?php if ($comment['status'] === 'approved'): ?>
                                                        <span class="badge bg-success-subtle text-success">Approuvé</span>
                                                    <?php elseif ($comment['status'] === 'pending'): ?>
                                                        <span class="badge bg-warning-subtle text-warning">En attente</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-danger-subtle text-danger">Spam</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><small class="text-muted"><?php echo date('d/m H:i', strtotime($comment['created_at'])); ?></small></td>
                                                <td class="text-end pe-4">
                                                    <div class="btn-group">
                                                        <?php if($comment['status'] !== 'approved'): ?>
                                                            <form method="POST" class="d-inline">
                                                                <input type="hidden" name="approve_comment_id" value="<?php echo $comment['id']; ?>">
                                                                <button type="submit" class="btn btn-sm btn-success" title="Approuver">
                                                                    <i class="fas fa-check"></i>
                                                                </button>
                                                            </form>
                                                        <?php endif; ?>
                                                        <form method="POST" class="d-inline" onsubmit="return confirm('Supprimer ce commentaire ?');">
                                                            <input type="hidden" name="delete_comment_id" value="<?php echo $comment['id']; ?>">
                                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Supprimer">
                                                                <i class="fas fa-trash"></i>
                                                            </button>
                                                        </form>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
