
<?php
require_once 'admin_auth.php';
require_once 'db_admin.php';

$page_title = 'Tableau de bord Administrateur';
$path_prefix = '../';
include '../includes/header.php';

$users = getAllUsers($pdo);
$courses = getAllCourses($pdo);
$userCount = count($users);
$courseCount = count($courses);

// Compter les articles de blog
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM blog_posts");
    $blogPostCount = $stmt->fetchColumn();
} catch (Exception $e) {
    $blogPostCount = 0;
}

// Compter les administrateurs
$adminCount = 0;
foreach ($users as $user) {
    if ($user['is_admin'] == 1) $adminCount++;
}

// Compter les catégories
$categories = [];
foreach ($courses as $course) {
    if (!in_array($course['category'], $categories)) {
        $categories[] = $course['category'];
    }
}
$categoryCount = count($categories);

// Calculer les statistiques
$totalRevenue = 0;
foreach ($courses as $course) {
    $totalRevenue += $course['price_htg'];
}

// Compter le nombre total de ventes de cours (inscriptions)
try {
    $stmt = $pdo->query("SELECT COUNT(*) as total_sales FROM course_enrollments WHERE payment_status = 'completed'");
    $salesCount = $stmt->fetch()['total_sales'];
} catch (Exception $e) {
    $salesCount = 0;
}

// Calculer le chiffre d'affaires total
try {
    $stmt = $pdo->query("SELECT SUM(payment_amount) as total_revenue FROM course_enrollments WHERE payment_status = 'completed'");
    $totalSalesRevenue = $stmt->fetch()['total_revenue'] ?? 0;
} catch (Exception $e) {
    $totalSalesRevenue = 0;
}
?>

