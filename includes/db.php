<?php
// Utiliser SQLite pour le développement
$db_file = __DIR__ . '/../database.sqlite';
$pdo = new PDO("sqlite:$db_file");
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

// Créer la table users pour SQLite si elle n'existe pas
$query = "CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    first_name TEXT NOT NULL,
    last_name TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE,
    password TEXT,
    oauth_provider TEXT DEFAULT NULL,
    oauth_uid TEXT DEFAULT NULL,
    avatar TEXT DEFAULT NULL,
    is_admin INTEGER DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
)";
$pdo->exec($query);

// Créer la table courses si elle n'existe pas
$query = "CREATE TABLE IF NOT EXISTS courses (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    title TEXT NOT NULL,
    category TEXT NOT NULL,
    price_htg INTEGER NOT NULL,
    level TEXT NOT NULL,
    image_url TEXT NOT NULL,
    popular INTEGER DEFAULT 0,
    description TEXT NOT NULL,
    instructor TEXT NOT NULL DEFAULT 'Instructeur',
    duration TEXT NOT NULL DEFAULT 'N/A',
    language TEXT NOT NULL DEFAULT 'Français',
    certificate INTEGER DEFAULT 0,
    curriculum TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
)";
$pdo->exec($query);

// Créer la table blog_categories si elle n'existe pas
$query = "CREATE TABLE IF NOT EXISTS blog_categories (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL UNIQUE,
    slug TEXT NOT NULL UNIQUE,
    description TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
)";
$pdo->exec($query);

// Créer la table blog_posts si elle n'existe pas
$query = "CREATE TABLE IF NOT EXISTS blog_posts (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    title TEXT NOT NULL,
    slug TEXT NOT NULL UNIQUE,
    excerpt TEXT,
    content TEXT NOT NULL,
    featured_image TEXT,
    category_id INTEGER,
    author_id INTEGER NOT NULL,
    status TEXT DEFAULT 'draft', -- draft, published, archived
    views INTEGER DEFAULT 0,
    meta_title TEXT,
    meta_description TEXT,
    published_at DATETIME,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES blog_categories(id) ON DELETE SET NULL,
    FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE CASCADE
)";
$pdo->exec($query);

// Créer la table blog_tags si elle n'existe pas
$query = "CREATE TABLE IF NOT EXISTS blog_tags (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL UNIQUE,
    slug TEXT NOT NULL UNIQUE,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
)";
$pdo->exec($query);

// Créer la table blog_post_tags pour la relation many-to-many
$query = "CREATE TABLE IF NOT EXISTS blog_post_tags (
    post_id INTEGER NOT NULL,
    tag_id INTEGER NOT NULL,
    PRIMARY KEY (post_id, tag_id),
    FOREIGN KEY (post_id) REFERENCES blog_posts(id) ON DELETE CASCADE,
    FOREIGN KEY (tag_id) REFERENCES blog_tags(id) ON DELETE CASCADE
)";
$pdo->exec($query);

// Créer la table blog_comments
$query = "CREATE TABLE IF NOT EXISTS blog_comments (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    post_id INTEGER NOT NULL,
    user_id INTEGER,
    author_name TEXT, -- Pour les utilisateurs non connectés
    author_email TEXT, -- Pour les utilisateurs non connectés
    content TEXT NOT NULL,
    status TEXT DEFAULT 'pending', -- pending, approved, spam
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (post_id) REFERENCES blog_posts(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
)";
$pdo->exec($query);

// Créer la table blog_likes
$query = "CREATE TABLE IF NOT EXISTS blog_likes (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    post_id INTEGER NOT NULL,
    user_id INTEGER,
    ip_address TEXT, -- Pour éviter les likes multiples par les non-connectés
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE(post_id, user_id),
    FOREIGN KEY (post_id) REFERENCES blog_posts(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
)";
$pdo->exec($query);

// Créer la table blog_subscribers (Newsletter)
$query = "CREATE TABLE IF NOT EXISTS blog_subscribers (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    email TEXT NOT NULL UNIQUE,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    is_active INTEGER DEFAULT 1
)";
$pdo->exec($query);


// Insérer les catégories par défaut du blog
try {
    $stmt = $pdo->prepare("INSERT OR IGNORE INTO blog_categories (name, slug, description) VALUES (?, ?, ?)");
    $categories = [
        ['Développement Web', 'developpement-web', 'Tutoriels et actualités sur le développement web'],
        ['Design', 'design', 'Graphisme, UX/UI et design numérique'],
        ['IA & Machine Learning', 'ia-machine-learning', 'Intelligence artificielle et apprentissage automatique'],
        ['Cybersécurité', 'cybersecurite', 'Sécurité informatique et protection des données'],
        ['Cloud Computing', 'cloud-computing', 'Infrastructure cloud et services'],
        ['DevOps', 'devops', 'Déploiement, automatisation et gestion des infrastructures']
    ];
    
    foreach ($categories as $category) {
        $stmt->execute($category);
    }
} catch (Exception $e) {
    // Silencieux en cas d'erreurs d'insertion
}

// Fonction pour générer un slug à partir d'un titre
function generateSlug($title) {
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title)));
    return $slug;
}

// Fonction pour formater les dates
function formatDate($dateString) {
    $date = new DateTime($dateString);
    return $date->format('d F Y');
}

// Fonction pour tronquer le texte
function truncateText($text, $length = 150) {
    if (strlen($text) <= $length) {
        return $text;
    }
    return substr($text, 0, $length) . '...';
}

// Créer la table testimonials si elle n'existe pas
$query = "CREATE TABLE IF NOT EXISTS testimonials (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    email TEXT NOT NULL,
    company TEXT,
    position TEXT,
    message TEXT NOT NULL,
    rating INTEGER DEFAULT 5,
    status TEXT DEFAULT 'pending', -- pending, approved, rejected
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    approved_at DATETIME DEFAULT NULL
)";
$pdo->exec($query);

?>
