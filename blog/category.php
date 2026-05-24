<?php
$path_prefix = "../";
require_once '../includes/db.php';

$slug = $_GET['slug'] ?? null;

if (!$slug) {
    header('Location: index.php');
    exit;
}

// Récupérer la catégorie
try {
    $stmt = $pdo->prepare("SELECT * FROM blog_categories WHERE slug = ?");
    $stmt->execute([$slug]);
    $category = $stmt->fetch();

    if (!$category) {
        header('Location: index.php');
        exit;
    }

    // Récupérer les articles de la catégorie
    $stmt = $pdo->prepare("SELECT p.*, u.first_name, u.last_name 
                          FROM blog_posts p 
                          LEFT JOIN users u ON p.author_id = u.id 
                          WHERE p.category_id = ? AND p.status = 'published' 
                          ORDER BY p.published_at DESC");
    $stmt->execute([$category['id']]);
    $posts = $stmt->fetchAll();

} catch (Exception $e) {
    die("Erreur : " . $e->getMessage());
}

$page_title = $category['name'] . " - Blog";
$page_description = $category['description'];

// Fonction truncate (dupliquée, idéalement dans un helper)
function truncate($text, $chars = 200) {
    if (strlen($text) <= $chars) {
        return $text;
    }
    $text = $text . " ";
    $text = substr($text, 0, $chars);
    $text = substr($text, 0, strrpos($text, ' '));
    return $text . "...";
}

require_once '../includes/header.php';
?>

<main class="container mt-4">
    <div class="p-4 p-md-5 mb-4 rounded text-body-emphasis bg-body-secondary">
        <div class="col-lg-6 px-0">
            <h1 class="display-4 fst-italic"><?php echo htmlspecialchars($category['name']); ?></h1>
            <p class="lead my-3"><?php echo htmlspecialchars($category['description']); ?></p>
        </div>
    </div>

    <div class="row g-5">
        <div class="col-md-8">
            <h3 class="pb-4 mb-4 fst-italic border-bottom">Articles dans cette catégorie</h3>

            <?php if (empty($posts)): ?>
                <div class="alert alert-info">
                    Aucun article dans cette catégorie pour le moment.
                </div>
            <?php endif; ?>

            <?php foreach ($posts as $post): ?>
                <article class="blog-post mb-5">
                    <h2 class="display-5 link-body-emphasis mb-1">
                        <a href="article.php?slug=<?php echo htmlspecialchars($post['slug']); ?>" class="text-decoration-none text-body-emphasis">
                            <?php echo htmlspecialchars($post['title']); ?>
                        </a>
                    </h2>
                    <p class="blog-post-meta">
                        <?php echo date('d M Y', strtotime($post['published_at'])); ?> par 
                        <a href="#"><?php echo htmlspecialchars($post['first_name'] . ' ' . $post['last_name']); ?></a>
                    </p>

                    <p><?php echo htmlspecialchars($post['excerpt'] ?? truncate(strip_tags($post['content']))); ?></p>
                    <a href="article.php?slug=<?php echo htmlspecialchars($post['slug']); ?>" class="btn btn-outline-primary btn-sm">Lire l'article</a>
                </article>
                <hr>
            <?php endforeach; ?>
            
            <div class="mt-4">
                <a href="index.php" class="btn btn-outline-secondary">&larr; Retour à l'accueil du blog</a>
            </div>
        </div>
    </div>
</main>

<?php require_once '../includes/footer.php'; ?>