<main>
<div class="container-fluid mt-5 pt-4">
    <div class="row">
        <div class="col-12">
            <nav aria-label="breadcrumb" class="mt-4">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="/UnistySc_Website/dashboard.php">Dashboard</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Administration</li>
                </ol>
            </nav>
            
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1>Tableau de bord Administrateur</h1>
                <div>
                    <span class="badge bg-primary">Connecté en tant qu'administrateur</span>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Statistiques -->
    <div class="row">
        <div class="col-lg-3 col-md-6 mb-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title">Utilisateurs</h5>
                            <p class="card-text display-6"><?php echo $userCount; ?></p>
                        </div>
                        <i class="fas fa-users fa-2x text-primary"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-lg-3 col-md-6 mb-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title">Cours</h5>
                            <p class="card-text display-6"><?php echo $courseCount; ?></p>
                        </div>
                        <i class="fas fa-book fa-2x text-success"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-lg-3 col-md-6 mb-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title">Administrateurs</h5>
                            <p class="card-text display-6"><?php echo $adminCount; ?></p>
                        </div>
                        <i class="fas fa-user-shield fa-2x text-warning"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-lg-3 col-md-6 mb-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title">Catégories</h5>
                            <p class="card-text display-6"><?php echo $categoryCount; ?></p>
                        </div>
                        <i class="fas fa-tags fa-2x text-info"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-lg-3 col-md-6 mb-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title">Ventes de cours</h5>
                            <p class="card-text display-6"><?php echo $salesCount; ?></p>
                        </div>
                        <i class="fas fa-shopping-cart fa-2x text-success"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-lg-3 col-md-6 mb-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title">Chiffre d'affaires</h5>
                            <p class="card-text display-6"><?php echo number_format($totalSalesRevenue, 0, ',', ' '); ?> HTG</p>
                        </div>
                        <i class="fas fa-money-bill-wave fa-2x text-primary"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-md-6 mb-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title">Articles Blog</h5>
                            <p class="card-text display-6"><?php echo $blogPostCount; ?></p>
                        </div>
                        <i class="fas fa-blog fa-2x text-info"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Actions rapides -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h5 class="card-title mb-3">Actions rapides</h5>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="manage_users.php" class="btn btn-outline-primary">
                            <i class="fas fa-users me-2"></i>Gérer les utilisateurs
                        </a>
                        <a href="manage_courses.php" class="btn btn-outline-success">
                            <i class="fas fa-book me-2"></i>Gérer les cours
                        </a>
                        <a href="../blog/admin_pro.php" class="btn btn-outline-info">
                            <i class="fas fa-blog me-2"></i>Gérer le Blog
                        </a>
                        <a href="../blog/edit_post.php" class="btn btn-outline-warning">
                            <i class="fas fa-plus-circle me-2"></i>Nouvel Article Blog
                        </a>
                        <a href="../dashboard.php" class="btn btn-outline-secondary">
                            <i class="fas fa-user me-2"></i>Retour au dashboard utilisateur
                        </a>
                        <a href="../auth/logout.php" class="btn btn-outline-danger">
                            <i class="fas fa-sign-out-alt me-2"></i>Déconnexion
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Derniers utilisateurs -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white">
                    <h5 class="card-title mb-0">Derniers utilisateurs inscrits</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Nom</th>
                                    <th>Email</th>
                                    <th>Inscription</th>
                                    <th>Rôle</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $displayCount = min(5, count($users));
                                for ($i = 0; $i < $displayCount; $i++): 
                                    $user = $users[$i];
                                ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($user['id']); ?></td>
                                    <td><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></td>
                                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                                    <td><?php echo date('d/m/Y', strtotime($user['created_at'] ?? 'now')); ?></td>
                                    <td>
                                        <?php if ($user['is_admin'] == 1): ?>
                                            <span class="badge bg-warning">Administrateur</span>
                                        <?php else: ?>
                                            <span class="badge bg-primary">Utilisateur</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endfor; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Derniers cours -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white">
                    <h5 class="card-title mb-0">Derniers cours ajoutés</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Titre</th>
                                    <th>Catégorie</th>
                                    <th>Prix</th>
                                    <th>Niveau</th>
                                    <th>Ajouté le</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $displayCount = min(5, count($courses));
                                for ($i = 0; $i < $displayCount; $i++): 
                                    $course = $courses[$i];
                                ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($course['id']); ?></td>
                                    <td><?php echo htmlspecialchars($course['title']); ?></td>
                                    <td>
                                        <span class="badge bg-light text-dark"><?php echo htmlspecialchars($course['category']); ?></span>
                                    </td>
                                    <td><?php echo number_format($course['price_htg'], 0, ',', ' '); ?> HTG</td>
                                    <td>
                                        <span class="badge bg-<?php 
                                            echo $course['level'] == 'Débutant' ? 'success' : 
                                                 ($course['level'] == 'Intermédiaire' ? 'warning' : 'danger'); 
                                        ?>">
                                            <?php echo htmlspecialchars($course['level']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('d/m/Y', strtotime($course['created_at'])); ?></td>
                                </tr>
                                <?php endfor; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Cours par nombre de participants -->
    <div class="row mb-5">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">Cours par nombre de participants</h5>
                    <a href="manage_courses.php" class="btn btn-sm btn-outline-primary">Voir tous les cours</a>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Titre</th>
                                    <th>Catégorie</th>
                                    <th>Prix</th>
                                    <th>Participants</th>
                                    <th>Revenu généré</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                // Récupérer les cours avec le nombre de participants
                                try {
                                    $stmt = $pdo->query("SELECT c.*, 
                                                         COUNT(ce.id) as participant_count,
                                                         SUM(CASE WHEN ce.payment_status = 'completed' THEN ce.payment_amount ELSE 0 END) as revenue
                                                         FROM courses c
                                                         LEFT JOIN course_enrollments ce ON c.id = ce.course_id AND ce.payment_status = 'completed'
                                                         GROUP BY c.id
                                                         ORDER BY participant_count DESC, c.id DESC");
                                    $coursesWithStats = $stmt->fetchAll();
                                } catch (Exception $e) {
                                    $coursesWithStats = [];
                                }
                                
                                foreach ($coursesWithStats as $course):
                                ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($course['id']); ?></td>
                                    <td><?php echo htmlspecialchars($course['title']); ?></td>
                                    <td>
                                        <span class="badge bg-light text-dark"><?php echo htmlspecialchars($course['category']); ?></span>
                                    </td>
                                    <td><?php echo number_format($course['price_htg'], 0, ',', ' '); ?> HTG</td>
                                    <td>
                                        <span class="badge bg-<?php echo $course['participant_count'] > 0 ? 'success' : 'secondary'; ?>">
                                            <?php echo $course['participant_count']; ?>
                                        </span>
                                    </td>
                                    <td><?php echo number_format($course['revenue'] ?? 0, 0, ',', ' '); ?> HTG</td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</main>

<?php include '../includes/footer.php'; ?>