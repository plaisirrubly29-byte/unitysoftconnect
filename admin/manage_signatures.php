<?php
require_once 'admin_auth.php';
require_once 'db_admin.php';

$page_title = 'Gestion des Signatures Électroniques';
include 'admin_header.php';

// Handle form submission for adding/updating signatures
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_signature'])) {
    $user_type = trim($_POST['user_type'] ?? '');
    $signature_name = trim($_POST['signature_name'] ?? '');
    $signature_title = trim($_POST['signature_title'] ?? '');
    
    if (empty($user_type) || empty($signature_name)) {
        $error = 'Le type d\'utilisateur et le nom sont requis.';
    } else {
        try {
            // Check if a signature already exists for this user type
            $stmt = $pdo->prepare("SELECT id FROM electronic_signatures WHERE user_type = ?");
            $stmt->execute([$user_type]);
            $existing = $stmt->fetch();
            
            if ($existing) {
                // Update existing signature
                $stmt = $pdo->prepare("UPDATE electronic_signatures SET signature_name = ?, signature_title = ?, updated_at = datetime('now') WHERE user_type = ?");
                $result = $stmt->execute([$signature_name, $signature_title, $user_type]);
                
                if ($result) {
                    $message = 'Signature mise à jour avec succès.';
                } else {
                    $error = 'Erreur lors de la mise à jour de la signature.';
                }
            } else {
                // Insert new signature
                $stmt = $pdo->prepare("INSERT INTO electronic_signatures (user_type, signature_name, signature_title) VALUES (?, ?, ?)");
                $result = $stmt->execute([$user_type, $signature_name, $signature_title]);
                
                if ($result) {
                    $message = 'Signature ajoutée avec succès.';
                } else {
                    $error = 'Erreur lors de l\'ajout de la signature.';
                }
            }
        } catch (Exception $e) {
            $error = 'Erreur lors de l\'enregistrement de la signature : ' . $e->getMessage();
        }
    }
}

// Get all existing signatures
$signatures = [];
try {
    $stmt = $pdo->query("SELECT * FROM electronic_signatures ORDER BY user_type");
    $signatures = $stmt->fetchAll();
} catch (Exception $e) {
    $error = "Erreur lors de la récupération des signatures : " . $e->getMessage();
}
?>

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title mb-0">Gestion des Signatures Électroniques</h3>
                    <a href="dashboard.php" class="btn btn-secondary btn-sm">Retour au dashboard</a>
                </div>
                <div class="card-body">
                    <?php if ($message): ?>
                        <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
                    <?php endif; ?>
                    
                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                    <?php endif; ?>
                    
                    <form method="POST" class="mb-4">
                        <h4>Ajouter/Mettre à jour une signature</h4>
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label for="user_type" class="form-label">Type d'utilisateur *</label>
                                <select class="form-select" id="user_type" name="user_type" required>
                                    <option value="">Sélectionnez un type</option>
                                    <option value="instructor">Instructeur</option>
                                    <option value="ceo">CEO</option>
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="signature_name" class="form-label">Nom *</label>
                                <input type="text" class="form-control" id="signature_name" name="signature_name" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="signature_title" class="form-label">Titre</label>
                                <input type="text" class="form-control" id="signature_title" name="signature_title" placeholder="Ex: Directeur général">
                            </div>
                        </div>
                        
                        <button type="submit" name="save_signature" class="btn btn-primary">Enregistrer la signature</button>
                    </form>
                    
                    <hr>
                    
                    <h4>Signatures existantes</h4>
                    <?php if (empty($signatures)): ?>
                        <p class="text-muted">Aucune signature n'a encore été enregistrée.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Type</th>
                                        <th>Nom</th>
                                        <th>Titre</th>
                                        <th>Date de création</th>
                                        <th>Dernière mise à jour</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($signatures as $signature): ?>
                                        <tr>
                                            <td>
                                                <span class="badge bg-<?php echo $signature['user_type'] === 'instructor' ? 'info' : 'success'; ?>">
                                                    <?php echo ucfirst($signature['user_type']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo htmlspecialchars($signature['signature_name']); ?></td>
                                            <td><?php echo htmlspecialchars($signature['signature_title'] ?? 'N/A'); ?></td>
                                            <td><?php echo date('d/m/Y H:i', strtotime($signature['created_at'])); ?></td>
                                            <td><?php echo date('d/m/Y H:i', strtotime($signature['updated_at'])); ?></td>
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