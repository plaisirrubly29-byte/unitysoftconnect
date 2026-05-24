
<br> <br>
<?php
$page_title = "Blog - UnitySoftConnect";
$page_description = "Découvrez nos derniers articles sur la technologie, le développement web et l'innovation.";
$path_prefix = "../";

// Définir l'URL de base pour les liens de partage
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'];
$baseUrl = $protocol . '://' . $host . '/blog';

require_once __DIR__ . '/../includes/db.php';

// Fonction pour tronquer le texte
function truncate($text, $chars = 150) {
    if (strlen($text) <= $chars) {
        return $text;
    }
    $text = $text . " ";
    $text = substr($text, 0, $chars);
    $text = substr($text, 0, strrpos($text, ' '));
    return $text . "...";
}

// Gestion de la recherche
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$category_filter = isset($_GET['category']) ? trim($_GET['category']) : '';

// Récupérer les catégories
try {
    $stmt = $pdo->query("SELECT * FROM blog_categories ORDER BY name ASC");
    $categories = $stmt->fetchAll();
} catch (Exception $e) {
    $categories = [];
}

// Construction de la requête pour les articles
$query = "SELECT p.*, u.first_name, u.last_name, c.name as category_name, c.slug as category_slug 
          FROM blog_posts p 
          LEFT JOIN users u ON p.author_id = u.id 
          LEFT JOIN blog_categories c ON p.category_id = c.id 
          WHERE p.status = 'published'";
$params = [];

if ($search) {
    $query .= " AND (p.title LIKE ? OR p.content LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($category_filter) {
    $query .= " AND c.slug = ?";
    $params[] = $category_filter;
}

$query .= " ORDER BY p.published_at DESC";

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 9;
$offset = ($page - 1) * $perPage;

// Compter le total pour la pagination
try {
    // Version simplifiée pour SQLite/MySQL
    $countStmt = $pdo->prepare(str_replace('SELECT p.*, u.first_name, u.last_name, c.name as category_name, c.slug as category_slug', 'SELECT COUNT(*)', $query));
    $countStmt->execute($params);
    $totalPosts = $countStmt->fetchColumn();
    $totalPages = ceil($totalPosts / $perPage);
} catch (Exception $e) {
    $totalPosts = 0;
    $totalPages = 1;
}

// Ajouter LIMIT et OFFSET
$query .= " LIMIT ? OFFSET ?";
$params[] = $perPage;
$params[] = $offset;

try {
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $posts = $stmt->fetchAll();
} catch (Exception $e) {
    $posts = [];
}

// Récupérer les stats globales pour le hero
try {
    $stats = [
        'posts' => $pdo->query("SELECT COUNT(*) FROM blog_posts WHERE status = 'published'")->fetchColumn(),
        'views' => $pdo->query("SELECT SUM(views) FROM blog_posts")->fetchColumn()
    ];
} catch (Exception $e) {
    $stats = ['posts' => 0, 'views' => 0];
}

require_once '../includes/header.php';
?>

