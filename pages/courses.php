<br> <br>
<?php
session_start();
$path_prefix = '../';
$page_title = 'Cours en Ligne | UnitySoftConnect';
require_once $path_prefix . 'includes/db.php';
if (!isset($pdo)) {
    die('Base de données indisponible');
}
$pdo->exec("CREATE TABLE IF NOT EXISTS courses (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    title TEXT NOT NULL,
    category TEXT NOT NULL,
    price_htg INTEGER NOT NULL,
    level TEXT NOT NULL,
    image_url TEXT NOT NULL,
    popular INTEGER DEFAULT 0,
    description TEXT NOT NULL
)");
$countStmt = $pdo->query("SELECT COUNT(*) as c FROM courses");
$hasData = ((int)$countStmt->fetch()['c']) > 0;
if (!$hasData) {
    $seed = [
        ['Adobe Photoshop + Canva','Graphic Design',3500,'Débutant','https://images.unsplash.com/photo-1561070791-2526d30994b5?auto=format&fit=crop&w=800&q=80',1,'Pratique guidée et projets réels'],
        ['Adobe Photoshop + Adobe Illustrator','Graphic Design',4500,'Intermédiaire','https://images.unsplash.com/photo-1561070791-2526d30994b5?auto=format&fit=crop&w=800&q=80',1,'Techniques avancées et workflow pro'],
        ['HTML & CSS + Intro PHP','Website',6500,'Débutant','https://images.unsplash.com/photo-1555066931-4365d14bab8c?auto=format&fit=crop&w=800&q=80',1,'Fondamentaux du web et initiation à PHP'],
        ['HTML & CSS + Intro PHP + JavaScript','Website',7500,'Intermédiaire','https://images.unsplash.com/photo-1555066931-4365d14bab8c?auto=format&fit=crop&w=800&q=80',1,'Bases JS et intégration dynamique'],
        ['Intro au Python: Syntaxe, structures, modules, POO','Intro au Python',3500,'Débutant','https://images.unsplash.com/photo-1512941937669-90a1b58e7e9c?auto=format&fit=crop&w=800&q=80',1,'Collections, modules et bases POO'],
        ['All in One: Tous les packages','All in One',17500,'Tous niveaux','https://images.unsplash.com/photo-1600880292203-757bb62b4baf?auto=format&fit=crop&w=800&q=80',1,'Parcours complet avec accès prioritaire'],
        ['UX/UI Design avec Figma','Design',229,'Intermédiaire','https://images.unsplash.com/photo-1558618666-fcd25c85cd64?auto=format&fit=crop&w=800&q=80',0,'Concevoir des interfaces intuitives'],
        ['Marketing Digital & SEO','Marketing',199,'Intermédiaire','https://images.unsplash.com/photo-1460925895917-afdab827c52f?auto=format&fit=crop&w=800&q=80',0,'SEO, social media et publicité en ligne'],
        ['Data Science & IA','Data',399,'Avancé','https://images.unsplash.com/photo-1551288049-bebda4e38f71?auto=format&fit=crop&w=800&q=80',0,'Analyse de données et machine learning']
    ];
    $ins = $pdo->prepare("INSERT INTO courses (title,category,price_htg,level,image_url,popular,description) VALUES (?,?,?,?,?,?,?)");
    foreach ($seed as $s) { $ins->execute($s); }
}

// Fonction pour obtenir le nombre de participants pour un cours
function getCourseParticipantCount($pdo, $courseId) {
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM course_enrollments WHERE course_id = ? AND payment_status = 'completed'");
        $stmt->execute([$courseId]);
        return (int)$stmt->fetch()['count'];
    } catch (Exception $e) {
        return 0;
    }
}

// Fonction pour vérifier si l'utilisateur est inscrit à un cours
function isUserEnrolledInCourse($pdo, $userId, $courseId) {
    if (!$userId || !$courseId) {
        return false;
    }
    
    try {
        $stmt = $pdo->prepare("SELECT id FROM course_enrollments WHERE user_id = ? AND course_id = ? AND (payment_status = 'completed' OR payment_status = 'pending' OR payment_status = 'processing')");
        $stmt->execute([$userId, $courseId]);
        if ($stmt->rowCount() > 0) {
            return true;
        }
        $stmt2 = $pdo->prepare("SELECT id FROM enrollments WHERE user_id = ? AND course_id = ? AND status = 'active'");
        $stmt2->execute([$userId, $courseId]);
        return $stmt2->rowCount() > 0;
    } catch (Exception $e) {
        error_log("Erreur lors de la vérification de l'inscription: " . $e->getMessage());
        return false;
    }
}

$popular = $pdo->query("SELECT id, title, category, price_htg, level, image_url, popular, description, instructor, duration, language, certificate, curriculum FROM courses WHERE popular=1 ORDER BY id LIMIT 6")->fetchAll();
$all = $pdo->query("SELECT id, title, category, price_htg, level, image_url, popular, description, instructor, duration, language, certificate, curriculum FROM courses ORDER BY id DESC")->fetchAll();
$cats = $pdo->query("SELECT DISTINCT category FROM courses ORDER BY category")->fetchAll(PDO::FETCH_COLUMN);

