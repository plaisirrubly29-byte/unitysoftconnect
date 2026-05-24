<br><br>
<?php
session_start();
$path_prefix = '';
require_once 'includes/db.php';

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

// Peupler la base si aucun cours n'existe
try {
    $countStmt = $pdo->query("SELECT COUNT(*) as c FROM courses");
    $hasCourses = ((int)$countStmt->fetch()['c']) > 0;
    if (!$hasCourses) {
        $ins = $pdo->prepare("INSERT INTO courses (title, category, price_htg, level, image_url, popular, description, instructor, duration, language, certificate, curriculum) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $seed = [
            ['Adobe Photoshop + Canva','Graphic Design',3500,'Débutant','https://images.unsplash.com/photo-1561070791-2526d30994b5?auto=format&fit=crop&w=800&q=80',1,'Pratique guidée et projets réels','Instructeur','6 heures','Français',1,""],
            ['Adobe Photoshop + Adobe Illustrator','Graphic Design',4500,'Intermédiaire','https://images.unsplash.com/photo-1561070791-2526d30994b5?auto=format&fit=crop&w=800&q=80',1,'Techniques avancées et workflow pro','Instructeur','8 heures','Français',1,""],
            ['HTML & CSS + Intro PHP','Website',6500,'Débutant','https://images.unsplash.com/photo-1555066931-4365d14bab8c?auto=format&fit=crop&w=800&q=80',1,'Fondamentaux du web et initiation à PHP','Instructeur','10 heures','Français',1,""],
            ['HTML & CSS + Intro PHP + JavaScript','Website',7500,'Intermédiaire','https://images.unsplash.com/photo-1555066931-4365d14bab8c?auto=format&fit=crop&w=800&q=80',1,'Bases JS et intégration dynamique','Instructeur','12 heures','Français',1,""],
            ['Intro au Python: Syntaxe, structures, modules, POO','Intro au Python',3500,'Débutant','https://images.unsplash.com/photo-1512941937669-90a1b58e7e9c?auto=format&fit=crop&w=800&q=80',1,'Collections, modules et bases POO','Instructeur','7 heures','Français',1,""],
            ['All in One: Tous les packages','All in One',17500,'Tous niveaux','https://images.unsplash.com/photo-1600880292203-757bb62b4baf?auto=format&fit=crop&w=800&q=80',1,'Parcours complet avec accès prioritaire','Instructeur','20 heures','Français',1,""],
            ['UX/UI Design avec Figma','Design',229,'Intermédiaire','https://images.unsplash.com/photo-1558618666-fcd25c85cd64?auto=format&fit=crop&w=800&q=80',0,'Concevoir des interfaces intuitives','Instructeur','6 heures','Français',1,""],
            ['Marketing Digital & SEO','Marketing',199,'Intermédiaire','https://images.unsplash.com/photo-1460925895917-afdab827c52f?auto=format&fit=crop&w=800&q=80',0,'SEO, social media et publicité en ligne','Instructeur','9 heures','Français',1,""],
            ['Data Science & IA','Data',399,'Avancé','https://images.unsplash.com/photo-1551288049-bebda4e38f71?auto=format&fit=crop&w=800&q=80',0,'Analyse de données et machine learning','Instructeur','15 heures','Français',1,""]
        ];
        foreach ($seed as $s) { $ins->execute($s); }
    }
} catch (Exception $e) {
    // Ignorer silencieusement si la base est inaccessible
}

// Récupérer les cours populaires depuis la base de données
$popularCourses = [];
if (isset($pdo)) {
    try {
        $stmt = $pdo->query("SELECT id, title, category, price_htg, level, image_url, popular, description, instructor, duration, language, certificate, curriculum FROM courses WHERE popular=1 ORDER BY id LIMIT 6");
        $popularCourses = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        // En cas d'erreur, on continue avec un tableau vide
        error_log("Erreur lors de la récupération des cours populaires: " . $e->getMessage());
    }
}

// Récupérer l'ID de l'utilisateur connecté
$userId = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;

include 'includes/header.php';
?>