<main>
    <!-- Hero Section -->
    <section class="blog-hero">
        <div class="blog-container">
            <div class="blog-hero-content animate-fadeInUp">
                <h1 class="blog-hero-title">Explorez l'Univers Tech</h1>
                <p class="blog-hero-subtitle">
                    Découvrez des articles approfondis, des tutoriels et les dernières tendances du monde numérique.
                </p>
                
                <!-- Barre de recherche -->
                <div class="row justify-content-center mb-4">
                    <div class="col-md-8 col-lg-6">
                        <form action="" method="GET" class="position-relative">
                            <input type="text" name="search" class="form-control form-control-lg rounded-pill ps-5 py-3 border-0 shadow-sm" placeholder="Rechercher un article, un sujet..." value="<?php echo htmlspecialchars($search); ?>">
                            <button type="submit" class="btn position-absolute top-50 end-0 translate-middle-y me-2 rounded-circle btn-primary" style="width: 40px; height: 40px; display: flex; align-items: center; justify-content: center;">
                                <i class="fas fa-search"></i>
                            </button>
                            <i class="fas fa-search position-absolute top-50 start-0 translate-middle-y ms-3 text-muted"></i>
                        </form>
                    </div>
                </div>

                <div class="blog-stats-bar">
                    <div class="stat-item">
                        <i class="fas fa-file-alt"></i>
                        <span><?php echo $stats['posts']; ?> Articles publiés</span>
                    </div>
                    <div class="stat-item">
                        <i class="fas fa-users"></i>
                        <span>+<?php echo number_format($stats['views']); ?> Lectures</span>
                    </div>
                    <div class="stat-item">
                        <i class="fas fa-pen-fancy"></i>
                        <span>Contenu Expert</span>
                    </div>
                </div>

                <?php if (isset($_SESSION['is_admin']) && $_SESSION['is_admin'] == 1): ?>
                <div class="mt-4">
                    <a href="edit_post.php" class="btn btn-warning btn-lg shadow-sm rounded-pill px-4">
                        <i class="fas fa-plus-circle me-2"></i>Rédiger un nouvel article
                    </a>
                    <a href="admin_pro.php" class="btn btn-outline-light btn-lg shadow-sm rounded-pill px-4 ms-2">
                        <i class="fas fa-cogs me-2"></i>Administration Blog
                    </a>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <div class="blog-container mb-5">
        <!-- Filtres par catégorie -->
        <div class="category-filters animate-fadeIn">
            <a href="index.php" class="filter-btn <?php echo !$category_filter ? 'active' : ''; ?>">
                <i class="fas fa-th-large"></i> Tout voir
            </a>
            <?php foreach ($categories as $cat): ?>
                <a href="index.php?category=<?php echo $cat['slug']; ?>" class="filter-btn <?php echo $category_filter === $cat['slug'] ? 'active' : ''; ?>">
                    <?php echo htmlspecialchars($cat['name']); ?>
                </a>
            <?php endforeach; ?>
        </div>

        <!-- Grille d'articles -->
        <?php if (empty($posts)): ?>
            <div class="text-center py-5">
                <div class="mb-3">
                    <i class="fas fa-search fa-3x text-muted"></i>
                </div>
                <h3>Aucun article trouvé</h3>
                <p class="text-muted">Essayez de modifier votre recherche ou vos filtres.</p>
                <a href="index.php" class="btn btn-primary mt-3">Voir tous les articles</a>
            </div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($posts as $post): ?>
                    <div class="col-md-6 col-lg-4 animate-fadeInUp">
                        <article class="blog-card h-100">
                            <div class="blog-card-image">
                                <a href="article.php?slug=<?php echo htmlspecialchars($post['slug']); ?>" class="d-block w-100 h-100">
                                    <?php if ($post['featured_image']): ?>
                                        <img src="<?php echo htmlspecialchars($post['featured_image']); ?>" alt="<?php echo htmlspecialchars($post['title']); ?>" loading="lazy">
                                    <?php else: 
                                        // Images par défaut basées sur la catégorie
                                        $defaultImages = [
                                            'developpement-web' => 'https://images.unsplash.com/photo-1461749280684-dccba630e2f6?w=800&h=600&fit=crop',
                                            'design' => 'https://images.unsplash.com/photo-1558655146-9f40138edfeb?w=800&h=600&fit=crop',
                                            'ia-machine-learning' => 'https://images.unsplash.com/photo-1555255707-c07966088b7b?w=800&h=600&fit=crop',
                                            'cybersecurite' => 'https://images.unsplash.com/photo-1550751827-4bd374c3f58b?w=800&h=600&fit=crop',
                                            'cloud-computing' => 'https://images.unsplash.com/photo-1451187580459-43490279c0fa?w=800&h=600&fit=crop',
                                            'devops' => 'https://images.unsplash.com/photo-1518432031352-d6fc5c10da5a?w=800&h=600&fit=crop'
                                        ];
                                        $categorySlug = $post['category_slug'] ?? 'default';
                                        $defaultImage = $defaultImages[$categorySlug] ?? 'https://images.unsplash.com/photo-1486312338219-ce68d2c6f44d?w=800&h=600&fit=crop';
                                    ?>
                                        <img src="<?php echo $defaultImage; ?>" alt="<?php echo htmlspecialchars($post['title']); ?>" loading="lazy">
                                    <?php endif; ?>
                                </a>
                                
                                <?php if ($post['category_name']): ?>
                                    <span class="blog-category-tag">
                                        <?php echo htmlspecialchars($post['category_name']); ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                            
                            <div class="blog-card-content">
                                <div class="blog-card-meta">
                                    <span><i class="far fa-calendar"></i> <?php echo date('d M Y', strtotime($post['published_at'])); ?></span>
                                    <span><i class="far fa-eye"></i> <?php echo $post['views']; ?></span>
                                </div>
                                
                                <h2 class="blog-card-title">
                                    <a href="article.php?slug=<?php echo htmlspecialchars($post['slug']); ?>">
                                        <?php echo htmlspecialchars($post['title']); ?>
                                    </a>
                                </h2>
                                
                                <p class="blog-card-excerpt">
                                    <?php echo htmlspecialchars($post['excerpt'] ?? truncate(strip_tags($post['content']))); ?>
                                </p>
                                
                                <div class="blog-card-footer d-flex justify-content-between align-items-center">
                                    <div class="author-mini d-flex align-items-center">
                                        <div class="bg-secondary rounded-circle d-flex align-items-center justify-content-center text-white" style="width: 30px; height: 30px; font-size: 0.8rem;" title="<?php echo htmlspecialchars($post['first_name'] . ' ' . $post['last_name']); ?>">
                                            <?php echo strtoupper(substr($post['first_name'], 0, 1) . substr($post['last_name'], 0, 1)); ?>
                                        </div>
                                    </div>
                                    
                                    <div class="d-flex align-items-center gap-2">
                                        <?php 
                                        $shareLink = $baseUrl . '/article.php?slug=' . $post['slug'];
                                        $encodedShareLink = urlencode($shareLink);
                                        $encodedTitle = urlencode($post['title']);
                                        ?>
                                        <div class="share-mini-actions d-flex gap-2 me-3">
                                            <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo $encodedShareLink; ?>" target="_blank" class="text-muted hover-primary" title="Partager sur Facebook"><i class="fab fa-facebook-f"></i></a>
                                            <a href="https://twitter.com/intent/tweet?url=<?php echo $encodedShareLink; ?>&text=<?php echo $encodedTitle; ?>" target="_blank" class="text-muted hover-info" title="Partager sur Twitter"><i class="fab fa-twitter"></i></a>
                                            <a href="https://www.linkedin.com/shareArticle?mini=true&url=<?php echo $encodedShareLink; ?>" target="_blank" class="text-muted hover-primary" title="Partager sur LinkedIn"><i class="fab fa-linkedin-in"></i></a>
                                            <button onclick="copyArticleLink('<?php echo $shareLink; ?>', this)" class="btn btn-link text-muted hover-success p-0 border-0" title="Copier le lien">
                                                <i class="fas fa-link"></i>
                                            </button>
                                        </div>
                                        <a href="article.php?slug=<?php echo htmlspecialchars($post['slug']); ?>" class="read-more-btn">
                                            Lire <i class="fas fa-arrow-right"></i>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <div class="blog-pagination">
                    <ul class="pagination">
                        <?php if ($page > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?php echo $page - 1; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $category_filter ? '&category=' . urlencode($category_filter) : ''; ?>">
                                    <i class="fas fa-chevron-left"></i>
                                </a>
                            </li>
                        <?php endif; ?>

                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $i; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $category_filter ? '&category=' . urlencode($category_filter) : ''; ?>">
                                    <?php echo $i; ?>
                                </a>
                            </li>
                        <?php endfor; ?>

                        <?php if ($page < $totalPages): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?php echo $page + 1; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $category_filter ? '&category=' . urlencode($category_filter) : ''; ?>">
                                    <i class="fas fa-chevron-right"></i>
                                </a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <!-- Newsletter Section -->
    <section class="py-5 bg-light position-relative overflow-hidden">
        <div class="container position-relative z-2">
            <div class="row justify-content-center text-center">
                <div class="col-lg-8">
                    <div class="bg-white p-5 rounded-4 shadow-lg border border-light">
                        <span class="badge bg-primary-subtle text-primary mb-3 px-3 py-2 rounded-pill">Restez informé</span>
                        <h2 class="fw-bold mb-3">Rejoignez notre Newsletter Tech</h2>
                        <p class="text-muted mb-4">Recevez chaque semaine une sélection des meilleurs articles, tutoriels et ressources pour booster vos compétences.</p>
                        
                        <form class="row g-2 justify-content-center" onsubmit="event.preventDefault(); alert('Merci de votre inscription ! (Fonctionnalité en démo)');">
                            <div class="col-md-7">
                                <input type="email" class="form-control form-control-lg bg-light border-0" placeholder="Votre adresse email professionnelle" required>
                            </div>
                            <div class="col-md-auto">
                                <button type="submit" class="btn btn-primary btn-lg w-100 fw-bold">
                                    S'abonner <i class="fas fa-paper-plane ms-2"></i>
                                </button>
                            </div>
                        </form>
                        <p class="small text-muted mt-3 mb-0"><i class="fas fa-lock me-1"></i> Pas de spam, désabonnement en un clic.</p>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Décoration d'arrière-plan -->
        <div class="position-absolute top-0 start-0 w-100 h-100 z-1" style="background-image: radial-gradient(#6366f1 1px, transparent 1px); background-size: 20px 20px; opacity: 0.1;"></div>
    </section>
</main>

<style>
/* Animations d'entrée */
@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translate3d(0, 30px, 0);
    }
    to {
        opacity: 1;
        transform: translate3d(0, 0, 0);
    }
}