// Récupérer l'ID de l'utilisateur connecté
$userId = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;

include $path_prefix . 'includes/header.php';
?>
<main>
    <section class="py-5 bg-light">
        <div class="container">
            <div class="row">
                <div class="col-12 text-center mb-4">
                    <h2 class="section-title">Cours en Ligne</h2>
                    <p class="lead">Populaires en ce moment</p>
                </div>
            </div>
            <div class="row g-4">
                <?php foreach ($popular as $c): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card h-100 border-0 shadow-sm">
                        <img src="<?php echo htmlspecialchars($c['image_url']); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($c['title']); ?>" referrerpolicy="no-referrer" crossorigin="anonymous" onerror="this.src='/favicon.ico'">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="badge bg-dark"><?php echo htmlspecialchars($c['category']); ?></span>
                                <span class="badge bg-secondary"><?php echo htmlspecialchars($c['level']); ?></span>
                            </div>
                            <h5 class="card-title"><?php echo htmlspecialchars($c['title']); ?></h5>
                            <p class="card-text text-muted"><?php echo htmlspecialchars($c['description']); ?></p>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-primary fw-bold"><?php echo number_format($c['price_htg'],0,' ',' '); ?> HTG</span>
                                <?php if ($userId && isUserEnrolledInCourse($pdo, $userId, $c['id'])): ?>
                                    <a class="btn btn-sm btn-success" href="<?php echo $path_prefix; ?>pages/course_enrollment.php?course_id=<?php echo (int)$c['id']; ?>">Accéder au cours</a>
                                <?php else: ?>
                                    <?php if ($userId): ?>
                                        <a class="btn btn-sm btn-outline-primary" href="<?php echo $path_prefix; ?>pages/enroll.php?course_id=<?php echo (int)$c['id']; ?>">S'inscrire</a>
                                    <?php else: ?>
                                        <a class="btn btn-sm btn-outline-primary" href="#" onclick="openLoginModal(<?php echo (int)$c['id']; ?>); return false;">S'inscrire</a>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                            <div class="mt-2 small text-muted">
                                En ligne ou en présentiel
                                <?php 
                                $participantCount = getCourseParticipantCount($pdo, $c['id']);
                                if ($participantCount > 0): 
                                ?>
                                    • <?php echo $participantCount; ?> participant<?php echo $participantCount > 1 ? 's' : ''; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <section class="py-4">
        <div class="container">
            <div class="row">
                <div class="col-12 text-center mb-4">
                    <h3 class="h5">Tous les cours</h3>
                    <div class="course-filters mt-3">
                        <button class="filter-btn active" data-filter="all">Tous</button>
                        <?php foreach ($cats as $cat): ?>
                        <button class="filter-btn" data-filter="<?php echo htmlspecialchars($cat); ?>"><?php echo htmlspecialchars($cat); ?></button>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <div class="row g-4" id="courseList">
                <?php foreach ($all as $c): ?>
                <div class="col-md-6 col-lg-4 course-item" data-category="<?php echo htmlspecialchars($c['category']); ?>">
                    <div class="card h-100 border-0 shadow-sm">
                        <img src="<?php echo htmlspecialchars($c['image_url']); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($c['title']); ?>" referrerpolicy="no-referrer" crossorigin="anonymous" onerror="this.src='/favicon.ico'">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="badge bg-dark"><?php echo htmlspecialchars($c['category']); ?></span>
                                <span class="badge bg-secondary"><?php echo htmlspecialchars($c['level']); ?></span>
                            </div>
                            <h5 class="card-title"><?php echo htmlspecialchars($c['title']); ?></h5>
                            <p class="card-text text-muted"><?php echo htmlspecialchars($c['description']); ?></p>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-primary fw-bold"><?php echo is_numeric($c['price_htg']) ? number_format($c['price_htg'],0,' ',' ') . ' HTG' : htmlspecialchars($c['price_htg']); ?></span>
                                <?php if ($userId && isUserEnrolledInCourse($pdo, $userId, $c['id'])): ?>
                                    <a class="btn btn-sm btn-success" href="<?php echo $path_prefix; ?>pages/course_enrollment.php?course_id=<?php echo (int)$c['id']; ?>">Accéder au cours</a>
                                <?php else: ?>
                                    <?php if ($userId): ?>
                                        <a class="btn btn-sm btn-outline-primary" href="<?php echo $path_prefix; ?>pages/enroll.php?course_id=<?php echo (int)$c['id']; ?>">S'inscrire</a>
                                    <?php else: ?>
                                        <a class="btn btn-sm btn-outline-primary" href="#" onclick="openLoginModal(<?php echo (int)$c['id']; ?>); return false;">S'inscrire</a>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                            <?php 
                            $participantCount = getCourseParticipantCount($pdo, $c['id']);
                            if ($participantCount > 0): 
                            ?>
                            <div class="mt-2 small text-muted">
                                <?php echo $participantCount; ?> participant<?php echo $participantCount > 1 ? 's' : ''; ?>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
</main>
<?php include $path_prefix . 'includes/footer.php'; ?>