<main>
<!-- Hero Section -->
<section class="hero modern-hero" id="accueil">
    <div class="hero-background">
        <div class="floating-shapes">
            <div class="shape shape-1"></div>
            <div class="shape shape-2"></div>
            <div class="shape shape-3"></div>
            <div class="shape shape-4"></div>
        </div>
    </div>
    <div class="container">
        <div class="row align-items-center min-vh-100">
            <div class="col-lg-6 animate-fadeInUp">
                <div class="hero-badge">
                    <span class="badge-icon"></span>
                    <span>Innovation • Créativité • Excellence</span>
                </div>
                <h1 class="modern-hero-title">
                    Transformons vos 
                    <span class="highlight-text">idées</span> 
                    en réalité 
                    <span class="highlight-text">digitale</span>
                </h1>
                <p class="modern-hero-subtitle">
                    Nous créons des expériences numériques exceptionnelles qui propulsent votre entreprise vers l'avenir. Design, développement, marketing - tout sous un même toit.
                </p>
                <div class="hero-cta-group">
                    <a href="#services" class="btn btn-modern-primary">
                        <span>Découvrir nos services</span>
                        <i class="fas fa-arrow-right"></i>
                    </a>
                    <a href="#apropos" class="btn btn-modern-secondary">
                        <i class="fas fa-play"></i>
                        <span>Voir notre histoire</span>
                    </a>
                    <?php if(!isset($_SESSION['user_id'])): ?>
                    <button class="btn btn-modern-cta" data-bs-toggle="modal" data-bs-target="#signupModal">
                        <span>Créer un compte</span>
                    </button>
                    <?php endif; ?>
                </div>
                <div class="hero-stats">
                    <div class="stat-item">
                        <span class="stat-number">150+</span>
                        <span class="stat-label">Projets réalisés</span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-number">98%</span>
                        <span class="stat-label">Clients satisfaits</span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-number">4+</span>
                        <span class="stat-label">Années d'expertise</span>
                    </div>
                </div>
            </div>
            <div class="col-lg-6 text-center">
                <div class="hero-visual">
                    <div class="main-image-container">
                        <img src="https://images.unsplash.com/photo-1531297484001-80022131f5a1?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80" class="main-hero-image" alt="Services technologiques">
                        <div class="floating-card card-1">
                            <i class="fas fa-code"></i>
                            <span>Développement</span>
                        </div>
                        <div class="floating-card card-2">
                            <i class="fas fa-palette"></i>
                            <span>Design</span>
                        </div>
                        <div class="floating-card card-3">
                            <i class="fas fa-rocket"></i>
                            <span>Marketing</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
    <!-- Services Section -->
    <section id="services" class="py-5">
        <div class="container">
            <div class="row">
                <div class="col-12 text-center mb-5">
                        <br> <br>
                    <h2 class="section-title">Nos Services</h2>
                    <p class="lead">Découvrez notre gamme complète de services technologiques</p>
                </div>
            </div>
            <div class="row g-4">
                <!-- Nouveaux services -->
                <div class="col-md-6 col-lg-4">
                    <div class="service-card">
                        <div class="service-icon">
                            <i class="fas fa-hospital"></i>
                        </div>
                        <h4>HospiNet</h4>
                        <p>Système d'interconnexion des hôpitaux et centres de santé en ligne développé par UnitySoftConnect pour une coordination médicale optimale.</p>
                        <a href="dashboard/Hospinet/index.php" class="btn btn-modern-cta">Explorer</a>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4">
                    <div class="service-card">
                        <div class="service-icon">
                            <i class="fas fa-bus"></i>
                        </div>
                        <h4>TransInter</h4>
                        <p>Système de gestion complet pour les compagnies de transport interurbains, assurant une organisation fluide et efficace.</p>
                        <a href="Projet_Transport_Interrubain/index.php" class="btn btn-modern-cta">Explorer</a>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4">
                    <div class="service-card">
                        <div class="service-icon">
                            <i class="fas fa-comments"></i>
                        </div>
                        <h4>Consultations Technologiques</h4>
                        <p>Services de conseil expert pour accompagner vos projets technologiques et optimiser vos solutions digitales.</p>
                        <a href="pages/coming-soon.php" class="btn btn-modern-cta">Explorer</a>
                    </div>
                </div>
                <!-- Services existants -->
                <div class="col-md-6 col-lg-4">
                    <div class="service-card">
                        <div class="service-icon">
                            <i class="fas fa-laptop-code"></i>
                        </div>
                        <h4>Développement Web</h4>
                        <p>Création de sites web et applications sur mesure, responsives et performantes avec les dernières technologies.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4">
                    <div class="service-card">
                        <div class="service-icon">
                            <i class="fas fa-palette"></i>
                        </div>
                        <h4>Design Graphique</h4>
                        <p>Conception d'identités visuelles percutantes, logos, maquettes et supports de communication professionnels.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4">
                    <div class="service-card">
                        <div class="service-icon">
                            <i class="fas fa-video"></i>
                        </div>
                        <h4>Montage Vidéo</h4>
                        <p>Production et montage vidéo professionnel pour vos campagnes publicitaires, événements et contenus digitaux.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4">
                    <div class="service-card">
                        <div class="service-icon">
                            <i class="fas fa-bullhorn"></i>
                        </div>
                        <h4>Marketing Digital</h4>
                        <p>Stratégies de marketing digital complètes pour augmenter votre visibilité et générer des leads qualifiés.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4">
                    <div class="service-card">
                        <div class="service-icon">
                            <i class="fas fa-graduation-cap"></i>
                        </div>
                        <h4>Cours en Ligne</h4>
                        <p>Formations en ligne de qualité sur les technologies émergentes, le design et le marketing digital.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4">
                    <div class="service-card">
                        <div class="service-icon">
                            <i class="fas fa-mobile-alt"></i>
                        </div>
                        <h4>Applications Mobiles</h4>
                        <p>Développement d'applications mobiles natives et hybrides pour iOS et Android avec interfaces intuitives.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section id="cours" class="py-5 bg-light">
        <div class="container">
            <div class="row">
                <div class="col-12 text-center mb-5">
                    <h2 class="section-title">Cours en Ligne</h2>
                    <p class="lead">Formez-vous aux technologies les plus demandées avec nos experts</p>
                    <?php if (!empty($popularCourses)): ?>
                    <div class="mt-4">
                        <h3 class="h5 mb-3">Populaires en ce moment</h3>
                        <div class="row g-4">
                            <?php foreach ($popularCourses as $course): ?>
                            <div class="col-md-6 col-lg-4">
                                <div class="card h-100 border-0 shadow-sm">
                                    <img src="<?php echo htmlspecialchars($course['image_url']); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($course['title']); ?>" referrerpolicy="no-referrer" crossorigin="anonymous" onerror="this.src='/favicon.ico'">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <span class="badge bg-dark"><?php echo htmlspecialchars($course['category']); ?></span>
                                            <span class="badge bg-secondary"><?php echo htmlspecialchars($course['level']); ?></span>
                                        </div>
                                        <h5 class="card-title"><?php echo htmlspecialchars($course['title']); ?></h5>
                                        <p class="card-text text-muted"><?php echo htmlspecialchars($course['description']); ?></p>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span class="text-primary fw-bold"><?php echo is_numeric($course['price_htg']) ? number_format($course['price_htg'],0,' ',' ') . ' HTG' : htmlspecialchars($course['price_htg']); ?></span>
                                            <?php if ($userId && isUserEnrolledInCourse($pdo, $userId, $course['id'])): ?>
                                                <a href="pages/course_enrollment.php?course_id=<?php echo (int)$course['id']; ?>" class="btn btn-sm btn-success">Accéder au cours</a>
                                            <?php else: ?>
                                                <?php if ($userId): ?>
                                                    <a href="pages/enroll.php?course_id=<?php echo (int)$course['id']; ?>" class="btn btn-sm btn-outline-primary">S'inscrire</a>
                                                <?php else: ?>
                                                    <a href="#" class="btn btn-sm btn-outline-primary" onclick="openLoginModal(<?php echo (int)$course['id']; ?>); return false;">S'inscrire</a>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        </div>
                                        <div class="mt-2 small text-muted">
                                            En ligne ou en présentiel
                                            <?php 
                                            $participantCount = getCourseParticipantCount($pdo, $course['id']);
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
                    <?php else: ?>
                    <div class="mt-4">
                        <h3 class="h5 mb-3">Populaires en ce moment</h3>
                        <div class="row g-4">
                            <div class="col-md-6 col-lg-4">
                                <div class="card h-100 border-0 shadow-sm">
                                    <img src="https://images.unsplash.com/photo-1561070791-2526d30994b5?auto=format&fit=crop&w=800&q=80" class="card-img-top" alt="Graphic Design Pack I">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <span class="badge bg-dark">Pack I</span>
                                            <span class="badge bg-secondary">Graphic Design</span>
                                        </div>
                                        <h5 class="card-title">Adobe Photoshop + Canva</h5>
                                        <ul class="small text-muted mb-3">
                                            <li>Pratique guidée</li>
                                            <li>Projets réels</li>
                                        </ul>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span class="text-primary fw-bold">3,500 HTG</span>
                                            <a href="#" class="btn btn-sm btn-outline-primary" onclick="openLoginModal(0); return false;">S'inscrire</a>
                                        </div>
                                        <div class="mt-2 small text-muted">En ligne ou en présentiel</div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6 col-lg-4">
                                <div class="card h-100 border-0 shadow-sm">
                                    <img src="https://images.unsplash.com/photo-1561070791-2526d30994b5?auto=format&fit=crop&w=800&q=80" class="card-img-top" alt="Graphic Design Pack II">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <span class="badge bg-dark">Pack II</span>
                                            <span class="badge bg-secondary">Graphic Design</span>
                                        </div>
                                        <h5 class="card-title">Adobe Photoshop + Adobe Illustrator</h5>
                                        <ul class="small text-muted mb-3">
                                            <li>Techniques avancées</li>
                                            <li>Workflow Pro</li>
                                        </ul>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span class="text-primary fw-bold">4,500 HTG</span>
                                            <a href="#" class="btn btn-sm btn-outline-primary" onclick="openLoginModal(0); return false;">S'inscrire</a>
                                        </div>
                                        <div class="mt-2 small text-muted">En ligne ou en présentiel</div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6 col-lg-4">
                                <div class="card h-100 border-0 shadow-sm">
                                    <img src="https://images.unsplash.com/photo-1555066931-4365d14bab8c?auto=format&fit=crop&w=800&q=80" class="card-img-top" alt="Website Pack III">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <span class="badge bg-dark">Pack III</span>
                                            <span class="badge bg-secondary">Website</span>
                                        </div>
                                        <h5 class="card-title">HTML & CSS + Intro PHP</h5>
                                        <ul class="small text-muted mb-3>
                                            <li>Fondamentaux Web</li>
                                            <li>Premiers pas en PHP</li>
                                        </ul>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span class="text-primary fw-bold">6,500 HTG</span>
                                            <a href="#" class="btn btn-sm btn-outline-primary" onclick="openLoginModal(0); return false;">S'inscrire</a>
                                        </div>
                                        <div class="mt-2 small text-muted">En ligne ou en présentiel</div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6 col-lg-4">
                                <div class="card h-100 border-0 shadow-sm">
                                    <img src="https://images.unsplash.com/photo-1555066931-4365d14bab8c?auto=format&fit=crop&w=800&q=80" class="card-img-top" alt="Website Pack IV">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <span class="badge bg-dark">Pack IV</span>
                                            <span class="badge bg-secondary">Website</span>
                                        </div>
                                        <h5 class="card-title">HTML & CSS + Intro PHP + JavaScript</h5>
                                        <ul class="small text-muted mb-3">
                                            <li>Front-end & bases JS</li>
                                            <li>Intégration dynamique</li>
                                        </ul>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span class="text-primary fw-bold">7,500 HTG</span>
                                            <a href="#" class="btn btn-sm btn-outline-primary" onclick="openLoginModal(0); return false;">S'inscrire</a>
                                        </div>
                                        <div class="mt-2 small text-muted">En ligne ou en présentiel</div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6 col-lg-4">
                                <div class="card h-100 border-0 shadow-sm">
                                    <img src="https://images.unsplash.com/photo-1512941937669-90a1b58e7e9c?auto=format&fit=crop&w=800&q=80" class="card-img-top" alt="Intro au Python Pack V">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <span class="badge bg-dark">Pack V</span>
                                            <span class="badge bg-secondary">Intro au Python</span>
                                        </div>
                                        <h5 class="card-title">Syntaxe, structures, modules, POO</h5>
                                        <ul class="small text-muted mb-3">
                                            <li>Collections & modules</li>
                                            <li>Bases POO</li>
                                        </ul>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span class="text-primary fw-bold">3,500 HTG</span>
                                            <a href="#" class="btn btn-sm btn-outline-primary" onclick="openLoginModal(0); return false;">S'inscrire</a>
                                        </div>
                                        <div class="mt-2 small text-muted">En ligne ou en présentiel</div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6 col-lg-4">
                                <div class="card h-100 border-0 shadow-sm">
                                    <img src="https://images.unsplash.com/photo-1600880292203-757bb62b4baf?auto=format&fit=crop&w=800&q=80" class="card-img-top" alt="All in One Pack VI">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <span class="badge bg-dark">Pack VI</span>
                                            <span class="badge bg-secondary">All in One</span>
                                        </div>
                                        <h5 class="card-title">Tous les packages</h5>
                                        <ul class="small text-muted mb-3">
                                            <li>Parcours complet</li>
                                            <li>Accès prioritaire</li>
                                        </ul>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span class="text-primary fw-bold">17,500 HTG</span>
                                            <a href="#" class="btn btn-sm btn-outline-primary" onclick="openLoginModal(0); return false;">S'inscrire</a>
                                        </div>
                                        <div class="mt-2 small text-muted">En ligne ou en présentiel</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <div class="course-filters mt-4">
                        <button class="filter-btn active" data-filter="all">Tous les cours</button>
                        <button class="filter-btn" data-filter="development">Développement</button>
                        <button class="filter-btn" data-filter="design">Design</button>
                        <button class="filter-btn" data-filter="marketing">Marketing</button>
                        <button class="filter-btn" data-filter="data">Data & IA</button>
                        <button class="filter-btn" data-filter="business">Business</button>
                    </div>
                </div>
            </div>
            <?php 
            // Récupérer tous les cours depuis la base de données
            $allCourses = [];
            if (isset($pdo)) {
                try {
                    $stmt = $pdo->query("SELECT id, title, category, price_htg, level, image_url, popular, description, instructor, duration, language, certificate, curriculum FROM courses ORDER BY id DESC");
                    $allCourses = $stmt->fetchAll(PDO::FETCH_ASSOC);
                } catch (Exception $e) {
                    // En cas d'erreur, on continue avec un tableau vide
                    error_log("Erreur lors de la récupération de tous les cours: " . $e->getMessage());
                }
            }
            
            if (!empty($allCourses)): 
            ?>
            <div class="row g-4">
                <?php foreach ($allCourses as $course): 
                    // Mapper les catégories aux catégories utilisées dans le filtre
                    $categoryMap = [
                        'Graphic Design' => 'design',
                        'Website' => 'development',
                        'Intro au Python' => 'development',
                        'All in One' => 'business'
                    ];
                    $filterCategory = isset($categoryMap[$course['category']]) ? $categoryMap[$course['category']] : 'development';
                ?>
                <div class="col-md-6 col-lg-4 course-item" data-category="<?php echo htmlspecialchars($filterCategory); ?>">
                    <div class="card h-100 border-0 shadow-sm">
                        <img src="<?php echo htmlspecialchars($course['image_url']); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($course['title']); ?>" referrerpolicy="no-referrer" crossorigin="anonymous" onerror="this.src='/favicon.ico'">
                        <div class="card-body">
                            <h5 class="card-title"><?php echo htmlspecialchars($course['title']); ?></h5>
                            <p class="card-text"><?php echo htmlspecialchars($course['description']); ?></p>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-primary fw-bold"><?php echo is_numeric($course['price_htg']) ? number_format($course['price_htg'],0,' ',' ') . ' HTG' : htmlspecialchars($course['price_htg']); ?></span>
                                <?php if ($userId && isUserEnrolledInCourse($pdo, $userId, $course['id'])): ?>
                                    <a href="pages/course_enrollment.php?course_id=<?php echo (int)$course['id']; ?>" class="btn btn-sm btn-success">Accéder au cours</a>
                                <?php else: ?>
                                    <?php if ($userId): ?>
                                        <a href="pages/enroll.php?course_id=<?php echo (int)$course['id']; ?>" class="btn btn-sm btn-outline-primary">S'inscrire</a>
                                    <?php else: ?>
                                        <a href="#" class="btn btn-sm btn-outline-primary" onclick="openLoginModal(<?php echo (int)$course['id']; ?>); return false;">S'inscrire</a>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="row g-4">
                <div class="col-md-6 col-lg-4 course-item" data-category="development">
                    <div class="card h-100 border-0 shadow-sm">
                        <img src="https://images.unsplash.com/photo-1555066931-4365d14bab8c?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80" class="card-img-top" alt="Développement Web">
                        <div class="card-body">
                            <h5 class="card-title">Développement Web Full Stack</h5>
                            <p class="card-text">Apprenez à créer des applications web complètes avec HTML, CSS, JavaScript, Node.js et React.</p>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-primary fw-bold">299€</span>
                                <a href="#" class="btn btn-sm btn-outline-primary" onclick="openLoginModal(1); return false;">S'inscrire</a>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4 course-item" data-category="design">
                    <div class="card h-100 border-0 shadow-sm">
                        <img src="https://images.unsplash.com/photo-1561070791-2526d30994b5?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80" class="card-img-top" alt="Design Graphique">
                        <div class="card-body">
                            <h5 class="card-title">Design Graphique Avancé</h5>
                            <p class="card-text">Maîtrisez Adobe Photoshop, Illustrator et InDesign pour créer des designs professionnels.</p>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-primary fw-bold">249€</span>
                                <a href="#" class="btn btn-sm btn-outline-primary" onclick="openLoginModal(0); return false;">S'inscrire</a>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4 course-item" data-category="design">
                    <div class="card h-100 border-0 shadow-sm">
                        <img src="https://images.unsplash.com/photo-1574717024653-61fd2cf4d44d?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80" class="card-img-top" alt="Montage Vidéo">
                        <div class="card-body">
                            <h5 class="card-title">Montage Vidéo avec Adobe Premiere</h5>
                            <p class="card-text">Devenez un expert du montage vidéo professionnel avec Adobe Premiere Pro et After Effects.</p>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-primary fw-bold">279€</span>
                                <a href="#" class="btn btn-sm btn-outline-primary" onclick="openLoginModal(0); return false;">S'inscrire</a>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4 course-item" data-category="marketing">
                    <div class="card h-100 border-0 shadow-sm">
                        <img src="https://images.unsplash.com/photo-1460925895917-afdab827c52f?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80" class="card-img-top" alt="Marketing Digital">
                        <div class="card-body">
                            <h5 class="card-title">Marketing Digital & SEO</h5>
                            <p class="card-text">Maîtrisez les stratégies de marketing digital, SEO, réseaux sociaux et publicité en ligne.</p>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-primary fw-bold">199€</span>
                                <a href="#" class="btn btn-sm btn-outline-primary" onclick="openLoginModal(0); return false;">S'inscrire</a>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4 course-item" data-category="development">
                    <div class="card h-100 border-0 shadow-sm">
                        <img src="https://images.unsplash.com/photo-1512941937669-90a1b58e7e9c?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80" class="card-img-top" alt="Développement Mobile">
                        <div class="card-body">
                            <h5 class="card-title">Développement Mobile</h5>
                            <p class="card-text">Créez des applications mobiles natives avec React Native et Flutter pour iOS et Android.</p>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-primary fw-bold">349€</span>
                                <a href="#" class="btn btn-sm btn-outline-primary" onclick="openLoginModal(0); return false;">S'inscrire</a>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4 course-item" data-category="data">
                    <div class="card h-100 border-0 shadow-sm">
                        <img src="https://images.unsplash.com/photo-1551288049-bebda4e38f71?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80" class="card-img-top" alt="Data Science">
                        <div class="card-body">
                            <h5 class="card-title">Data Science & IA</h5>
                            <p class="card-text">Explorez l'analyse de données, machine learning et intelligence artificielle avec Python.</p>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-primary fw-bold">399€</span>
                                <a href="#" class="btn btn-sm btn-outline-primary" onclick="openLoginModal(0); return false;">S'inscrire</a>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4 course-item" data-category="design">
                    <div class="card h-100 border-0 shadow-sm">
                        <img src="https://images.unsplash.com/photo-1558618666-fcd25c85cd64?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80" class="card-img-top" alt="UX/UI Design">
                        <div class="card-body">
                            <h5 class="card-title">UX/UI Design</h5>
                            <p class="card-text">Apprenez à concevoir des interfaces utilisateur intuitives avec Figma et les principes UX.</p>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-primary fw-bold">229€</span>
                                <a href="#" class="btn btn-sm btn-outline-primary" onclick="openLoginModal(0); return false;">S'inscrire</a>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4 course-item" data-category="development">
                    <div class="card h-100 border-0 shadow-sm">
                        <img src="https://images.unsplash.com/photo-1563013544-824ae1b704d3?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80" class="card-img-top" alt="Cybersécurité">
                        <div class="card-body">
                            <h5 class="card-title">Cybersécurité</h5>
                            <p class="card-text">Protégez les systèmes informatiques et apprenez les techniques de sécurité avancées.</p>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-primary fw-bold">329€</span>
                                <a href="#" class="btn btn-sm btn-outline-primary" onclick="openLoginModal(0); return false;">S'inscrire</a>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4 course-item" data-category="business">
                    <div class="card h-100 border-0 shadow-sm">
                        <img src="https://images.unsplash.com/photo-1611224923853-80b023f02d71?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80" class="card-img-top" alt="E-commerce">
                        <div class="card-body">
                            <h5 class="card-title">E-commerce & Dropshipping</h5>
                            <p class="card-text">Lancez votre boutique en ligne avec Shopify, WooCommerce et les stratégies e-commerce.</p>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-primary fw-bold">179€</span>
                                <a href="#" class="btn btn-sm btn-outline-primary" onclick="openLoginModal(0); return false;">S'inscrire</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            <div class="text-center mt-5">
                <a href="pages/courses.php" class="btn btn-primary">Voir tous les cours</a>
            </div>
        </div>
    </section>

    <!-- Portfolio Section -->
    <section id="portfolio" class="py-5">
        <div class="container">
            <div class="row">
                <div class="col-12 text-center mb-5">
                    <br><br>
                    <h2 class="section-title">Nos Réalisations</h2>
                    <p class="lead">Découvrez quelques-uns de nos projets les plus réussis</p>
                    
                    <!-- Filtres Portfolio -->
                    <div class="portfolio-filters mt-4">
                        <button class="portfolio-filter-btn active" data-filter="all">Tous les projets</button>
                        <button class="portfolio-filter-btn" data-filter="web">Sites Web</button>
                        <button class="portfolio-filter-btn" data-filter="mobile">Applications</button>
                        <button class="portfolio-filter-btn" data-filter="design">Design</button>
                        <button class="portfolio-filter-btn" data-filter="ecommerce">E-commerce</button>
                    </div>
                </div>
            </div>
            
            <div class="row g-4">
                <!-- Projet 1: HospiNet -->
                <div class="col-lg-4 col-md-6 portfolio-item" data-category="web">
                    <div class="portfolio-card">
                        <div class="portfolio-image">
                            <img src="https://images.unsplash.com/photo-1538108149393-fbbd81895907?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80" alt="HospiNet">
                            <div class="portfolio-overlay">
                                <div class="portfolio-info">
                                    <h4>HospiNet</h4>
                                    <p>Plateforme d'Interconnexion et de gestion des Hôpitaux publics Haïtiens</p>
                                    <div class="portfolio-tags">
                                        <span class="tag">Santé</span>
                                        <span class="tag">Gestion</span>
                                        <span class="tag">Centralisation</span>
                                    </div>
                                </div>
                                <div class="portfolio-actions">
                                    <button class="btn-portfolio-view" onclick="openPortfolioModal('hospinet')">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <a href="dashboard/Hospinet/index.php" class="btn-portfolio-link">
                                        <i class="fas fa-external-link-alt"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                        <div class="portfolio-content">
                            <h5>HospiNet</h5>
                            <p class="portfolio-category">Plateforme Web</p>
                        </div>
                    </div>
                </div>

                <!-- Projet 2: TransInter -->
                <div class="col-lg-4 col-md-6 portfolio-item" data-category="web">
                    <div class="portfolio-card">
                        <div class="portfolio-image">
                            <img src="https://images.unsplash.com/photo-1544620347-c4fd4a3d5957?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80" alt="TransInter">
                            <div class="portfolio-overlay">
                                <div class="portfolio-info">
                                    <h4>TransInter</h4>
                                    <p>Gestion des Compagnies de transport autobus InterUrbain Haïtien</p>
                                    <div class="portfolio-tags">
                                        <span class="tag">Transport</span>
                                        <span class="tag">Logistique</span>
                                        <span class="tag">Gestion</span>
                                    </div>
                                </div>
                                <div class="portfolio-actions">
                                    <button class="btn-portfolio-view" onclick="openPortfolioModal('transinter')">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <a href="Projet_Transport_interrubain/index.php" class="btn-portfolio-link">
                                        <i class="fas fa-external-link-alt"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                        <div class="portfolio-content">
                            <h5>TransInter</h5>
                            <p class="portfolio-category">Plateforme Web</p>
                        </div>
                    </div>
                </div>

                <!-- Projet 3: RV Lauture Website -->
                <div class="col-lg-4 col-md-6 portfolio-item" data-category="web">
                    <div class="portfolio-card">
                        <div class="portfolio-image">
                            <img src="https://images.unsplash.com/photo-1511671782779-c97d3d27a1d4?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80" alt="RV Lauture">
                            <div class="portfolio-overlay">
                                <div class="portfolio-info">
                                    <h4>RV Lauture Website</h4>
                                    <p>Site web de l'Artiste Haïtien Rv Lauture</p>
                                    <div class="portfolio-tags">
                                        <span class="tag">Artiste</span>
                                        <span class="tag">Portfolio</span>
                                        <span class="tag">Musique</span>
                                    </div>
                                </div>
                                <div class="portfolio-actions">
                                    <button class="btn-portfolio-view" onclick="openPortfolioModal('rvlauture')">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <a href="portfolio/rvproject/responsive-portfolio-website/index.html" class="btn-portfolio-link">
                                        <i class="fas fa-external-link-alt"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                        <div class="portfolio-content">
                            <h5>RV Lauture Website</h5>
                            <p class="portfolio-category">Site Web Artiste</p>
                        </div>
                    </div>
                </div>

                <!-- Projet 4: SonicLab -->
                <div class="col-lg-4 col-md-6 portfolio-item" data-category="design">
                    <div class="portfolio-card">
                        <div class="portfolio-image">
                            <img src="portfolio/soniclab/images/Rezilta.png" alt="SonicLab">
                            <div class="portfolio-overlay">
                                <div class="portfolio-info">
                                    <h4>SonicLab</h4>
                                    <p>Agence de conception et d'identité visuelle Unitysoftconnect</p>
                                    <div class="portfolio-tags">
                                        <span class="tag">Design</span>
                                        <span class="tag">Branding</span>
                                        <span class="tag">Marketing</span>
                                    </div>
                                </div>
                                <div class="portfolio-actions">
                                    <button class="btn-portfolio-view" onclick="openPortfolioModal('soniclab')">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <a href="portfolio/soniclab/index.html" class="btn-portfolio-link">
                                        <i class="fas fa-external-link-alt"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                        <div class="portfolio-content">
                            <h5>SonicLab</h5>
                            <p class="portfolio-category">Design & Marketing</p>
                        </div>
                    </div>
                </div>
            </div>


            <div class="text-center mt-5">
                <a href="portfolio/all-projects.php" class="btn btn-primary btn-lg">
                    <i class="fas fa-folder-open me-2"></i>
                    Voir tous nos projets
                </a>
            </div>
        </div>
    </section>

    <!-- Stats Section -->
    <section class="stats">
        <div class="container">
            <div class="row text-center mb-4">
                <div class="col-12">
                    <h2 class="stats-title mb-3">Nos Chiffres Parlent d'Eux-Mêmes</h2>
                    <p class="stats-subtitle">Des résultats concrets qui témoignent de notre expertise</p>
                </div>
            </div>
            <div class="row text-center">
                <div class="col-md-3 col-6 mb-4">
                    <div class="stat-item">
                        <div class="stat-number" data-count="150"></div>
                        <p>Projets Réalisés</p>
                    </div>
                </div>
                <div class="col-md-3 col-6 mb-4">
                    <div class="stat-item">
                        <div class="stat-number" data-count="98"></div>
                        <p>% Clients Satisfaits</p>
                    </div>
                </div>
                <div class="col-md-3 col-6 mb-4">
                    <div class="stat-item">
                        <div class="stat-number" data-count="15"></div>
                        <p>Experts Qualifiés</p>
                    </div>
                </div>
                <div class="col-md-3 col-6 mb-4">
                    <div class="stat-item">
                        <div class="stat-number" data-count="4"></div>
                        <p>Années d'Excellence</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- About Section -->
    <section id="apropos" class="py-5">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6 mb-4 mb-lg-0">
                    <img src="https://images.unsplash.com/photo-1556157382-97eda2d62296?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80" class="img-fluid rounded" alt="Équipe professionnelle UnitySoftConnect">
                </div>
                <div class="col-lg-6">
                    <br><br>
                    <h2 class="section-title text-start">À Propos de Nous</h2>
                    <p class="text-justify-mobile">UnitySoftConnect est une agence digitale innovante spécialisée dans les services technologiques, le design graphique, le montage vidéo et le marketing digital.</p>
                    <p class="text-justify-mobile">Fondée en 2021 par Rubly PLAISIR, Wuidsson DELNE et Rosemond LOUIS, notre entreprise s'est rapidement imposée comme un acteur majeur dans le domaine des solutions digitales grâce à notre approche centrée sur le client et notre expertise technique pointue.</p>
                    <p class="text-justify-mobile">Notre équipe multidisciplinaire réunit des développeurs, designers, marketeurs et formateurs passionnés par l'innovation et déterminés à offrir des résultats exceptionnels à nos clients.</p>
                    
                    <a href="pages/coming-soon.php" class="btn btn-primary mt-3">En savoir plus</a>
                </div>
            </div>
        </div>
    </section>

    <!-- Founders Section -->
    <section id="fondateurs" class="py-5 bg-light position-relative overflow-hidden">
        <div class="container position-relative z-2">
            <div class="row">
                <div class="col-12 text-center mb-5">
                    <span class="badge bg-primary-subtle text-primary mb-3 px-3 py-2 rounded-pill">Notre Équipe</span>
                    <h2 class="section-title mb-3">Rencontrez Nos Fondateurs</h2>
                    <p class="lead text-muted">Les visionnaires derrière UnitySoftConnect</p>
                </div>
            </div>
            
            <div class="row g-4 justify-content-center">
                <!-- Rubly PLAISIR -->
                <div class="col-lg-4 col-md-6">
                    <div class="card h-100 border-0 shadow-sm">
                        <img src="src/assets/img/RUBLY%20PLAISIR.png" class="card-img-top" alt="Rubly PLAISIR" style="object-position: top;">
                        <div class="card-body">
                            <h5 class="card-title">Rubly PLAISIR</h5>
                            <h6 class="card-subtitle mb-3 text-primary">CEO & Full Stack Developer</h6>
                            <p class="card-text">
                                Visionnaire et leader technique, Rubly dirige l'innovation chez UnitySoftConnect avec une expertise en développement full-stack et en design graphique.
                            </p>
                            <div class="mt-auto pt-3 border-top">
                                <span class="badge bg-light text-secondary border me-1 mb-1">Full Stack</span>
                                <span class="badge bg-light text-secondary border me-1 mb-1">Design</span>
                                <span class="badge bg-light text-secondary border me-1 mb-1">Innovation</span>
                                <span class="badge bg-light text-secondary border me-1 mb-1">Leadership</span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Rosemond LOUIS -->
                <div class="col-lg-4 col-md-6">
                    <div class="card h-100 border-0 shadow-sm">
                        <img src="src/assets/img/ROSEMOND-LOUIS.png" class="card-img-top" alt="Rosemond LOUIS" style="object-position: top;">
                        <div class="card-body">
                            <h5 class="card-title">Rosemond LOUIS</h5>
                            <h6 class="card-subtitle mb-3 text-primary">Database Manager & Analyst</h6>
                            <p class="card-text">
                                Spécialiste en gestion de données et architecture système, Rosemond assure la performance et la sécurité de nos infrastructures technologiques.
                            </p>
                            <div class="mt-auto pt-3 border-top">
                                <span class="badge bg-light text-secondary border me-1 mb-1">Database</span>
                                <span class="badge bg-light text-secondary border me-1 mb-1">Data Analysis</span>
                                <span class="badge bg-light text-secondary border me-1 mb-1">Architecture</span>
                                <span class="badge bg-light text-secondary border me-1 mb-1">Sécurité</span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Wuidsson DELNE -->
                <div class="col-lg-4 col-md-6">
                    <div class="card h-100 border-0 shadow-sm">
                        <img src="src/assets/img/WUIDSSON%20DELNE.png" class="card-img-top" alt="Wuidsson DELNE" style="object-position: top;">
                        <div class="card-body">
                            <h5 class="card-title">Wuidsson DELNE</h5>
                            <h6 class="card-subtitle mb-3 text-primary">Network IT Manager</h6>
                            <p class="card-text">
                                Expert en infrastructure réseau et sécurité informatique, Wuidsson garantit la robustesse et la fiabilité de nos systèmes technologiques.
                            </p>
                            <div class="mt-auto pt-3 border-top">
                                <span class="badge bg-light text-secondary border me-1 mb-1">Network</span>
                                <span class="badge bg-light text-secondary border me-1 mb-1">Backend</span>
                                <span class="badge bg-light text-secondary border me-1 mb-1">Cybersécurité</span>
                                <span class="badge bg-light text-secondary border me-1 mb-1">Infrastructure</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Call to Action -->
            <div class="row mt-5">
                <div class="col-12 text-center">
                    <div class="founders-cta">
                        <h4 class="mb-3">Prêt à travailler avec notre équipe ?</h4>
                        <p class="text-muted mb-4">Découvrez comment notre expertise peut transformer votre projet</p>
                        <a href="#contact" class="btn btn-primary btn-lg me-3">
                            <i class="fas fa-handshake me-2"></i>Collaborer avec nous
                        </a>
                        <a href="pages/coming-soon.php" class="btn btn-outline-primary btn-lg">
                            <i class="fas fa-info-circle me-2"></i>En savoir plus
                        </a>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Décoration d'arrière-plan -->
        <div class="position-absolute top-0 start-0 w-100 h-100 z-1" style="background-image: radial-gradient(#6366f1 1px, transparent 1px); background-size: 30px 30px; opacity: 0.05;"></div>
        <div class="position-absolute top-50 end-0 translate-middle-y" style="width: 200px; height: 200px; background: linear-gradient(135deg, var(--primary), var(--secondary)); border-radius: 50%; opacity: 0.1; z-index: 1;"></div>
        <div class="position-absolute bottom-0 start-0" style="width: 150px; height: 150px; background: linear-gradient(135deg, var(--accent), var(--warning)); border-radius: 50%; opacity: 0.1; z-index: 1;"></div>
    </section>

    
    <!-- Testimonials Section -->
    <section id="temoignages" class="py-5">
        <div class="container">
            <div class="row">
                <div class="col-12 text-center mb-5">
                    <h2 class="section-title">Témoignages</h2>
                    <p class="lead">Ce que disent nos clients</p>
                </div>
            </div>
            
            <!-- Témoignages dynamiques -->
            <div class="row" id="testimonials-container">
                <?php
                // Récupérer les témoignages approuvés
                try {
                    $stmt = $pdo->prepare("SELECT * FROM testimonials WHERE status = 'approved' ORDER BY approved_at DESC LIMIT 6");
                    $stmt->execute();
                    $approved_testimonials = $stmt->fetchAll();
                } catch (Exception $e) {
                    $approved_testimonials = [];
                }
                
                if (empty($approved_testimonials)): 
                    // Témoignages par défaut si aucun témoignage approuvé
                ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="testimonial-card">
                            <div class="d-flex align-items-center mb-3">
                                <div class="testimonial-avatar bg-primary text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; font-size: 1.2rem;">
                                    AJ
                                </div>
                                <div class="ms-3">
                                    <h5 class="mb-1">Amara Johnson</h5>
                                    <p class="text-muted mb-0 small">CEO, InnovTech</p>
                                </div>
                            </div>
                            <div class="mb-2">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star text-warning"></i>
                                <?php endfor; ?>
                            </div>
                            <p>"UnitySoftConnect a transformé notre présence en ligne. Leur équipe a créé un site web exceptionnel et une stratégie de marketing digital qui a augmenté nos ventes de 40% en 3 mois."</p>
                        </div>
                    </div>
                    <div class="col-md-6 col-lg-4">
                        <div class="testimonial-card">
                            <div class="d-flex align-items-center mb-3">
                                <div class="testimonial-avatar bg-success text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; font-size: 1.2rem;">
                                    CR
                                </div>
                                <div class="ms-3">
                                    <h5 class="mb-1">Carlos Rodriguez</h5>
                                    <p class="text-muted mb-0 small">Directeur Marketing, Global Solutions</p>
                                </div>
                            </div>
                            <div class="mb-2">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star text-warning"></i>
                                <?php endfor; ?>
                            </div>
                            <p>"Les cours en ligne de UnitySoftConnect sont excellents. J'ai suivi leur formation en développement web et j'ai pu créer le site e-commerce de mon entreprise en seulement 2 mois."</p>
                        </div>
                    </div>
                    <div class="col-md-6 col-lg-4">
                        <div class="testimonial-card">
                            <div class="d-flex align-items-center mb-3">
                                <div class="testimonial-avatar bg-info text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; font-size: 1.2rem;">
                                    PS
                                </div>
                                <div class="ms-3">
                                    <h5 class="mb-1">Priya Sharma</h5>
                                    <p class="text-muted mb-0 small">Fondatrice, TechStart</p>
                                </div>
                            </div>
                            <div class="mb-2">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star text-warning"></i>
                                <?php endfor; ?>
                            </div>
                            <p>"L'équipe de UnitySoftConnect a développé notre application mobile avec une expertise remarquable. Le design est moderne et l'expérience utilisateur exceptionnelle."</p>
                        </div>
                    </div>
                <?php else: ?>
                    <?php foreach ($approved_testimonials as $testimonial): ?>
                        <div class="col-md-6 col-lg-4 mb-4">
                            <div class="testimonial-card">
                                <div class="d-flex align-items-center mb-3">
                                    <div class="testimonial-avatar bg-primary text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; font-size: 1.2rem;">
                                        <?php 
                                        $names = explode(' ', $testimonial['name']);
                                        echo strtoupper(substr($names[0], 0, 1));
                                        if (count($names) > 1) echo strtoupper(substr($names[1], 0, 1));
                                        ?>
                                    </div>
                                    <div class="ms-3">
                                        <h5 class="mb-1"><?php echo htmlspecialchars($testimonial['name']); ?></h5>
                                        <?php if ($testimonial['position'] || $testimonial['company']): ?>
                                            <p class="text-muted mb-0 small">
                                                <?php 
                                                $details = [];
                                                if ($testimonial['position']) $details[] = htmlspecialchars($testimonial['position']);
                                                if ($testimonial['company']) $details[] = htmlspecialchars($testimonial['company']);
                                                echo implode(', ', $details);
                                                ?>
                                            </p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="mb-2">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <i class="fas fa-star <?php echo $i <= $testimonial['rating'] ? 'text-warning' : 'text-muted'; ?>"></i>
                                    <?php endfor; ?>
                                </div>
                                <p>"<?php echo htmlspecialchars($testimonial['message']); ?>"</p>
                                <small class="text-muted">
                                    <i class="fas fa-calendar me-1"></i>
                                    <?php echo date('d/m/Y', strtotime($testimonial['approved_at'])); ?>
                                </small>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            
            <!-- Formulaire de témoignage -->
            <div class="row mt-5">
                <div class="col-lg-8 mx-auto">
                    <div class="card shadow-sm">
                        <div class="card-header bg-primary text-white text-center">
                            <h4 class="mb-0">
                                <i class="fas fa-comment-dots me-2"></i>
                                Partagez votre expérience
                            </h4>
                            <p class="mb-0 mt-2 opacity-75">Votre témoignage nous aide à nous améliorer</p>
                        </div>
                        <div class="card-body">
                            <form id="testimonialForm">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="testimonial_name" class="form-label">Nom complet *</label>
                                        <input type="text" class="form-control" id="testimonial_name" name="name" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="testimonial_email" class="form-label">Email *</label>
                                        <input type="email" class="form-control" id="testimonial_email" name="email" required>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="testimonial_company" class="form-label">Entreprise</label>
                                        <input type="text" class="form-control" id="testimonial_company" name="company">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="testimonial_position" class="form-label">Poste</label>
                                        <input type="text" class="form-control" id="testimonial_position" name="position">
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label for="testimonial_rating" class="form-label">Note *</label>
                                    <div class="rating-input">
                                        <input type="hidden" id="testimonial_rating" name="rating" value="5">
                                        <div class="star-rating">
                                            <i class="fas fa-star" data-rating="1"></i>
                                            <i class="fas fa-star" data-rating="2"></i>
                                            <i class="fas fa-star" data-rating="3"></i>
                                            <i class="fas fa-star" data-rating="4"></i>
                                            <i class="fas fa-star" data-rating="5"></i>
                                        </div>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label for="testimonial_message" class="form-label">Votre témoignage *</label>
                                    <textarea class="form-control" id="testimonial_message" name="message" rows="4" placeholder="Partagez votre expérience avec UnitySoftConnect..." required></textarea>
                                    <div class="form-text">Minimum 10 caractères</div>
                                </div>
                                <div class="text-center">
                                    <button type="submit" class="btn btn-primary btn-lg">
                                        <i class="fas fa-paper-plane me-2"></i>
                                        Envoyer mon témoignage
                                    </button>
                                </div>
                            </form>
                            
                            <!-- Messages de feedback -->
                            <div id="testimonial-feedback" class="mt-3" style="display: none;"></div>
                        </div>
                    </div>
                </div>
            </div>
            
            <?php if (isset($_SESSION['is_admin']) && $_SESSION['is_admin'] == 1): ?>
                <div class="row mt-4">
                    <div class="col-12 text-center">
                        <a href="admin_testimonials.php" class="btn btn-outline-primary">
                            <i class="fas fa-cogs me-2"></i>
                            Gérer les témoignages
                        </a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        
        <script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-pub-9976456733692397"
             crossorigin="anonymous"></script>
        <!-- Test -->
        <ins class="adsbygoogle"
             style="display:block"
             data-ad-client="ca-pub-9976456733692397"
             data-ad-slot="9180456562"
             data-ad-format="auto"
             data-full-width-responsive="true"></ins>
        <script>
             (adsbygoogle = window.adsbygoogle || []).push({});
        </script>
    </section>

    <!-- Contact Section -->
    <section id="contact" class="py-5 position-relative overflow-hidden bg-light">
        <div class="container position-relative z-2">
            <div class="row mb-5">
                <div class="col-lg-8 mx-auto text-center">
                    <span class="badge bg-primary-subtle text-primary mb-3 px-3 py-2 rounded-pill">Contactez-nous</span>
                    <h2 class="section-title mb-3">Démarrons Votre Projet</h2>
                    <p class="lead text-muted">Une idée ? Un projet ? N'hésitez pas à nous en parler.</p>
                </div>
            </div>

            <div class="row g-4 align-items-stretch">
                <!-- Contact Info -->
                <div class="col-lg-5">
                    <div class="contact-info-card h-100 p-4 p-lg-5 rounded-4 text-white position-relative overflow-hidden" style="background: linear-gradient(135deg, var(--primary), var(--secondary)); box-shadow: var(--shadow-lg);">
                        <div class="position-absolute top-0 end-0 opacity-10">
                            <i class="fas fa-paper-plane fa-10x" style="transform: rotate(-12deg) translate(20px, -20px);"></i>
                        </div>
                        
                        <h3 class="h2 mb-4 text-white">Nos Coordonnées</h3>
                        <p class="mb-5 opacity-75">Nous sommes à votre écoute pour répondre à toutes vos questions et vous accompagner dans vos projets digitaux.</p>

                        <div class="d-flex align-items-start mb-4">
                            <div class="icon-box-sm bg-white bg-opacity-25 rounded-circle me-3 flex-shrink-0 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                                <i class="fas fa-map-marker-alt"></i>
                            </div>
                            <div>
                                <h5 class="h6 mb-1 text-white">Adresse</h5>
                                <p class="mb-0 opacity-75 small">Port-au-Prince, Haïti</p>
                            </div>
                        </div>

                        <div class="d-flex align-items-start mb-4">
                            <div class="icon-box-sm bg-white bg-opacity-25 rounded-circle me-3 flex-shrink-0 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                                <i class="fas fa-envelope"></i>
                            </div>
                            <div>
                                <h5 class="h6 mb-1 text-white">Email</h5>
                                <p class="mb-0 opacity-75 small">contact@unitysoftconnect.com</p>
                            </div>
                        </div>

                        <div class="d-flex align-items-start mb-4">
                            <div class="icon-box-sm bg-white bg-opacity-25 rounded-circle me-3 flex-shrink-0 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                                <i class="fas fa-phone"></i>
                            </div>
                            <div>
                                <h5 class="h6 mb-1 text-white">Téléphone</h5>
                                <p class="mb-0 opacity-75 small">+509 1234 5678</p>
                            </div>
                        </div>
                        
                        <div class="mt-auto pt-4">
                            <h5 class="h6 mb-3 text-white">Suivez-nous</h5>
                            <div class="d-flex gap-3">
                                <a href="#" class="text-white opacity-75 hover-opacity-100" style="transition: all 0.3s;"><i class="fab fa-facebook-f fa-lg"></i></a>
                                <a href="#" class="text-white opacity-75 hover-opacity-100" style="transition: all 0.3s;"><i class="fab fa-twitter fa-lg"></i></a>
                                <a href="#" class="text-white opacity-75 hover-opacity-100" style="transition: all 0.3s;"><i class="fab fa-linkedin-in fa-lg"></i></a>
                                <a href="#" class="text-white opacity-75 hover-opacity-100" style="transition: all 0.3s;"><i class="fab fa-instagram fa-lg"></i></a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Contact Form -->
                <div class="col-lg-7">
                    <div class="card border-0 shadow-lg h-100 rounded-4 overflow-hidden bg-white">
                        <div class="card-body p-4 p-lg-5">
                            <h3 class="h4 mb-4">Envoyez-nous un message</h3>
                            <form id="contactForm">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <div class="form-floating mb-3">
                                            <input type="text" class="form-control bg-light border-0" id="contactName" placeholder="Votre nom" required style="border-radius: 10px;">
                                            <label for="contactName">Votre nom</label>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-floating mb-3">
                                            <input type="email" class="form-control bg-light border-0" id="contactEmail" placeholder="Votre email" required style="border-radius: 10px;">
                                            <label for="contactEmail">Votre email</label>
                                        </div>
                                    </div>
                                    <div class="col-12">
                                        <div class="form-floating mb-3">
                                            <input type="text" class="form-control bg-light border-0" id="contactSubject" placeholder="Sujet" required style="border-radius: 10px;">
                                            <label for="contactSubject">Sujet</label>
                                        </div>
                                    </div>
                                    <div class="col-12">
                                        <div class="form-floating mb-4">
                                            <textarea class="form-control bg-light border-0" id="contactMessage" placeholder="Votre message" style="height: 150px; border-radius: 10px;" required></textarea>
                                            <label for="contactMessage">Votre message</label>
                                        </div>
                                    </div>
                                    <div class="col-12">
                                        <button type="submit" class="btn btn-primary btn-lg w-100 rounded-pill py-3 fw-bold shadow-sm" style="background: linear-gradient(135deg, var(--primary), var(--secondary)); border: none; transition: transform 0.2s;">
                                            <i class="fas fa-paper-plane me-2"></i> Envoyer le message
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Decorative Elements -->
        <div class="position-absolute top-50 start-0 translate-middle-y z-0" style="width: 300px; height: 300px; background: radial-gradient(circle, rgba(99, 102, 241, 0.05) 0%, rgba(255,255,255,0) 70%); pointer-events: none;"></div>
        <div class="position-absolute bottom-0 end-0 z-0" style="width: 400px; height: 400px; background: radial-gradient(circle, rgba(139, 92, 246, 0.05) 0%, rgba(255,255,255,0) 70%); pointer-events: none;"></div>
    </section>