.animate-fadeInUp {
    animation: fadeInUp 0.8s cubic-bezier(0.2, 0.8, 0.2, 1) forwards;
}

.animate-fadeIn {
    animation: fadeInUp 1s ease forwards;
    opacity: 0;
}

/* Styles pour les boutons de partage */
.share-mini-actions .hover-primary:hover {
    color: #0d6efd !important;
}

.share-mini-actions .hover-info:hover {
    color: #0dcaf0 !important;
}

.share-mini-actions .hover-success:hover {
    color: #198754 !important;
}

.share-mini-actions button {
    background: none !important;
    font-size: 0.9rem;
}

/* Animation pour le feedback de copie */
@keyframes copySuccess {
    0% { transform: scale(1); }
    50% { transform: scale(1.2); color: #198754; }
    100% { transform: scale(1); }
}

.copy-success {
    animation: copySuccess 0.6s ease;
}
</style>

<script>
// Fonction pour copier le lien d'un article
function copyArticleLink(url, button) {
    // Utiliser l'API Clipboard moderne si disponible
    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(url).then(function() {
            showCopyFeedback(button, true);
        }).catch(function() {
            // Fallback si l'API Clipboard échoue
            fallbackCopyTextToClipboard(url, button);
        });
    } else {
        // Fallback pour les navigateurs plus anciens
        fallbackCopyTextToClipboard(url, button);
    }
}

