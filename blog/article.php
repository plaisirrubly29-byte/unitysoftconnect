<?php
$path_prefix = "../";
require_once '../includes/db.php';
session_start();

$slug = $_GET['slug'] ?? null;
$error = '';
$success = '';

if (!$slug) {
    header('Location: index.php');
    exit;
}

try {
    // 1. Récupérer l'article
    $stmt = $pdo->prepare("SELECT p.*, u.first_name, u.last_name, u.email as author_email, c.name as category_name, c.slug as category_slug 
                          FROM blog_posts p 
                          LEFT JOIN users u ON p.author_id = u.id 
                          LEFT JOIN blog_categories c ON p.category_id = c.id 
                          WHERE p.slug = ? AND p.status = 'published'");
    $stmt->execute([$slug]);
    $post = $stmt->fetch();

    if (!$post) {
        http_response_code(404);
        $page_title = "Article non trouvé";
        require_once '../includes/header.php';
        echo '<div class="container mt-5 text-center py-5"><div class="alert alert-warning d-inline-block">Cet article n\'existe pas ou a été supprimé.</div><br><a href="index.php" class="btn btn-primary mt-3">Retour au blog</a></div>';
        require_once '../includes/footer.php';
        exit;
    }

    // 2. Traitement du formulaire de commentaire
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_comment'])) {
        $comment_content = trim($_POST['comment']);
        $user_id = $_SESSION['user_id'] ?? null;
        
        // Si l'utilisateur est connecté, on récupère ses infos pour remplir author_name et author_email
        if ($user_id) {
            // Récupérer les infos de l'utilisateur depuis la base de données pour être sûr
            $stmtUser = $pdo->prepare("SELECT first_name, last_name, email FROM users WHERE id = ?");
            $stmtUser->execute([$user_id]);
            $currentUser = $stmtUser->fetch();
            
            if ($currentUser) {
                $author_name = $currentUser['first_name'] . ' ' . $currentUser['last_name'];
                $author_email = $currentUser['email'];
            } else {
                // Fallback si l'utilisateur n'est pas trouvé (session invalide ?)
                $author_name = $_SESSION['first_name'] ?? 'Utilisateur';
                $author_email = $_SESSION['email'] ?? '';
            }
        } else {
            // Visiteur non connecté
            $author_name = $_POST['author_name'] ?? null;
            $author_email = $_POST['author_email'] ?? null;
        }

        if (empty($comment_content)) {
            $error = "Le commentaire ne peut pas être vide.";
        } elseif (!$user_id && (empty($author_name) || empty($author_email))) {
            $error = "Veuillez renseigner votre nom et email.";
        } else {
            // Insertion
            $sql = "INSERT INTO blog_comments (post_id, user_id, author_name, author_email, content, status) VALUES (?, ?, ?, ?, ?, 'approved')";
            $stmtInsert = $pdo->prepare($sql);
            $stmtInsert->execute([$post['id'], $user_id, $author_name, $author_email, $comment_content]);
            $success = "Votre commentaire a été publié avec succès !";
        }
    }

    // 3. Incrémenter les vues (avec cookie simple pour éviter +1 à chaque refresh)
    if (!isset($_COOKIE['viewed_post_' . $post['id']])) {
        $pdo->prepare("UPDATE blog_posts SET views = views + 1 WHERE id = ?")->execute([$post['id']]);
        setcookie('viewed_post_' . $post['id'], '1', time() + 86400, "/"); // 24h
        $post['views']++; // Mettre à jour pour l'affichage actuel
    }

    // 4. Récupérer les commentaires
    $stmtComments = $pdo->prepare("SELECT c.*, u.first_name, u.last_name 
                                  FROM blog_comments c 
                                  LEFT JOIN users u ON c.user_id = u.id 
                                  WHERE c.post_id = ? AND c.status = 'approved' 
                                  ORDER BY c.created_at DESC");
    $stmtComments->execute([$post['id']]);
    $comments = $stmtComments->fetchAll();

    // 5. Récupérer le nombre de likes
    $likesCount = $pdo->prepare("SELECT COUNT(*) FROM blog_likes WHERE post_id = ?")->execute([$post['id']]); // Erreur ici: execute retourne bool
    // Correction:
    $stmtLikes = $pdo->prepare("SELECT COUNT(*) FROM blog_likes WHERE post_id = ?");
    $stmtLikes->execute([$post['id']]);
    $likesCount = $stmtLikes->fetchColumn();

    // Vérifier si l'utilisateur actuel a liké
    $userHasLiked = false;
    if (isset($_SESSION['user_id'])) {
        $checkLike = $pdo->prepare("SELECT id FROM blog_likes WHERE post_id = ? AND user_id = ?");
        $checkLike->execute([$post['id'], $_SESSION['user_id']]);
        $userHasLiked = $checkLike->fetch() ? true : false;
    } else {
        $checkLike = $pdo->prepare("SELECT id FROM blog_likes WHERE post_id = ? AND ip_address = ? AND user_id IS NULL");
        $checkLike->execute([$post['id'], $_SERVER['REMOTE_ADDR']]);
        $userHasLiked = $checkLike->fetch() ? true : false;
    }

    // 6. Articles similaires (même catégorie, exclure l'actuel)
    $stmtRelated = $pdo->prepare("SELECT title, slug, featured_image, published_at, views 
                                 FROM blog_posts 
                                 WHERE category_id = ? AND id != ? AND status = 'published' 
                                 ORDER BY published_at DESC LIMIT 3");
    $stmtRelated->execute([$post['category_id'], $post['id']]);
    $relatedPosts = $stmtRelated->fetchAll();

    $page_title = $post['title'];
    $page_description = $post['excerpt'];

} catch (Exception $e) {
    die("Erreur système : " . $e->getMessage());
}

require_once '../includes/header.php';
?>

<main class="bg-white">
    <!-- En-tête de l'article -->
    <div class="container pt-5">
        <div class="blog-post-header animate-fadeInUp">
            <?php if ($post['category_name']): ?>
                <a href="index.php?category=<?php echo $post['category_slug']; ?>" class="post-category-badge">
                    <?php echo htmlspecialchars($post['category_name']); ?>
                </a>
            <?php endif; ?>
            
            <h1 class="post-main-title"><?php echo htmlspecialchars($post['title']); ?></h1>
            
            <div class="row justify-content-center">
                <div class="col-lg-10">
                    <?php if ($post['featured_image']): ?>
                        <img src="<?php echo htmlspecialchars($post['featured_image']); ?>" class="img-fluid rounded-4 shadow-sm w-100 mb-4" alt="<?php echo htmlspecialchars($post['title']); ?>">
                    <?php endif; ?>

                    <div class="post-meta-info">
                        <div class="author-section">
                            <div class="author-avatar-wrapper">
                                <div class="author-placeholder">
                                    <?php echo strtoupper(substr($post['first_name'], 0, 1) . substr($post['last_name'], 0, 1)); ?>
                                </div>
                            </div>
                            <div>
                                <span class="author-name"><?php echo htmlspecialchars($post['first_name'] . ' ' . $post['last_name']); ?></span>
                                <div class="post-dates-info">
                                    <span>Publié le <?php echo date('d M Y', strtotime($post['published_at'])); ?></span>
                                </div>
                            </div>
                        </div>

                        <div class="post-social-stats">
                            <div class="views-counter">
                                <i class="far fa-eye"></i> <?php echo number_format($post['views']); ?> vues
                            </div>
                            <div class="social-sharing">
                                <span>Partager :</span>
                                <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo $shareUrl; ?>" target="_blank" class="share-button share-facebook" title="Partager sur Facebook">
                                    <i class="fab fa-facebook-f"></i>
                                </a>
                                <a href="https://twitter.com/intent/tweet?url=<?php echo $shareUrl; ?>&text=<?php echo $shareTitle; ?>" target="_blank" class="share-button share-twitter" title="Partager sur Twitter">
                                    <i class="fab fa-twitter"></i>
                                </a>
                                <a href="https://www.linkedin.com/shareArticle?mini=true&url=<?php echo $shareUrl; ?>&title=<?php echo $shareTitle; ?>" target="_blank" class="share-button share-linkedin" title="Partager sur LinkedIn">
                                    <i class="fab fa-linkedin-in"></i>
                                </a>
                                <a href="https://api.whatsapp.com/send?text=<?php echo $shareTitle . '%20' . $shareUrl; ?>" target="_blank" class="share-button share-whatsapp" title="Partager sur WhatsApp">
                                    <i class="fab fa-whatsapp"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Contenu -->
    <div class="container pb-5">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <article class="post-content-wrapper animate-fadeIn">
                    <?php if ($post['excerpt']): ?>
                        <div class="post-lead">
                            <?php echo htmlspecialchars($post['excerpt']); ?>
                        </div>
                    <?php endif; ?>

                    <div class="post-body-content">
                        <?php echo $post['content']; ?>
                    </div>

                    <!-- Partage en bas d'article -->
                    <div class="d-flex align-items-center justify-content-between mt-5 py-4 border-top border-bottom">
                        <div class="fw-bold me-3">Cet article vous a plu ? Partagez-le !</div>
                        <div class="social-sharing">
                            <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo $shareUrl; ?>" target="_blank" class="share-button share-facebook" title="Partager sur Facebook">
                                <i class="fab fa-facebook-f"></i>
                            </a>
                            <a href="https://twitter.com/intent/tweet?url=<?php echo $shareUrl; ?>&text=<?php echo $shareTitle; ?>" target="_blank" class="share-button share-twitter" title="Partager sur Twitter">
                                <i class="fab fa-twitter"></i>
                            </a>
                            <a href="https://www.linkedin.com/shareArticle?mini=true&url=<?php echo $shareUrl; ?>&title=<?php echo $shareTitle; ?>" target="_blank" class="share-button share-linkedin" title="Partager sur LinkedIn">
                                <i class="fab fa-linkedin-in"></i>
                            </a>
                            <a href="https://api.whatsapp.com/send?text=<?php echo $shareTitle . '%20' . $shareUrl; ?>" target="_blank" class="share-button share-whatsapp" title="Partager sur WhatsApp">
                                <i class="fab fa-whatsapp"></i>
                            </a>
                        </div>
                    </div>

                    <!-- Section Likes -->
                    <div class="d-flex justify-content-center mt-5 mb-5">
                        <button id="likeBtn" class="btn btn-outline-danger btn-lg rounded-pill px-4 d-flex align-items-center gap-2 <?php echo $userHasLiked ? 'active' : ''; ?>" onclick="toggleLike(<?php echo $post['id']; ?>)">
                            <i class="<?php echo $userHasLiked ? 'fas' : 'far'; ?> fa-heart"></i> 
                            <span id="likesCount"><?php echo $likesCount; ?></span> J'aime
                        </button>
                    </div>

                    <hr class="my-5">

                    <!-- Section Commentaires -->
                    <div class="comments-section" id="comments">
                        <h3 class="mb-4"><i class="far fa-comments me-2"></i>Commentaires (<?php echo count($comments); ?>)</h3>

                        <?php if ($success): ?>
                            <div class="alert alert-success"><?php echo $success; ?></div>
                        <?php endif; ?>
                        <?php if ($error): ?>
                            <div class="alert alert-danger"><?php echo $error; ?></div>
                        <?php endif; ?>

                        <!-- Formulaire -->
                        <div class="card border-0 shadow-sm mb-5 bg-light">
                            <div class="card-body p-4">
                                <h5 class="card-title mb-3">Laisser un commentaire</h5>
                                <form action="" method="POST">
                                    <?php if (!isset($_SESSION['user_id'])): ?>
                                        <div class="mb-3">
                                            <p class="small text-muted mb-2">
                                                Vous commentez en tant qu'invité. 
                                                <a href="#" class="fw-bold text-decoration-none" data-bs-toggle="modal" data-bs-target="#loginModal">Connectez-vous</a> 
                                                pour sauvegarder vos interactions.
                                            </p>
                                        </div>
                                        <div class="row mb-3">
                                            <div class="col-md-6">
                                                <input type="text" name="author_name" class="form-control" placeholder="Votre nom" required>
                                            </div>
                                            <div class="col-md-6">
                                                <input type="email" name="author_email" class="form-control" placeholder="Votre email" required>
                                            </div>
                                        </div>
                                    <?php else: ?>
                                        <div class="mb-3 text-muted">
                                            Connecté en tant que <strong><?php echo htmlspecialchars($_SESSION['first_name'] ?? 'Utilisateur'); ?></strong>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <div class="mb-3">
                                        <textarea name="comment" class="form-control" rows="3" placeholder="Votre message..." required></textarea>
                                    </div>
                                    <button type="submit" name="submit_comment" class="btn btn-primary px-4 rounded-pill">Publier</button>
                                </form>
                            </div>
                        </div>

                        <!-- Liste des commentaires -->
                        <div class="comments-list">
                            <?php if (empty($comments)): ?>
                                <p class="text-muted text-center py-3">Soyez le premier à commenter cet article !</p>
                            <?php else: ?>
                                <?php foreach ($comments as $comment): ?>
                                    <div class="d-flex gap-3 mb-4 animate-fadeIn">
                                        <div class="flex-shrink-0">
                                            <div class="rounded-circle bg-secondary d-flex align-items-center justify-content-center text-white fw-bold" style="width: 50px; height: 50px;">
                                                <?php 
                                                $name = $comment['author_name'];
                                                echo strtoupper(substr($name, 0, 1)); 
                                                ?>
                                            </div>
                                        </div>
                                        <div class="flex-grow-1">
                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                <h6 class="fw-bold mb-0"><?php echo htmlspecialchars($name); ?></h6>
                                                <small class="text-muted"><?php echo date('d M Y à H:i', strtotime($comment['created_at'])); ?></small>
                                            </div>
                                            <p class="mb-0 text-secondary"><?php echo nl2br(htmlspecialchars($comment['content'])); ?></p>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                </article>
            </div>
        </div>
    </div>

    <!-- Articles Similaires -->
    <?php if (!empty($relatedPosts)): ?>
    <section class="related-posts-section">
        <div class="container">
            <h2 class="section-heading">Dans la même catégorie</h2>
            <div class="row g-4 justify-content-center mt-4">
                <?php foreach ($relatedPosts as $related): ?>
                    <div class="col-md-4">
                        <div class="related-post-card">
                            <div class="related-post-meta mb-2">
                                <span class="related-post-category"><?php echo htmlspecialchars($post['category_name']); ?></span>
                                <span><i class="far fa-calendar"></i> <?php echo date('d/m', strtotime($related['published_at'])); ?></span>
                            </div>
                            <h3 class="related-post-title">
                                <a href="article.php?slug=<?php echo htmlspecialchars($related['slug']); ?>">
                                    <?php echo htmlspecialchars($related['title']); ?>
                                </a>
                            </h3>
                            <?php if ($related['featured_image']): ?>
                                <a href="article.php?slug=<?php echo htmlspecialchars($related['slug']); ?>">
                                    <img src="<?php echo htmlspecialchars($related['featured_image']); ?>" class="img-fluid rounded mb-3" style="height: 150px; width: 100%; object-fit: cover;" alt="<?php echo htmlspecialchars($related['title']); ?>">
                                </a>
                            <?php endif; ?>
                            <a href="article.php?slug=<?php echo htmlspecialchars($related['slug']); ?>" class="text-primary fw-bold text-decoration-none small">
                                Lire la suite &rarr;
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

</main>

<script>
function toggleLike(postId) {
    const btn = document.getElementById('likeBtn');
    const icon = btn.querySelector('i');
    const countSpan = document.getElementById('likesCount');
    
    // Animation visuelle immédiate
    btn.classList.add('disabled');
    
    fetch('like_post.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ post_id: postId })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            countSpan.textContent = data.count;
            if (data.action === 'liked') {
                btn.classList.add('active', 'btn-danger');
                btn.classList.remove('btn-outline-danger');
                icon.classList.remove('far');
                icon.classList.add('fas');
            } else {
                btn.classList.remove('active', 'btn-danger');
                btn.classList.add('btn-outline-danger');
                icon.classList.remove('fas');
                icon.classList.add('far');
            }
        }
        btn.classList.remove('disabled');
    })
    .catch(error => {
        console.error('Error:', error);
        btn.classList.remove('disabled');
    });
}
</script>

<style>
/* Animations et styles spécifiques */
.author-placeholder {
    background-color: #e9ecef;
    color: #6c757d;
    font-weight: bold;
    display: flex;
    align-items: center;
    justify-content: center;
    width: 100%;
    height: 100%;
    border-radius: 50%;
    font-size: 1.5rem;
}

#likeBtn {
    transition: all 0.3s ease;
}
#likeBtn:hover {
    transform: scale(1.05);
}
#likeBtn.active {
    background-color: #dc3545;
    color: white;
    border-color: #dc3545;
}
</style>

<?php require_once '../includes/footer.php'; ?>