</main>

<script>
// Gestion du système de notation par étoiles
document.addEventListener('DOMContentLoaded', function() {
    const stars = document.querySelectorAll('.star-rating i');
    const ratingInput = document.getElementById('testimonial_rating');
    let currentRating = 5; // Note par défaut
    
    // Initialiser l'affichage des étoiles
    updateStarDisplay(currentRating);
    
    stars.forEach(star => {
        star.addEventListener('click', function() {
            currentRating = parseInt(this.getAttribute('data-rating'));
            ratingInput.value = currentRating;
            updateStarDisplay(currentRating);
        });
        
        star.addEventListener('mouseover', function() {
            const hoverRating = parseInt(this.getAttribute('data-rating'));
            updateStarDisplay(hoverRating);
        });
    });
    
    document.querySelector('.star-rating').addEventListener('mouseleave', function() {
        updateStarDisplay(currentRating);
    });
    
    function updateStarDisplay(rating) {
        stars.forEach((star, index) => {
            if (index < rating) {
                star.classList.remove('text-muted');
                star.classList.add('text-warning');
            } else {
                star.classList.remove('text-warning');
                star.classList.add('text-muted');
            }
        });
    }
    
    // Gestion du formulaire de témoignage
    const testimonialForm = document.getElementById('testimonialForm');
    const feedbackDiv = document.getElementById('testimonial-feedback');
    
    testimonialForm.addEventListener('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        const submitBtn = this.querySelector('button[type="submit"]');
        const originalBtnText = submitBtn.innerHTML;
        
        // Désactiver le bouton et afficher un loader
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Envoi en cours...';
        
        fetch('submit_testimonial.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            feedbackDiv.style.display = 'block';
            
            if (data.success) {
                feedbackDiv.innerHTML = `
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle me-2"></i>
                        ${data.message}
                    </div>
                `;
                testimonialForm.reset();
                currentRating = 5;
                ratingInput.value = 5;
                updateStarDisplay(5);
            } else {
                feedbackDiv.innerHTML = `
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        ${data.message}
                    </div>
                `;
            }
        })
        .catch(error => {
            console.error('Erreur:', error);
            feedbackDiv.style.display = 'block';
            feedbackDiv.innerHTML = `
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    Une erreur est survenue. Veuillez réessayer.
                </div>
            `;
        })
        .finally(() => {
            // Réactiver le bouton
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalBtnText;
        });
    });
});
</script>

<style>
/* Styles pour le système de témoignages */
.testimonial-card {
    background: white;
    border-radius: 12px;
    padding: 1.5rem;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    height: 100%;
}

.testimonial-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 5px 20px rgba(0,0,0,0.15);
}

.testimonial-avatar {
    font-weight: bold;
    flex-shrink: 0;
}

.star-rating {
    cursor: pointer;
    font-size: 1.2rem;
}

.star-rating i {
    transition: color 0.2s ease;
    margin-right: 2px;
}

.star-rating i:hover {
    transform: scale(1.1);
}

.rating-input {
    display: flex;
    align-items: center;
    gap: 10px;
}

/* Animation pour les nouvelles cartes de témoignages */
@keyframes slideInUp {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.testimonial-card {
    animation: slideInUp 0.6s ease forwards;
}

/* Responsive */
@media (max-width: 768px) {
    .testimonial-card {
        margin-bottom: 1rem;
    }
    
    .star-rating {
        font-size: 1rem;
    }
}
</style>

<?php include 'includes/footer.php'; ?>
