<?php
$pageTitle = 'Gestion des Utilisateurs - HospiNet';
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
                    <h1 class="h3 mb-0">Gestion des Utilisateurs</h1>
                    <p class="text-muted">Gérez les comptes de connexion des utilisateurs</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Menu de navigation par catégories d'utilisateurs -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card dashboard-card-modern">
                <div class="card-header bg-white">
                    <h5 class="card-title mb-0 text-success">
                        <i class="fas fa-filter me-2"></i>Sélectionner un type d'utilisateur
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <!-- Administration -->
                        <div class="col-lg-4 col-md-6">
                            <a href="<?= htmlspecialchars(($basePath ?? '/') . '/users?type=admin') ?>" 
                               class="text-decoration-none">
                                <div class="card h-100 border-0 shadow-sm hover-card <?= (isset($_GET['type']) && $_GET['type'] === 'admin') ? 'border-success border-2' : '' ?>" 
                                     style="transition: all 0.3s ease; cursor: pointer;">
                                    <div class="card-body text-center p-4">
                                        <div class="mb-3">
                                            <div class="icon-container bg-danger rounded-circle d-flex align-items-center justify-content-center mx-auto" 
                                                 style="width: 60px; height: 60px;">
                                                <i class="fas fa-user-shield text-white fs-3"></i>
                                            </div>
                                        </div>
                                        <h5 class="card-title fw-bold text-dark mb-2">Administration</h5>
                                        <p class="text-muted small mb-3">Administrateurs système</p>
                                        <div class="badge bg-danger px-3 py-2">
                                            <i class="fas fa-users me-1"></i>
                                            <?= $this->getUserCountByType('admin') ?> utilisateurs
                                        </div>
                                    </div>
                                </div>
                            </a>
                        </div>

                        <!-- Personnel -->
                        <div class="col-lg-4 col-md-6">
                            <a href="<?= htmlspecialchars(($basePath ?? '/') . '/users?type=personnel') ?>" 
                               class="text-decoration-none">
                                <div class="card h-100 border-0 shadow-sm hover-card <?= (isset($_GET['type']) && $_GET['type'] === 'personnel') ? 'border-success border-2' : '' ?>" 
                                     style="transition: all 0.3s ease; cursor: pointer;">
                                    <div class="card-body text-center p-4">
                                        <div class="mb-3">
                                            <div class="icon-container bg-primary rounded-circle d-flex align-items-center justify-content-center mx-auto" 
                                                 style="width: 60px; height: 60px;">
                                                <i class="fas fa-user-md text-white fs-3"></i>
                                            </div>
                                        </div>
                                        <h5 class="card-title fw-bold text-dark mb-2">Personnel</h5>
                                        <p class="text-muted small mb-3">Médecins, infirmiers, secrétaires</p>
                                        <div class="badge bg-primary px-3 py-2">
                                            <i class="fas fa-users me-1"></i>
                                            <?= $this->getUserCountByType('personnel') ?> utilisateurs
                                        </div>
                                    </div>
                                </div>
                            </a>
                        </div>

                        <!-- Patients/Simple utilisateurs -->
                        <div class="col-lg-4 col-md-6">
                            <a href="<?= htmlspecialchars(($basePath ?? '/') . '/users?type=patients') ?>" 
                               class="text-decoration-none">
                                <div class="card h-100 border-0 shadow-sm hover-card <?= (isset($_GET['type']) && $_GET['type'] === 'patients') ? 'border-success border-2' : '' ?>" 
                                     style="transition: all 0.3s ease; cursor: pointer;">
                                    <div class="card-body text-center p-4">
                                        <div class="mb-3">
                                            <div class="icon-container bg-secondary rounded-circle d-flex align-items-center justify-content-center mx-auto" 
                                                 style="width: 60px; height: 60px;">
                                                <i class="fas fa-user-injured text-white fs-3"></i>
                                            </div>
                                        </div>
                                        <h5 class="card-title fw-bold text-dark mb-2">Patients</h5>
                                        <p class="text-muted small mb-3">Patients avec compte utilisateur</p>
                                        <div class="badge bg-secondary px-3 py-2">
                                            <i class="fas fa-users me-1"></i>
                                            <?= $this->getUserCountByType('patients') ?> utilisateurs
                                        </div>
                                    </div>
                                </div>
                            </a>
                        </div>
                    </div>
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

    <!-- Formulaire de filtrage et recherche (visible seulement si un type est sélectionné) -->
    <?php if (isset($_GET['type'])): ?>
    <div class="row mb-3">
        <div class="col-12">
            <div class="card dashboard-card-modern">
                <div class="card-header bg-light">
                    <h6 class="mb-0 text-success">
                        <i class="fas fa-search me-2"></i>Filtres supplémentaires
                        <?php 
                        $typeLabels = [
                            'admin' => 'Administration',
                            'personnel' => 'Personnel',
                            'patients' => 'Patients'
                        ];
                        $currentType = $_GET['type'] ?? '';
                        if (isset($typeLabels[$currentType])) {
                            echo ' - ' . $typeLabels[$currentType];
                        }
                        ?>
                    </h6>
                </div>
                <div class="card-body">
                    <form method="GET" action="" class="row g-3 align-items-end">
                        <input type="hidden" name="type" value="<?= htmlspecialchars($_GET['type']) ?>">
                        
                        <?php if ($_GET['type'] === 'personnel'): ?>
                        <div class="col-md-3 col-6">
                            <label for="role" class="form-label mb-1">Fonction</label>
                            <select name="role" id="role" class="form-select">
                                <option value="">Toutes les fonctions</option>
                                <option value="Medecin" <?= isset($_GET['role']) && $_GET['role'] === 'Medecin' ? 'selected' : '' ?>>Médecin</option>
                                <option value="Infirmier" <?= isset($_GET['role']) && $_GET['role'] === 'Infirmier' ? 'selected' : '' ?>>Infirmier</option>
                                <option value="Secretaire" <?= isset($_GET['role']) && $_GET['role'] === 'Secretaire' ? 'selected' : '' ?>>Secrétaire</option>
                            </select>
                        </div>
                        <?php endif; ?>
                        
                        <div class="col-md-3 col-6">
                            <label for="statut" class="form-label mb-1">Statut</label>
                            <select name="statut" id="statut" class="form-select">
                                <option value="">Tous les statuts</option>
                                <option value="Actif" <?= isset($_GET['statut']) && $_GET['statut'] === 'Actif' ? 'selected' : '' ?>>Actif</option>
                                <option value="Suspendu" <?= isset($_GET['statut']) && $_GET['statut'] === 'Suspendu' ? 'selected' : '' ?>>Suspendu</option>
                            </select>
                        </div>
                        
                        <div class="col-md-4 col-6">
                            <label for="search" class="form-label mb-1">Rechercher</label>
                            <input type="text" name="search" id="search" class="form-control" placeholder="Nom, email ou identifiant..." value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
                        </div>
                        
                        <div class="col-md-2 col-6">
                            <label class="form-label mb-1 d-none d-md-block">&nbsp;</label>
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-success"><i class="fas fa-filter me-1"></i>Filtrer</button>
                                <a href="<?= htmlspecialchars(($basePath ?? '/') . '/users?type=' . $_GET['type']) ?>" class="btn btn-outline-secondary btn-sm">
                                    <i class="fas fa-times me-1"></i>Réinitialiser
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Tableau des utilisateurs (visible seulement si un type est sélectionné) -->
    <?php if (isset($_GET['type'])): ?>
    <div class="row">
        <div class="col-12">
            <div class="card dashboard-card-modern">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-users me-2"></i>
                        <?php 
                        $typeTitles = [
                            'admin' => 'Administrateurs',
                            'personnel' => 'Personnel médical',
                            'patients' => 'Patients avec compte'
                        ];
                        echo $typeTitles[$_GET['type']] ?? 'Utilisateurs';
                        ?>
                        <?php if (!empty($users)): ?>
                        <span class="badge bg-success ms-2"><?= count($users) ?> utilisateur(s)</span>
                        <?php endif; ?>
                    </h5>
                    <a href="<?= htmlspecialchars(($basePath ?? '/') . '/users/create') ?>" class="btn btn-success btn-sm btn-action">
                        <i class="fas fa-user-plus me-1"></i> Nouvel utilisateur
                    </a>
                </div>
                <div class="card-body">
                    <?php if (empty($users)): ?>
                        <div class="text-center py-5">
                            <i class="fas fa-users fa-3x text-muted mb-3"></i>
                            <p class="text-muted">Aucun utilisateur trouvé pour cette catégorie.</p>
                            <a href="<?= htmlspecialchars(($basePath ?? '/') . '/users') ?>" class="btn btn-outline-success">
                                <i class="fas fa-arrow-left me-2"></i>Retour aux catégories
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead>
                                    <tr>
                                        <th>Nom</th>
                                        <th class="d-none d-md-table-cell">Email</th>
                                        <th class="d-none d-md-table-cell">Téléphone</th>
                                        <th>Compte</th>
                                        <th>Rôle</th>
                                        <th>Statut</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($users as $user): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="avatar me-2 bg-white border border-success rounded-circle d-flex align-items-center justify-content-center" style="width: 32px; height: 32px;">
                                                    <i class="fas fa-user text-success"></i>
                                                </div>
                                                <div>
                                                    <div class="fw-bold text-success"><?= htmlspecialchars($user['prenom'] . ' ' . $user['nom']) ?></div>
                                                    <small class="text-muted">@<?= htmlspecialchars($user['username'] ?? 'Aucun compte') ?></small>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="d-none d-md-table-cell"><?= htmlspecialchars($user['email'] ?? 'Non spécifié') ?></td>
                                        <td class="d-none d-md-table-cell"><?= htmlspecialchars($user['telephone'] ?? 'Non spécifié') ?></td>
                                        <td>
                                            <?php if (!empty($user['id_login'])): ?>
                                                <span class="badge bg-success"><i class="fas fa-check-circle me-1"></i>Créé</span>
                                            <?php else: ?>
                                                <span class="badge bg-warning"><i class="fas fa-exclamation-circle me-1"></i>À créer</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if (!empty($user['role'])): ?>
                                                <?php 
                                                $roleColors = [
                                                    'Admin' => '#DC3545',
                                                    'Medecin' => '#007BFF',
                                                    'Infirmier' => '#28A745',
                                                    'Secretaire' => '#FFC107',
                                                    'Patient' => '#6C757D'
                                                ];
                                                ?>
                                                <span class="badge badge-role" style="background-color: <?= $roleColors[$user['role']] ?? '#6C757D' ?>; color: #fff;">
                                                    <i class="fas fa-user-tag me-1"></i><?= htmlspecialchars($user['role']) ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if (!empty($user['statut'])): ?>
                                                <span class="badge <?= $user['statut'] === 'Actif' ? 'bg-success' : ($user['statut'] === 'Suspendu' ? 'bg-warning' : 'bg-danger') ?>">
                                                    <i class="fas fa-circle me-1"></i><?= htmlspecialchars($user['statut']) ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="dropdown">
                                                <button class="btn btn-sm btn-outline-success dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                                    <i class="fas fa-ellipsis-h"></i>
                                                </button>
                                                <ul class="dropdown-menu">
                                                    <?php if (empty($user['id_login'])): ?>
                                                        <li><a class="dropdown-item" href="<?= htmlspecialchars(($basePath ?? '/') . '/users/' . $user['id_utilisateur'] . '/create-login') ?>"><i class="fas fa-plus-circle me-2 text-success"></i>Créer un compte</a></li>
                                                    <?php else: ?>
                                                        <?php if (isset($_SESSION['user']) && $userRole === 'Admin'): ?>
                                                            <?php if ($user['role'] !== 'Patient'): ?>
                                                                <li><a class="dropdown-item" href="<?= htmlspecialchars(($basePath ?? '/') . '/users/login/' . $user['id_login'] . '/edit') ?>"><i class="fas fa-edit me-2 text-primary"></i>Modifier le compte</a></li>
                                                            <?php endif; ?>
                                                            <li><a class="dropdown-item" href="<?= htmlspecialchars(($basePath ?? '/') . '/users/login/' . $user['id_login'] . '/reset-password') ?>"><i class="fas fa-key me-2 text-warning"></i>Réinitialiser le mot de passe</a></li>
                                                            <?php if ($user['role'] !== 'Patient'): ?>
                                                                <?php 
                                                                // Vérifier si c'est le propre compte de l'utilisateur connecté
                                                                $isOwnAccount = ($user['id_login'] == ($_SESSION['user']['id'] ?? null));
                                                                ?>
                                                                <?php if (!$isOwnAccount): ?>
                                                                <li>
                                                                    <form method="POST" action="<?= htmlspecialchars(($basePath ?? '/') . '/users/login/' . $user['id_login'] . '/status') ?>" class="d-inline">
                                                                        <input type="hidden" name="csrf_token" value="<?= \App\Core\Security::generateCsrfToken() ?>">
                                                                        <button type="submit" class="dropdown-item text-<?= $user['statut'] === 'Actif' ? 'warning' : 'success' ?>">
                                                                            <i class="fas fa-<?= $user['statut'] === 'Actif' ? 'pause' : 'play' ?> me-2"></i>
                                                                            <?= $user['statut'] === 'Actif' ? 'Suspendre le compte' : 'Activer le compte' ?>
                                                                        </button>
                                                                    </form>
                                                                </li>
                                                                <li><hr class="dropdown-divider"></li>
                                                                <li>
                                                                    <form method="POST" action="<?= htmlspecialchars(($basePath ?? '/') . '/users/login/' . $user['id_login'] . '/delete') ?>" class="d-inline">
                                                                        <input type="hidden" name="csrf_token" value="<?= \App\Core\Security::generateCsrfToken() ?>">
                                                                        <button type="submit" class="dropdown-item text-danger" onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce compte de connexion ?')">
                                                                            <i class="fas fa-trash me-2"></i>Supprimer le compte
                                                                        </button>
                                                                    </form>
                                                                </li>
                                                                <?php else: ?>
                                                                <li><hr class="dropdown-divider"></li>
                                                                <li><span class="dropdown-item-text text-muted"><i class="fas fa-shield-alt me-2"></i>Votre compte (protection activée)</span></li>
                                                                <?php endif; ?>
                                                            <?php else: ?>
                                                                <li><span class="dropdown-item-text text-muted"><i class="fas fa-user me-2"></i>Compte patient</span></li>
                                                            <?php endif; ?>
                                                        <?php else: ?>
                                                            <li><span class="dropdown-item-text text-muted"><i class="fas fa-user me-2"></i>Accès limité</span></li>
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
<?php endif; ?>
</div>