// Méthode de fallback pour copier le texte
function fallbackCopyTextToClipboard(text, button) {
    const textArea = document.createElement("textarea");
    textArea.value = text;
    textArea.style.position = "fixed";
    textArea.style.left = "-999999px";
    textArea.style.top = "-999999px";
    document.body.appendChild(textArea);
    textArea.focus();
    textArea.select();
    
    try {
        const successful = document.execCommand('copy');
        showCopyFeedback(button, successful);
    } catch (err) {
        showCopyFeedback(button, false);
    }
    
    document.body.removeChild(textArea);
}

// Afficher le feedback visuel après la copie
function showCopyFeedback(button, success) {
    const icon = button.querySelector('i');
    const originalClass = icon.className;
    
    if (success) {
        // Animation de succès
        icon.className = 'fas fa-check';
        button.classList.add('copy-success');
        button.title = 'Lien copié !';
        
        // Retour à l'état normal après 2 secondes
        setTimeout(() => {
            icon.className = originalClass;
            button.classList.remove('copy-success');
            button.title = 'Copier le lien';
        }, 2000);
    } else {
        // Animation d'erreur
        icon.className = 'fas fa-times';
        button.title = 'Erreur lors de la copie';
        
        // Retour à l'état normal après 2 secondes
        setTimeout(() => {
            icon.className = originalClass;
            button.title = 'Copier le lien';
        }, 2000);
    }
}
</script>

<?php require_once '../includes/footer.php'; ?>
