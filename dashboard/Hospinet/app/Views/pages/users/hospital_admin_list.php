<?php
$pageTitle = 'Administration Hôpital - ' . htmlspecialchars($hospital['nom']);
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
                        <i class="fas fa-hospital text-primary me-2"></i>Gestion du Personnel - <?= htmlspecialchars($hospital['nom']) ?>
                    </h1>
                    <p class="text-muted">
                        Gestion de tout le personnel de l'hôpital<br>
                        <small>
                            <i class="fas fa-map-marker-alt me-1"></i><?= htmlspecialchars($hospital['ville'] ?? 'Ville non spécifiée') ?> |
                            <i class="fas fa-phone me-1"></i><?= htmlspecialchars($hospital['telephone'] ?? 'Téléphone non spécifié') ?>
                        </small>
                    </p>
                </div>
                <div class="d-flex gap-2">
                    <a href="<?= htmlspecialchars(($basePath ?? '/') . '/users/admin-selection') ?>" class="btn btn-outline-success">
                        <i class="fas fa-arrow-left me-2"></i>Retour à la sélection
                    </a>
                    <a href="<?= htmlspecialchars(($basePath ?? '/') . '/users/create?hospital_id=' . $hospital['id_etablissement']) ?>" class="btn btn-success">
                        <i class="fas fa-user-plus me-1"></i>Ajouter du personnel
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

    <!-- Informations de l'hôpital -->
    <div class="row mb-4">
        <div class="col-md-6">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-primary text-white">
                    <h6 class="mb-0"><i class="fas fa-info-circle me-2"></i>Informations de l'hôpital</h6>
                </div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-4">Nom:</dt>
                        <dd class="col-sm-8"><?= htmlspecialchars($hospital['nom']) ?></dd>
                        
                        <dt class="col-sm-4">Adresse:</dt>
                        <dd class="col-sm-8"><?= htmlspecialchars($hospital['adresse'] ?? 'Non spécifiée') ?></dd>
                        
                        <dt class="col-sm-4">Ville:</dt>
                        <dd class="col-sm-8"><?= htmlspecialchars($hospital['ville'] ?? 'Non spécifiée') ?></dd>
                        
                        <dt class="col-sm-4">Téléphone:</dt>
                        <dd class="col-sm-8"><?= htmlspecialchars($hospital['telephone'] ?? 'Non spécifié') ?></dd>
                        
                        <dt class="col-sm-4">Email:</dt>
                        <dd class="col-sm-8"><?= htmlspecialchars($hospital['email'] ?? 'Non spécifié') ?></dd>
                    </dl>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-primary text-white">
                    <h6 class="mb-0"><i class="fas fa-chart-bar me-2"></i>Statistiques</h6>
                </div>
                <div class="card-body">
                    <div class="row text-center g-3">
                        <div class="col-6 col-md-3">
                            <div class="p-3 bg-primary bg-opacity-10 rounded">
                                <div class="display-6 text-primary">
                                    <?= count(array_filter($admins, fn($admin) => $admin['role'] === 'Admin')) ?>
                                </div>
                                <small class="text-muted d-block mt-2"><i class="fas fa-user-shield me-1"></i>Administrateurs</small>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="p-3 bg-info bg-opacity-10 rounded">
                                <div class="display-6 text-info">
                                    <?= count(array_filter($admins, fn($admin) => $admin['role'] === 'Medecin')) ?>
                                </div>
                                <small class="text-muted d-block mt-2"><i class="fas fa-user-md me-1"></i>Médecins</small>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="p-3 bg-success bg-opacity-10 rounded">
                                <div class="display-6 text-success">
                                    <?= count(array_filter($admins, fn($admin) => $admin['role'] === 'Infirmier')) ?>
                                </div>
                                <small class="text-muted d-block mt-2"><i class="fas fa-user-nurse me-1"></i>Infirmiers</small>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="p-3 bg-warning bg-opacity-10 rounded">
                                <div class="display-6 text-warning">
                                    <?= count(array_filter($admins, fn($admin) => $admin['role'] === 'Secretaire')) ?>
                                </div>
                                <small class="text-muted d-block mt-2"><i class="fas fa-user-tie me-1"></i>Secrétaires</small>
                            </div>
                        </div>
                    </div>
                    <hr class="my-3">
                    <div class="row text-center">
                        <div class="col-4">
                            <div class="display-6 text-primary"><?= count($admins) ?></div>
                            <small class="text-muted">Total Personnel</small>
                        </div>
                        <div class="col-4">
                            <div class="display-6 text-success">
                                <?= count(array_filter($admins, fn($admin) => $admin['statut'] === 'Actif')) ?>
                            </div>
                            <small class="text-muted">Actifs</small>
                        </div>
                        <div class="col-4">
                            <div class="display-6 text-warning">
                                <?= count(array_filter($admins, fn($admin) => $admin['statut'] !== 'Actif')) ?>
                            </div>
                            <small class="text-muted">Inactifs</small>
                        </div>
                    </div>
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
                        <i class="fas fa-list me-2"></i>Personnel de l'hôpital
                    </h5>
                </div>
                <div class="card-body">
                    <?php if (empty($admins)): ?>
                        <div class="text-center py-5">
                            <i class="fas fa-users fa-3x text-muted mb-3"></i>
                            <p class="text-muted">Aucun personnel trouvé pour cet hôpital.</p>
                            <a href="<?= htmlspecialchars(($basePath ?? '/') . '/users/create?hospital_id=' . $hospital['id_etablissement']) ?>" class="btn btn-success">
                                <i class="fas fa-user-plus me-2"></i>Ajouter du personnel pour cet hôpital
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>Employé</th>
                                        <th>Catégorie</th>
                                        <th>Spécialisation</th>
                                        <th class="d-none d-md-table-cell">Email</th>
                                        <th>Téléphone</th>
                                        <th>Statut</th>
                                        <th>Date création</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($admins as $admin): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <?php
                                                // Icône selon le rôle
                                                $roleIcon = [
                                                    'Admin' => 'fa-user-shield text-primary',
                                                    'Medecin' => 'fa-user-md text-info',
                                                    'Infirmier' => 'fa-user-nurse text-success',
                                                    'Secretaire' => 'fa-user-tie text-warning'
                                                ];
                                                $iconClass = $roleIcon[$admin['role']] ?? 'fa-user text-secondary';
                                                ?>
                                                <div class="avatar me-2 bg-white border rounded-circle d-flex align-items-center justify-content-center" style="width: 32px; height: 32px;">
                                                    <i class="fas <?= $iconClass ?>"></i>
                                                </div>
                                                <div>
                                                    <div class="fw-bold"><?= htmlspecialchars($admin['prenom'] . ' ' . $admin['nom']) ?></div>
                                                    <small class="text-muted">@<?= htmlspecialchars($admin['username'] ?? 'Aucun compte') ?></small>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <?php
                                            // Badge selon le rôle
                                            $roleBadge = [
                                                'Admin' => 'bg-primary',
                                                'Medecin' => 'bg-info',
                                                'Infirmier' => 'bg-success',
                                                'Secretaire' => 'bg-warning text-dark'
                                            ];
                                            $roleLabel = [
                                                'Admin' => 'Administratif',
                                                'Medecin' => 'Médical',
                                                'Infirmier' => 'Paramédical',
                                                'Secretaire' => 'Logistique'
                                            ];
                                            $badgeClass = $roleBadge[$admin['role']] ?? 'bg-secondary';
                                            $label = $roleLabel[$admin['role']] ?? $admin['role'];
                                            ?>
                                            <span class="badge <?= $badgeClass ?> badge-role">
                                                <?= htmlspecialchars($label) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="text-dark fw-medium"><?= htmlspecialchars($admin['specialisation'] ?? 'Non spécifié') ?></span>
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
                                                <button class="btn btn-sm btn-outline-primary dropdown-toggle" type="button" data-bs-toggle="dropdown">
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