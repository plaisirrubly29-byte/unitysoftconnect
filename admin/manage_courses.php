<?php
require_once 'admin_auth.php';
require_once 'db_admin.php';

$page_title = 'Gestion des Cours';
$path_prefix = '../';
include '../includes/header.php';

// Traitement des actions
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && isset($_POST['course_id'])) {
        $courseId = (int)$_POST['course_id'];
        
        switch ($_POST['action']) {
            case 'delete':
                if (deleteCourse($pdo, $courseId)) {
                    $message = 'Cours supprimé avec succès.';
                } else {
                    $error = 'Impossible de supprimer ce cours.';
                }
                break;
        }
    }
}

$courses = getAllCourses($pdo);
?>

<main>
<div class="container-fluid mt-5 pt-4">
    <div class="row">
        <div class="col-12">
            <nav aria-label="breadcrumb" class="mt-4">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="../dashboard.php">Dashboard</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Administration</li>
                </ol>
            </nav>
            
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-4">
                <h1 class="mb-3 mb-md-0">Gestion des Cours</h1>
                <div class="d-flex flex-wrap gap-2">
                    <a href="dashboard.php" class="btn btn-outline-secondary btn-sm">
                        <i class="fas fa-arrow-left me-1"></i>Retour
                    </a>
                    <span class="badge bg-primary d-flex align-items-center">
                        <i class="fas fa-user-shield me-1"></i>
                        Connecté en tant qu'administrateur
                    </span>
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
    
    <!-- Statistiques -->
    <div class="row mb-4">
        <?php
        // Compter les catégories
        $categories = [];
        foreach ($courses as $course) {
            if (!in_array($course['category'], $categories)) {
                $categories[] = $course['category'];
            }
        }
        
        // Calculer le revenu total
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
        
        // Récupérer les statistiques pour chaque cours
        $courseStats = [];
        try {
            $stmt = $pdo->query("SELECT course_id, COUNT(*) as participant_count, SUM(payment_amount) as revenue FROM course_enrollments WHERE payment_status = 'completed' GROUP BY course_id");
            $stats = $stmt->fetchAll();
            foreach ($stats as $stat) {
                $courseStats[$stat['course_id']] = [
                    'participants' => $stat['participant_count'],
                    'revenue' => $stat['revenue']
                ];
            }
        } catch (Exception $e) {
            // En cas d'erreur, continuer avec un tableau vide
        }
        ?>
        <div class="col-md-3 mb-3">
            <div class="card border-success">
                <div class="card-body text-success">
                    <h5 class="card-title"><?php echo count($courses); ?></h5>
                    <p class="card-text">Total des cours</p>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card border-info">
                <div class="card-body text-info">
                    <h5 class="card-title"><?php echo count($categories); ?></h5>
                    <p class="card-text">Catégories</p>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card border-warning">
                <div class="card-body text-warning">
                    <h5 class="card-title"><?php echo number_format($totalSalesRevenue, 0, ',', ' '); ?> HTG</h5>
                    <p class="card-text">Chiffre d'affaires</p>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card border-primary">
                <div class="card-body text-primary">
                    <h5 class="card-title"><?php echo $salesCount; ?></h5>
                    <p class="card-text">Cours vendus</p>
                </div>
            </div>
        </div>
    </div>
    
    <div class="card border-0 shadow-sm mb-5">
        <div class="card-header bg-white">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center">
                <div class="d-flex align-items-center mb-2 mb-md-0">
                    <i class="fas fa-book fa-lg text-primary me-2"></i>
                    <h5 class="card-title mb-0">Liste des cours</h5>
                </div>
                <div class="d-flex flex-wrap gap-2 mt-2 mt-md-0">
                    <a href="add_course.php" class="btn btn-primary">
                        <i class="fas fa-plus me-1"></i>
                        <span class="d-none d-md-inline">Ajouter un cours</span>
                    </a>
                    <span class="badge bg-success d-flex align-items-center">
                        <i class="fas fa-book me-1"></i>
                        <?php echo count($courses); ?> cours
                    </span>
                </div>
            </div>
        </div>
        <div class="card-body">
            <div class="row mb-3">
                <div class="col-md-6">
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-search"></i></span>
                        <input type="text" class="form-control" placeholder="Rechercher un cours..." id="courseSearch">
                    </div>
                </div>
                <div class="col-md-6">
                    <select class="form-select" id="categoryFilter">
                        <option value="">Toutes les catégories</option>
                        <?php foreach ($categories as $category): ?>
                        <option value="<?php echo htmlspecialchars($category); ?>"><?php echo htmlspecialchars($category); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Titre</th>
                            <th>Catégorie</th>
                            <th>Prix</th>
                            <th>Participants</th>
                            <th>Niveau</th>
                            <th>Date d'ajout</th>
                            <th class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="courseTableBody">
                        <?php foreach ($courses as $course): 
                        $stats = $courseStats[$course['id']] ?? ['participants' => 0, 'revenue' => 0];
                        ?>
                        <tr data-category="<?php echo htmlspecialchars($course['category']); ?>">
                            <td><?php echo htmlspecialchars($course['id']); ?></td>
                            <td><?php echo htmlspecialchars($course['title']); ?></td>
                            <td>
                                <span class="badge bg-light text-dark">
                                    <?php echo htmlspecialchars($course['category']); ?>
                                </span>
                            </td>
                            <td><?php echo number_format($course['price_htg'], 0, ',', ' '); ?> HTG</td>
                            <td>
                                <span class="badge bg-<?php echo $stats['participants'] > 0 ? 'success' : 'secondary'; ?>">
                                    <?php echo $stats['participants']; ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge bg-<?php 
                                    echo $course['level'] == 'Débutant' ? 'success' : 
                                         ($course['level'] == 'Intermédiaire' ? 'warning' : 'danger'); 
                                ?>">
                                    <?php echo htmlspecialchars($course['level']); ?>
                                </span>
                            </td>
                            <td><?php echo date('d/m/Y', strtotime($course['created_at'])); ?></td>
                            <td class="text-center">
                                <div class="btn-group btn-group-sm flex-wrap" role="group">
                                    <a href="manage_course_chapters.php?course_id=<?php echo $course['id']; ?>" 
                                       class="btn btn-info" title="Gérer les chapitres">
                                        <i class="fas fa-book"></i>
                                        <span class="d-none d-md-inline ms-1">Chapitres</span>
                                    </a>
                                    <a href="add_user_to_course.php?course_id=<?php echo $course['id']; ?>" 
                                       class="btn btn-success" title="Ajouter un utilisateur">
                                        <i class="fas fa-user-plus"></i>
                                        <span class="d-none d-md-inline ms-1">Ajouter</span>
                                    </a>
                                    <a href="edit_course.php?id=<?php echo $course['id']; ?>" 
                                       class="btn btn-warning" title="Modifier">
                                        <i class="fas fa-edit"></i>
                                        <span class="d-none d-md-inline ms-1">Modifier</span>
                                    </a>
                                    <a href="../pages/course_enrollment.php?course_id=<?php echo $course['id']; ?>" 
                                       class="btn btn-primary" title="Voir le cours" target="_blank">
                                        <i class="fas fa-eye"></i>
                                        <span class="d-none d-md-inline ms-1">Voir</span>
                                    </a>
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="course_id" value="<?php echo $course['id']; ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <button type="submit" class="btn btn-danger" 
                                                title="Supprimer"
                                                onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce cours ? Cette action est irréversible.')">
                                            <i class="fas fa-trash"></i>
                                            <span class="d-none d-md-inline ms-1">Supprimer</span>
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
</main>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('courseSearch');
    const categoryFilter = document.getElementById('categoryFilter');
    const courseTableBody = document.getElementById('courseTableBody');
    
    function filterCourses() {
        const searchTerm = searchInput.value.toLowerCase();
        const categoryTerm = categoryFilter.value;
        
        const rows = courseTableBody.getElementsByTagName('tr');
        
        for (let i = 0; i < rows.length; i++) {
            const row = rows[i];
            const titleCell = row.getElementsByTagName('td')[1];
            const category = row.getAttribute('data-category');
            
            const titleText = titleCell.textContent.toLowerCase();
            
            const matchesSearch = searchTerm === '' || titleText.includes(searchTerm);
            const matchesCategory = categoryTerm === '' || category === categoryTerm;
            
            if (matchesSearch && matchesCategory) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        }
    }
    
    searchInput.addEventListener('input', filterCourses);
    categoryFilter.addEventListener('change', filterCourses);
});
</script>

<?php include '../includes/footer.php'; ?>