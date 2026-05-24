<?php
$pageTitle = 'Gestion des Établissements - HospiNet';
?>
<div class="container-fluid py-4">
    <style>
        @media (max-width: 768px) {
            .table-responsive { overflow-x: auto; }
            .card-header .h3, .card-title { font-size: 1.2rem; }
            .table th, .table td { font-size: 0.95rem; }
        }
        .dashboard-card-modern { border-radius: 1rem; border: none; box-shadow: 0 2px 8px rgba(40,167,69,0.08); }
        .dashboard-card-modern .card-header { background: #f8f9fa; border-bottom: 1px solid #e9ecef; }
        .dashboard-card-modern .card-title { color: #28A745; font-weight: 600; }
        .badge-status { font-size: 0.95em; padding: 0.5em 0.8em; border-radius: 1em; }
        .btn-action { min-width: 120px; }
    </style>
    
    <!-- En-tête -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0">Gestion des Établissements</h1>
                    <p class="text-muted">Gérez les établissements de santé</p>
                </div>
                <a href="<?= htmlspecialchars(($basePath ?? '/') . '/etablissements/create') ?>" class="btn btn-success">
                    <i class="fas fa-plus me-2"></i>Nouvel Établissement
                </a>
            </div>
        </div>
    </div>

    <!-- Raccourcis rapides -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card shadow-sm border-0">
                <div class="card-body p-3">
                    <div class="d-flex flex-wrap gap-3">
                        <a href="<?= htmlspecialchars(($basePath ?? '/') . '/etablissements/create') ?>" class="btn btn-outline-success flex-fill text-start">
                            <i class="fas fa-plus-circle me-2"></i>
                            <span>Créer un établissement</span>
                        </a>
                        <a href="<?= htmlspecialchars(($basePath ?? '/') . '/etablissements') ?>" class="btn btn-outline-primary flex-fill text-start">
                            <i class="fas fa-list me-2"></i>
                            <span>Liste des établissements</span>
                        </a>
                        <a href="<?= htmlspecialchars(($basePath ?? '/') . '/users') ?>" class="btn btn-outline-info flex-fill text-start">
                            <i class="fas fa-users me-2"></i>
                            <span>Gestion des utilisateurs</span>
                        </a>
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

    <!-- Tableau des établissements -->
    <div class="row">
        <div class="col-12">
            <div class="card dashboard-card-modern">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-hospital me-2"></i>Liste des Établissements
                    </h5>
                </div>
                <div class="card-body">
                    <?php if (empty($etablissements)): ?>
                        <div class="text-center py-5">
                            <i class="fas fa-hospital fa-3x text-muted mb-3"></i>
                            <p class="text-muted">Aucun établissement trouvé.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead>
                                    <tr>
                                        <th>Nom</th>
                                        <th class="d-none d-md-table-cell">Adresse</th>
                                        <th>Ville</th>
                                        <th>Type</th>
                                        <th>Statut</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($etablissements as $etablissement): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-bold"><?= htmlspecialchars($etablissement['nom']) ?></div>
                                        </td>
                                        <td class="d-none d-md-table-cell"><?= htmlspecialchars($etablissement['adresse'] ?? 'Non spécifié') ?></td>
                                        <td><?= htmlspecialchars($etablissement['ville'] ?? 'Non spécifié') ?></td>
                                        <td>
                                            <span class="badge bg-primary"><?= htmlspecialchars($etablissement['type'] ?? 'Non spécifié') ?></span>
                                        </td>
                                        <td>
                                            <?php if (!empty($etablissement['statut'])): ?>
                                                <span class="badge <?= $etablissement['statut'] === 'Actif' ? 'bg-success' : 'bg-danger' ?>">
                                                    <i class="fas fa-circle me-1"></i><?= htmlspecialchars($etablissement['statut']) ?>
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
                                                    <li><a class="dropdown-item" href="<?= htmlspecialchars(($basePath ?? '/') . '/etablissements/' . $etablissement['id_etablissement']) ?>"><i class="fas fa-eye me-2 text-info"></i>Voir détails</a></li>
                                                    <li><a class="dropdown-item" href="<?= htmlspecialchars(($basePath ?? '/') . '/etablissements/' . $etablissement['id_etablissement'] . '/edit') ?>"><i class="fas fa-edit me-2 text-primary"></i>Modifier</a></li>
                                                    <li><a class="dropdown-item" href="<?= htmlspecialchars(($basePath ?? '/') . '/hopital/' . $etablissement['id_etablissement'] . '/structure') ?>"><i class="fas fa-cogs me-2 text-success"></i>Gérer</a></li>
                                                    <li>
                                                        <form method="POST" action="<?= htmlspecialchars(($basePath ?? '/') . '/etablissements/' . $etablissement['id_etablissement'] . '/status') ?>" class="d-inline">
                                                            <input type="hidden" name="csrf_token" value="<?= \App\Core\Security::generateCsrfToken() ?>">
                                                            <button type="submit" class="dropdown-item <?= $etablissement['statut'] === 'Actif' ? 'text-warning' : 'text-success' ?>">
                                                                <i class="fas fa-<?= $etablissement['statut'] === 'Actif' ? 'pause' : 'play' ?> me-2"></i>
                                                                <?= $etablissement['statut'] === 'Actif' ? 'Désactiver' : 'Activer' ?>
                                                            </button>
                                                        </form>
                                                    </li>
                                                    <li><hr class="dropdown-divider"></li>
                                                    <li>
                                                        <form method="POST" action="<?= htmlspecialchars(($basePath ?? '/') . '/etablissements/' . $etablissement['id_etablissement'] . '/delete') ?>" class="d-inline">
                                                            <input type="hidden" name="csrf_token" value="<?= \App\Core\Security::generateCsrfToken() ?>">
                                                            <button type="submit" class="dropdown-item text-danger" onclick="return confirm('Êtes-vous sûr de vouloir supprimer cet établissement ?')">
                                                                <i class="fas fa-trash me-2"></i>Supprimer
                                                            </button>
                                                        </form>
                                                    </li>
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