<?php
require_once 'admin_auth.php';
require_once 'db_admin.php';

$page_title = 'Gestion des Utilisateurs';
$path_prefix = '../';
include '../includes/header.php';

// Traitement des actions
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && isset($_POST['user_id'])) {
        $userId = (int)$_POST['user_id'];
        
        switch ($_POST['action']) {
            case 'promote':
                if (promoteToAdmin($pdo, $userId)) {
                    $message = 'Utilisateur promu administrateur avec succès.';
                } else {
                    $error = 'Impossible de promouvoir cet utilisateur.';
                }
                break;
                
            case 'demote':
                if (demoteAdmin($pdo, $userId)) {
                    $message = 'Administrateur rétrogradé avec succès.';
                } else {
                    $error = 'Impossible de rétrograder cet administrateur (dernier admin).';
                }
                break;
                
            case 'delete':
                if (deleteUser($pdo, $userId)) {
                    $message = 'Utilisateur supprimé avec succès.';
                } else {
                    $error = 'Impossible de supprimer cet utilisateur (dernier admin).';
                }
                break;
        }
    }
}

$users = getAllUsers($pdo);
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
                <h1 class="mb-3 mb-md-0">Gestion des Utilisateurs</h1>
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
    
    <div class="card border-0 shadow-sm mb-5">
        <div class="card-header bg-white">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center">
                <div class="d-flex align-items-center mb-2 mb-md-0">
                    <i class="fas fa-users fa-lg text-primary me-2"></i>
                    <h5 class="card-title mb-0">Liste des utilisateurs</h5>
                </div>
                <span class="badge bg-primary d-flex align-items-center">
                    <i class="fas fa-users me-1"></i>
                    <?php echo count($users); ?> utilisateurs
                </span>
            </div>
        </div>
        <div class="card-body">
            <div class="row mb-3">
                <div class="col-md-6">
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-search"></i></span>
                        <input type="text" class="form-control" placeholder="Rechercher un utilisateur..." id="userSearch">
                    </div>
                </div>
                <div class="col-md-6">
                    <select class="form-select" id="roleFilter">
                        <option value="">Tous les rôles</option>
                        <option value="admin">Administrateurs</option>
                        <option value="user">Utilisateurs</option>
                    </select>
                </div>
            </div>
            
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nom</th>
                            <th>Email</th>
                            <th>Date d'inscription</th>
                            <th>Rôle</th>
                            <th class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="userTableBody">
                        <?php foreach ($users as $user): ?>
                        <tr data-role="<?php echo $user['is_admin'] == 1 ? 'admin' : 'user'; ?>">
                            <td><?php echo htmlspecialchars($user['id']); ?></td>
                            <td><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></td>
                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                            <td><?php echo date('d/m/Y', strtotime($user['created_at'])); ?></td>
                            <td>
                                <?php if ($user['is_admin'] == 1): ?>
                                    <span class="badge bg-warning text-dark">
                                        <i class="fas fa-user-shield me-1"></i>Administrateur
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-primary">
                                        <i class="fas fa-user me-1"></i>Utilisateur
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <div class="btn-group btn-group-sm flex-wrap" role="group">
                                    <?php if ($user['is_admin'] == 1): ?>
                                        <?php if ($user['email'] !== 'adminusc@unitysoftconnect.com'): ?>
                                            <form method="POST" class="d-inline">
                                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                <input type="hidden" name="action" value="demote">
                                                <button type="submit" class="btn btn-warning" 
                                                        title="Rétrograder"
                                                        onclick="return confirm('Êtes-vous sûr de vouloir rétrograder cet administrateur ?')">
                                                    <i class="fas fa-user-minus"></i>
                                                    <span class="d-none d-md-inline ms-1">Rétrograder</span>
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <button class="btn btn-secondary" disabled title="Compte principal">
                                                <i class="fas fa-lock"></i>
                                                <span class="d-none d-md-inline ms-1">Principal</span>
                                            </button>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                            <input type="hidden" name="action" value="promote">
                                            <button type="submit" class="btn btn-success" title="Promouvoir">
                                                <i class="fas fa-user-plus"></i>
                                                <span class="d-none d-md-inline ms-1">Promouvoir</span>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                    
                                    <?php if ($user['email'] !== 'adminusc@unitysoftconnect.com'): ?>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                            <input type="hidden" name="action" value="delete">
                                            <button type="submit" class="btn btn-danger" 
                                                    title="Supprimer"
                                                    onclick="return confirm('Êtes-vous sûr de vouloir supprimer cet utilisateur ? Cette action est irréversible.')">
                                                <i class="fas fa-trash"></i>
                                                <span class="d-none d-md-inline ms-1">Supprimer</span>
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <button class="btn btn-secondary" disabled title="Compte protégé">
                                            <i class="fas fa-lock"></i>
                                            <span class="d-none d-md-inline ms-1">Protégé</span>
                                        </button>
                                    <?php endif; ?>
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
    const searchInput = document.getElementById('userSearch');
    const roleFilter = document.getElementById('roleFilter');
    const userTableBody = document.getElementById('userTableBody');
    
    function filterUsers() {
        const searchTerm = searchInput.value.toLowerCase();
        const roleTerm = roleFilter.value;
        
        const rows = userTableBody.getElementsByTagName('tr');
        
        for (let i = 0; i < rows.length; i++) {
            const row = rows[i];
            const nameCell = row.getElementsByTagName('td')[1];
            const emailCell = row.getElementsByTagName('td')[2];
            const role = row.getAttribute('data-role');
            
            const nameText = nameCell.textContent.toLowerCase();
            const emailText = emailCell.textContent.toLowerCase();
            
            const matchesSearch = searchTerm === '' || 
                                nameText.includes(searchTerm) || 
                                emailText.includes(searchTerm);
            
            const matchesRole = roleTerm === '' || role === roleTerm;
            
            if (matchesSearch && matchesRole) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        }
    }
    
    searchInput.addEventListener('input', filterUsers);
    roleFilter.addEventListener('change', filterUsers);
});
</script>

<?php include '../includes/footer.php'; ?>