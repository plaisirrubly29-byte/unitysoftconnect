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

    <!-- Messages d'alerte -->
    <?php if (isset($_SESSION['success_message'])): ?>
    <div class="row mb-4">
        <div class="col-12">
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?= htmlspecialchars($_SESSION['success_message']) ?>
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

    <!-- Formulaire de filtrage et recherche -->
    <div class="row mb-3">
        <div class="col-12">
            <form method="GET" action="" class="row g-2 align-items-end">
                <div class="col-md-3 col-6">
                    <label for="role" class="form-label mb-1">Rôle</label>
                    <select name="role" id="role" class="form-select">
                        <option value="">Tous</option>
                        <option value="Admin" <?= isset($_GET['role']) && $_GET['role'] === 'Admin' ? 'selected' : '' ?>>Admin</option>
                        <option value="Medecin" <?= isset($_GET['role']) && $_GET['role'] === 'Medecin' ? 'selected' : '' ?>>Médecin</option>
                        <option value="Infirmier" <?= isset($_GET['role']) && $_GET['role'] === 'Infirmier' ? 'selected' : '' ?>>Infirmier</option>
                        <option value="Secretaire" <?= isset($_GET['role']) && $_GET['role'] === 'Secretaire' ? 'selected' : '' ?>>Secrétaire</option>
                        <option value="Patient" <?= isset($_GET['role']) && $_GET['role'] === 'Patient' ? 'selected' : '' ?>>Patient</option>
                    </select>
                </div>
                <div class="col-md-3 col-6">
                    <label for="statut" class="form-label mb-1">Statut</label>
                    <select name="statut" id="statut" class="form-select">
                        <option value="">Tous</option>
                        <option value="Actif" <?= isset($_GET['statut']) && $_GET['statut'] === 'Actif' ? 'selected' : '' ?>>Actif</option>
                        <option value="Suspendu" <?= isset($_GET['statut']) && $_GET['statut'] === 'Suspendu' ? 'selected' : '' ?>>Suspendu</option>
                        <option value="Inactif" <?= isset($_GET['statut']) && $_GET['statut'] === 'Inactif' ? 'selected' : '' ?>>Inactif</option>
                    </select>
                </div>
                <div class="col-md-3 col-6">
                    <label for="search" class="form-label mb-1">Email ou Nom d'utilisateur</label>
                    <input type="text" name="search" id="search" class="form-control" placeholder="Rechercher..." value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
                </div>
                <div class="col-md-3 col-6">
                    <label class="form-label mb-1 d-none d-md-block">&nbsp;</label>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-success flex-fill"><i class="fas fa-search me-1"></i>Filtrer</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Tableau des utilisateurs -->
    <div class="row">
        <div class="col-12">
            <div class="card dashboard-card-modern">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-users me-2"></i>Liste des Utilisateurs
                    </h5>
                    <a href="/users/create-login" class="btn btn-success btn-sm btn-action"><i class="fas fa-user-plus me-1"></i> Nouvel utilisateur</a>
                </div>
                <div class="card-body">
                    <?php if (empty($users)): ?>
                        <div class="text-center py-5">
                            <i class="fas fa-users fa-3x text-muted mb-3"></i>
                            <p class="text-muted">Aucun utilisateur trouvé.</p>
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
                                                        <li><a class="dropdown-item" href="/users/<?= $user['id_utilisateur'] ?>/create-login"><i class="fas fa-plus-circle me-2 text-success"></i>Créer un compte</a></li>
                                                    <?php else: ?>
                                                        <li><a class="dropdown-item" href="/users/login/<?= $user['id_login'] ?>/edit"><i class="fas fa-edit me-2 text-primary"></i>Modifier le compte</a></li>
                                                        <li><a class="dropdown-item" href="/users/login/<?= $user['id_login'] ?>/reset-password"><i class="fas fa-key me-2 text-warning"></i>Réinitialiser le mot de passe</a></li>
                                                        <li>
                                                            <form method="POST" action="/users/login/<?= $user['id_login'] ?>/status" class="d-inline">
                                                                <input type="hidden" name="csrf_token" value="<?= \App\Core\Security::generateCsrfToken() ?>">
                                                                <button type="submit" class="dropdown-item text-<?= $user['statut'] === 'Actif' ? 'warning' : 'success' ?>">
                                                                    <i class="fas fa-<?= $user['statut'] === 'Actif' ? 'pause' : 'play' ?> me-2"></i>
                                                                    <?= $user['statut'] === 'Actif' ? 'Suspendre le compte' : 'Activer le compte' ?>
                                                                </button>
                                                            </form>
                                                        </li>
                                                        <li><hr class="dropdown-divider"></li>
                                                        <li>
                                                            <form method="POST" action="/users/login/<?= $user['id_login'] ?>/delete" class="d-inline">
                                                                <input type="hidden" name="csrf_token" value="<?= \App\Core\Security::generateCsrfToken() ?>">
                                                                <button type="submit" class="dropdown-item text-danger" onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce compte de connexion ?')">
                                                                    <i class="fas fa-trash me-2"></i>Supprimer le compte
                                                                </button>
                                                            </form>
                                                        </li>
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