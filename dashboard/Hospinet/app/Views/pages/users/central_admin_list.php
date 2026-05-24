<?php
$pageTitle = 'Administration Centrale - HospiNet';
?>
<div class="container-fluid py-4">
    <style>
        @media (max-width: 768px) {
            .table-responsive { overflow-x: auto; }
            .card-header .h3, .card-title { font-size: 1.2rem; }
            .table th, .table td { font-size: 0.95rem; }
            .avatar { width: 28px !important; height: 28px !important; }
        }
        .dashboard-card-modern { border-radius: 1rem; border: none; box-shadow: 0 2px 8px rgba(40,167,69,0.08); }
        .dashboard-card-modern .card-header { background: #f8f9fa; border-bottom: 1px solid #e9ecef; }
        .dashboard-card-modern .card-title { color: #28A745; font-weight: 600; }
        .badge-role { font-size: 0.95em; padding: 0.5em 0.8em; border-radius: 1em; }
        .btn-action { min-width: 120px; }
    </style>
    
    <!-- En-tête -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0">
                        <i class="fas fa-building text-danger me-2"></i>Administration Centrale
                    </h1>
                    <p class="text-muted">Gestion des administrateurs du système national</p>
                </div>
                <div class="d-flex gap-2">
                    <a href="<?= htmlspecialchars(($basePath ?? '/') . '/users/admin-selection') ?>" class="btn btn-outline-success">
                        <i class="fas fa-arrow-left me-2"></i>Retour à la sélection
                    </a>
                    <a href="<?= htmlspecialchars(($basePath ?? '/') . '/users/create') ?>" class="btn btn-success">
                        <i class="fas fa-user-plus me-1"></i>Nouvel administrateur
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Messages d'alerte -->
    <?php if (isset($_SESSION['success_message'])): ?>
    <div class="row mb-4">
        <div class="col-12">
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?= $_SESSION['success_message'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                <?php unset($_SESSION['success_message']); ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if (isset($_SESSION['error_message'])): ?>
    <div class="row mb-4">
        <div class="col-12">
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?= htmlspecialchars($_SESSION['error_message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                <?php unset($_SESSION['error_message']); ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Statistiques -->
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center">
                    <div class="display-4 text-danger mb-2">
                        <i class="fas fa-users"></i>
                    </div>
                    <h5 class="card-title"><?= count($admins) ?></h5>
                    <p class="text-muted mb-0">Administrateurs centraux</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center">
                    <div class="display-4 text-success mb-2">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <h5 class="card-title">
                        <?= count(array_filter($admins, fn($admin) => $admin['statut'] === 'Actif')) ?>
                    </h5>
                    <p class="text-muted mb-0">Comptes actifs</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center">
                    <div class="display-4 text-warning mb-2">
                        <i class="fas fa-clock"></i>
                    </div>
                    <h5 class="card-title">
                        <?= count(array_filter($admins, fn($admin) => $admin['statut'] !== 'Actif')) ?>
                    </h5>
                    <p class="text-muted mb-0">Comptes inactifs/suspendus</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Tableau des administrateurs -->
    <div class="row">
        <div class="col-12">
            <div class="card dashboard-card-modern">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-list me-2"></i>Liste des Administrateurs Centraux
                    </h5>
                </div>
                <div class="card-body">
                    <?php if (empty($admins)): ?>
                        <div class="text-center py-5">
                            <i class="fas fa-user-shield fa-3x text-muted mb-3"></i>
                            <p class="text-muted">Aucun administrateur central trouvé.</p>
                            <a href="<?= htmlspecialchars(($basePath ?? '/') . '/users/create') ?>" class="btn btn-success">
                                <i class="fas fa-user-plus me-2"></i>Créer un administrateur central
                            </a>
                        </div>
                    <?php else: ?>
                        <!-- Barre de recherche et filtres -->
                        <div class="row mb-4">
                            <div class="col-md-8">
                                <div class="input-group">
                                    <span class="input-group-text bg-light">
                                        <i class="fas fa-search"></i>
                                    </span>
                                    <input type="text" class="form-control" id="searchInput" placeholder="Rechercher par nom, prénom, email ou identifiant...">
                                    <button class="btn btn-outline-secondary" type="button" id="clearSearch">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <select class="form-select" id="filterStatut">
                                    <option value="">Tous les statuts</option>
                                    <option value="Actif">Actif</option>
                                    <option value="Suspendu">Suspendu</option>
                                    <option value="Inactif">Inactif</option>
                                </select>
                            </div>
                        </div>
                        
                        <!-- Message aucun résultat -->
                        <div class="alert alert-info d-none" id="noResults">
                            <i class="fas fa-info-circle me-2"></i>
                            Aucun administrateur ne correspond à vos critères de recherche.
                        </div>
                        
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>Administrateur</th>
                                        <th class="d-none d-md-table-cell">Email</th>
                                        <th>Téléphone</th>
                                        <th>Statut</th>
                                        <th>Date création</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($admins as $admin): ?>
                                    <tr class="admin-row" 
                                        data-nom="<?= htmlspecialchars(strtolower($admin['nom'] ?? '')) ?>" 
                                        data-prenom="<?= htmlspecialchars(strtolower($admin['prenom'] ?? '')) ?>" 
                                        data-email="<?= htmlspecialchars(strtolower($admin['email'] ?? '')) ?>" 
                                        data-username="<?= htmlspecialchars(strtolower($admin['username'] ?? '')) ?>" 
                                        data-statut="<?= htmlspecialchars($admin['statut'] ?? '') ?>">
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="avatar me-2 bg-white border border-danger rounded-circle d-flex align-items-center justify-content-center" style="width: 32px; height: 32px;">
                                                    <i class="fas fa-user-shield text-danger"></i>
                                                </div>
                                                <div>
                                                    <div class="fw-bold text-danger"><?= htmlspecialchars($admin['prenom'] . ' ' . $admin['nom']) ?></div>
                                                    <small class="text-muted">@<?= htmlspecialchars($admin['username'] ?? 'Aucun compte') ?></small>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="d-none d-md-table-cell"><?= htmlspecialchars($admin['email'] ?? 'Non spécifié') ?></td>
                                        <td><?= htmlspecialchars($admin['telephone'] ?? 'Non spécifié') ?></td>
                                        <td>
                                            <?php if (!empty($admin['statut'])): ?>
                                                <span class="badge <?= $admin['statut'] === 'Actif' ? 'bg-success' : ($admin['statut'] === 'Suspendu' ? 'bg-warning' : 'bg-danger') ?>">
                                                    <i class="fas fa-circle me-1"></i><?= htmlspecialchars($admin['statut']) ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if (!empty($admin['login_date_creation'])): ?>
                                                <?= date('d/m/Y', strtotime($admin['login_date_creation'])) ?>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="dropdown">
                                                <button class="btn btn-sm btn-outline-danger dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                                    <i class="fas fa-ellipsis-h"></i>
                                                </button>
                                                <ul class="dropdown-menu">
                                                    <?php if (empty($admin['id_login'])): ?>
                                                        <li><a class="dropdown-item" href="<?= htmlspecialchars(($basePath ?? '/') . '/users/' . $admin['id_utilisateur'] . '/create-login') ?>">
                                                            <i class="fas fa-plus-circle me-2 text-success"></i>Créer un compte
                                                        </a></li>
                                                    <?php else: ?>
                                                        <?php 
                                                        // Vérifier si c'est le propre compte de l'utilisateur connecté
                                                        $isOwnAccount = ($admin['id_login'] == ($_SESSION['user']['id'] ?? null));
                                                        ?>
                                                        <li><a class="dropdown-item" href="<?= htmlspecialchars(($basePath ?? '/') . '/users/login/' . $admin['id_login'] . '/edit') ?>">
                                                            <i class="fas fa-edit me-2 text-primary"></i>Modifier le compte
                                                        </a></li>
                                                        <li><a class="dropdown-item" href="<?= htmlspecialchars(($basePath ?? '/') . '/users/login/' . $admin['id_login'] . '/reset-password') ?>">
                                                            <i class="fas fa-key me-2 text-warning"></i>Réinitialiser le mot de passe
                                                        </a></li>
                                                        <?php if (!$isOwnAccount): ?>
                                                        <li>
                                                            <form method="POST" action="<?= htmlspecialchars(($basePath ?? '/') . '/users/login/' . $admin['id_login'] . '/status') ?>" class="d-inline">
                                                                <input type="hidden" name="csrf_token" value="<?= \App\Core\Security::generateCsrfToken() ?>">
                                                                <button type="submit" class="dropdown-item text-<?= $admin['statut'] === 'Actif' ? 'warning' : 'success' ?>">
                                                                    <i class="fas fa-<?= $admin['statut'] === 'Actif' ? 'pause' : 'play' ?> me-2"></i>
                                                                    <?= $admin['statut'] === 'Actif' ? 'Suspendre' : 'Activer' ?>
                                                                </button>
                                                            </form>
                                                        </li>
                                                        <li><hr class="dropdown-divider"></li>
                                                        <li>
                                                            <form method="POST" action="<?= htmlspecialchars(($basePath ?? '/') . '/users/login/' . $admin['id_login'] . '/delete') ?>" class="d-inline">
                                                                <input type="hidden" name="csrf_token" value="<?= \App\Core\Security::generateCsrfToken() ?>">
                                                                <button type="submit" class="dropdown-item text-danger" onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce compte ?')">
                                                                    <i class="fas fa-trash me-2"></i>Supprimer le compte
                                                                </button>
                                                            </form>
                                                        </li>
                                                        <?php else: ?>
                                                        <li><hr class="dropdown-divider"></li>
                                                        <li><span class="dropdown-item-text text-muted"><i class="fas fa-shield-alt me-2"></i>Votre compte (protection activée)</span></li>
                                                        <?php endif; ?>
                                                    <?php endif; ?>
                                                </ul>
                                            </div>
                                        </td>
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

<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('searchInput');
    const filterStatut = document.getElementById('filterStatut');
    const clearSearch = document.getElementById('clearSearch');
    const adminRows = document.querySelectorAll('.admin-row');
    const noResults = document.getElementById('noResults');
    const tableContainer = document.querySelector('.table-responsive');
    
    // Fonction de filtrage
    function filterAdmins() {
        const searchTerm = searchInput.value.toLowerCase().trim();
        const selectedStatut = filterStatut.value;
        let visibleCount = 0;
        
        adminRows.forEach(row => {
            const nom = row.getAttribute('data-nom');
            const prenom = row.getAttribute('data-prenom');
            const email = row.getAttribute('data-email');
            const username = row.getAttribute('data-username');
            const statut = row.getAttribute('data-statut');
            
            // Vérifier la recherche textuelle
            const matchesSearch = !searchTerm || 
                nom.includes(searchTerm) || 
                prenom.includes(searchTerm) || 
                email.includes(searchTerm) || 
                username.includes(searchTerm);
            
            // Vérifier le filtre statut
            const matchesStatut = !selectedStatut || statut === selectedStatut;
            
            // Afficher ou masquer la ligne
            if (matchesSearch && matchesStatut) {
                row.style.display = '';
                visibleCount++;
            } else {
                row.style.display = 'none';
            }
        });
        
        // Afficher le message "aucun résultat"
        if (visibleCount === 0) {
            noResults.classList.remove('d-none');
            tableContainer.classList.add('d-none');
        } else {
            noResults.classList.add('d-none');
            tableContainer.classList.remove('d-none');
        }
    }
    
    // Événements de recherche
    searchInput?.addEventListener('input', filterAdmins);
    filterStatut?.addEventListener('change', filterAdmins);
    
    // Bouton effacer la recherche
    clearSearch?.addEventListener('click', function() {
        searchInput.value = '';
        filterStatut.value = '';
        filterAdmins();
    });
});
</script>