<?php
session_start();
require_once 'includes/db.php';

// Vérifier si l'utilisateur est admin
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    header('Location: index.php');
    exit;
}

// Traitement des actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $testimonial_id = (int)($_POST['testimonial_id'] ?? 0);
    
    if ($action === 'approve' && $testimonial_id > 0) {
        try {
            $stmt = $pdo->prepare("UPDATE testimonials SET status = 'approved', approved_at = CURRENT_TIMESTAMP WHERE id = ?");
            $stmt->execute([$testimonial_id]);
            $success_message = "Témoignage approuvé avec succès !";
        } catch (Exception $e) {
            $error_message = "Erreur lors de l'approbation : " . $e->getMessage();
        }
    } elseif ($action === 'reject' && $testimonial_id > 0) {
        try {
            $stmt = $pdo->prepare("UPDATE testimonials SET status = 'rejected' WHERE id = ?");
            $stmt->execute([$testimonial_id]);
            $success_message = "Témoignage rejeté.";
        } catch (Exception $e) {
            $error_message = "Erreur lors du rejet : " . $e->getMessage();
        }
    } elseif ($action === 'delete' && $testimonial_id > 0) {
        try {
            $stmt = $pdo->prepare("DELETE FROM testimonials WHERE id = ?");
            $stmt->execute([$testimonial_id]);
            $success_message = "Témoignage supprimé.";
        } catch (Exception $e) {
            $error_message = "Erreur lors de la suppression : " . $e->getMessage();
        }
    }
}

// Récupérer tous les témoignages
try {
    $stmt = $pdo->query("SELECT * FROM testimonials ORDER BY created_at DESC");
    $testimonials = $stmt->fetchAll();
} catch (Exception $e) {
    $testimonials = [];
    $error_message = "Erreur lors de la récupération des témoignages : " . $e->getMessage();
}

$page_title = "Administration des Témoignages - UnitySoftConnect";
require_once 'includes/header.php';
?>

<main class="pt-5 mt-5">
    <div class="container">
        <div class="row">
            <div class="col-12">
                <h1 class="mb-4">Administration des Témoignages</h1>
                
                <?php if (isset($success_message)): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?php echo htmlspecialchars($success_message); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <?php if (isset($error_message)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?php echo htmlspecialchars($error_message); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <div class="row">
                    <?php if (empty($testimonials)): ?>
                        <div class="col-12">
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-2"></i>
                                Aucun témoignage trouvé.
                            </div>
                        </div>
                    <?php else: ?>
                        <?php foreach ($testimonials as $testimonial): ?>
                            <div class="col-md-6 col-lg-4 mb-4">
                                <div class="card h-100">
                                    <div class="card-header d-flex justify-content-between align-items-center">
                                        <span class="badge bg-<?php echo $testimonial['status'] === 'approved' ? 'success' : ($testimonial['status'] === 'rejected' ? 'danger' : 'warning'); ?>">
                                            <?php echo ucfirst($testimonial['status']); ?>
                                        </span>
                                        <small class="text-muted">
                                            <?php echo date('d/m/Y H:i', strtotime($testimonial['created_at'])); ?>
                                        </small>
                                    </div>
                                    <div class="card-body">
                                        <h5 class="card-title"><?php echo htmlspecialchars($testimonial['name']); ?></h5>
                                        <?php if ($testimonial['company'] || $testimonial['position']): ?>
                                            <p class="text-muted small mb-2">
                                                <?php 
                                                $details = [];
                                                if ($testimonial['position']) $details[] = htmlspecialchars($testimonial['position']);
                                                if ($testimonial['company']) $details[] = htmlspecialchars($testimonial['company']);
                                                echo implode(', ', $details);
                                                ?>
                                            </p>
                                        <?php endif; ?>
                                        <p class="card-text"><?php echo htmlspecialchars($testimonial['message']); ?></p>
                                        <div class="mb-2">
                                            <strong>Note:</strong>
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                <i class="fas fa-star <?php echo $i <= $testimonial['rating'] ? 'text-warning' : 'text-muted'; ?>"></i>
                                            <?php endfor; ?>
                                        </div>
                                        <p class="small text-muted mb-0">
                                            <i class="fas fa-envelope me-1"></i>
                                            <?php echo htmlspecialchars($testimonial['email']); ?>
                                        </p>
                                    </div>
                                    <div class="card-footer">
                                        <div class="btn-group w-100" role="group">
                                            <?php if ($testimonial['status'] !== 'approved'): ?>
                                                <form method="POST" class="d-inline">
                                                    <input type="hidden" name="action" value="approve">
                                                    <input type="hidden" name="testimonial_id" value="<?php echo $testimonial['id']; ?>">
                                                    <button type="submit" class="btn btn-success btn-sm" onclick="return confirm('Approuver ce témoignage ?')">
                                                        <i class="fas fa-check"></i> Approuver
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                            
                                            <?php if ($testimonial['status'] !== 'rejected'): ?>
                                                <form method="POST" class="d-inline">
                                                    <input type="hidden" name="action" value="reject">
                                                    <input type="hidden" name="testimonial_id" value="<?php echo $testimonial['id']; ?>">
                                                    <button type="submit" class="btn btn-warning btn-sm" onclick="return confirm('Rejeter ce témoignage ?')">
                                                        <i class="fas fa-times"></i> Rejeter
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                            
                                            <form method="POST" class="d-inline">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="testimonial_id" value="<?php echo $testimonial['id']; ?>">
                                                <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Supprimer définitivement ce témoignage ?')">
                                                    <i class="fas fa-trash"></i> Supprimer
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                
                <div class="mt-4">
                    <a href="index.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left me-2"></i>Retour à l'accueil
                    </a>
                </div>
            </div>
        </div>
    </div>
</main>

<?php require_once 'includes/footer.php'; ?>