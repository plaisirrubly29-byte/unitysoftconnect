<?php
require_once 'admin_auth.php';
require_once 'db_admin.php';

$page_title = 'Ajouter un utilisateur à un cours';
include 'admin_header.php';

// Récupérer l'ID du cours depuis l'URL
$course_id = isset($_GET['course_id']) ? (int)$_GET['course_id'] : 0;

// Vérifier si le cours existe
$course = null;
if ($course_id > 0) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM courses WHERE id = ?");
        $stmt->execute([$course_id]);
        $course = $stmt->fetch();
    } catch (Exception $e) {
        $error = "Erreur lors de la récupération du cours : " . $e->getMessage();
    }
}

if (!$course) {
    die("Cours non trouvé.");
}

// Récupérer tous les utilisateurs
$users = [];
try {
    $stmt = $pdo->query("SELECT id, first_name, last_name, email FROM users ORDER BY first_name, last_name");
    $users = $stmt->fetchAll();
} catch (Exception $e) {
    $error = "Erreur lors de la récupération des utilisateurs : " . $e->getMessage();
}

// Traitement du formulaire d'ajout d'utilisateur
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_user'])) {
    $user_id = (int)($_POST['user_id'] ?? 0);
    $payment_status = trim($_POST['payment_status'] ?? 'completed');
    $payment_amount = (int)($_POST['payment_amount'] ?? $course['price_htg']);
    $payment_method = trim($_POST['payment_method'] ?? 'admin');
    $notes = trim($_POST['notes'] ?? '');
    
    if ($user_id <= 0) {
        $error = 'Veuillez sélectionner un utilisateur.';
    } else {
        try {
            // Vérifier si l'utilisateur est déjà inscrit
            $stmt = $pdo->prepare("SELECT id FROM course_enrollments WHERE user_id = ? AND course_id = ?");
            $stmt->execute([$user_id, $course_id]);
            $existing = $stmt->fetch();
            
            if ($existing) {
                $error = 'Cet utilisateur est déjà inscrit à ce cours.';
            } else {
                // Ajouter l'utilisateur au cours
                $stmt = $pdo->prepare("INSERT INTO course_enrollments (user_id, course_id, payment_status, payment_amount, payment_method, admin_added, admin_id, notes) VALUES (?, ?, ?, ?, ?, 1, ?, ?)");
                $result = $stmt->execute([
                    $user_id, $course_id, $payment_status, $payment_amount, $payment_method, 
                    $_SESSION['user_id'], $notes
                ]);
                
                if ($result) {
                    $message = 'Utilisateur ajouté au cours avec succès.';
                } else {
                    $error = 'Erreur lors de l\'ajout de l\'utilisateur au cours.';
                }
            }
        } catch (Exception $e) {
            $error = 'Erreur lors de l\'ajout de l\'utilisateur : ' . $e->getMessage();
        }
    }
}

// Récupérer les utilisateurs inscrits au cours
$enrolledUsers = [];
try {
    $stmt = $pdo->prepare("
        SELECT ce.*, u.first_name, u.last_name, u.email 
        FROM course_enrollments ce 
        JOIN users u ON ce.user_id = u.id 
        WHERE ce.course_id = ? 
        ORDER BY ce.enrollment_date DESC
    ");
    $stmt->execute([$course_id]);
    $enrolledUsers = $stmt->fetchAll();
} catch (Exception $e) {
    $error = "Erreur lors de la récupération des inscriptions : " . $e->getMessage();
}
?>

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title mb-0">Ajouter un utilisateur au cours "<?php echo htmlspecialchars($course['title']); ?>"</h3>
                    <a href="manage_courses.php" class="btn btn-secondary btn-sm">Retour aux cours</a>
                </div>
                <div class="card-body">
                    <?php if ($message): ?>
                        <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
                    <?php endif; ?>
                    
                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                    <?php endif; ?>
                    
                    <form method="POST" class="mb-4">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="user_id" class="form-label">Utilisateur *</label>
                                <select class="form-select" id="user_id" name="user_id" required>
                                    <option value="">Sélectionnez un utilisateur</option>
                                    <?php foreach ($users as $user): ?>
                                        <option value="<?php echo $user['id']; ?>">
                                            <?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name'] . ' (' . $user['email'] . ')'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="payment_status" class="form-label">Statut de paiement</label>
                                <select class="form-select" id="payment_status" name="payment_status">
                                    <option value="completed">Payé</option>
                                    <option value="pending">En attente</option>
                                    <option value="failed">Échoué</option>
                                    <option value="refunded">Remboursé</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label for="payment_amount" class="form-label">Montant (HTG)</label>
                                <input type="number" class="form-control" id="payment_amount" name="payment_amount" 
                                       value="<?php echo htmlspecialchars($course['price_htg']); ?>" min="0">
                            </div>
                            
                            <div class="col-md-4 mb-3">
                                <label for="payment_method" class="form-label">Méthode de paiement</label>
                                <select class="form-select" id="payment_method" name="payment_method">
                                    <option value="admin">Ajout administrateur</option>
                                    <option value="moncash">MonCash</option>
                                    <option value="paypal">PayPal</option>
                                    <option value="stripe">Stripe</option>
                                    <option value="other">Autre</option>
                                </select>
                            </div>
                            
                            <div class="col-md-4 mb-3">
                                <label for="notes" class="form-label">Notes</label>
                                <input type="text" class="form-control" id="notes" name="notes" placeholder="Informations supplémentaires">
                            </div>
                        </div>
                        
                        <button type="submit" name="add_user" class="btn btn-primary">Ajouter l'utilisateur au cours</button>
                    </form>
                    
                    <hr>
                    
                    <h4>Utilisateurs inscrits (<?php echo count($enrolledUsers); ?>)</h4>
                    <?php if (empty($enrolledUsers)): ?>
                        <p class="text-muted">Aucun utilisateur n'est encore inscrit à ce cours.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Utilisateur</th>
                                        <th>Email</th>
                                        <th>Date d'inscription</th>
                                        <th>Statut</th>
                                        <th>Montant</th>
                                        <th>Méthode</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($enrolledUsers as $enrollment): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($enrollment['first_name'] . ' ' . $enrollment['last_name']); ?></td>
                                            <td><?php echo htmlspecialchars($enrollment['email']); ?></td>
                                            <td><?php echo date('d/m/Y H:i', strtotime($enrollment['enrollment_date'])); ?></td>
                                            <td>
                                                <span class="badge bg-<?php 
                                                    switch($enrollment['payment_status']) {
                                                        case 'completed': echo 'success'; break;
                                                        case 'pending': echo 'warning'; break;
                                                        case 'failed': echo 'danger'; break;
                                                        case 'refunded': echo 'secondary'; break;
                                                        default: echo 'secondary';
                                                    }
                                                ?>">
                                                    <?php echo ucfirst($enrollment['payment_status']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo $enrollment['payment_amount'] ? number_format($enrollment['payment_amount'], 0, ',', ' ') . ' HTG' : 'N/A'; ?></td>
                                            <td><?php echo htmlspecialchars(ucfirst($enrollment['payment_method'])); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'admin_footer.php'; ?>