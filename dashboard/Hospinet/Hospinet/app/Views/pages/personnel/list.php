<?php
$pageTitle = 'Gestion du Personnel - HospiNet';
?>

<div class="container-fluid py-4">
    <!-- En-tête -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0">Gestion du Personnel</h1>
                    <p class="text-muted">Gérez les membres de votre équipe</p>
                </div>
                <?php if ($userRole === 'Admin'): ?>
                <a href="/personnel/create" class="btn btn-primary">
                    <i class="fas fa-plus me-2"></i>Ajouter un membre
                </a>
                <?php endif; ?>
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

    <!-- Statistiques -->
    <div class="row mb-4 g-3">
        <?php foreach ($stats as $stat): ?>
        <div class="col-md-6 col-lg-3">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted small mb-1">
                                <?php 
                                $roleLabels = [
                                    'Admin' => 'Administrateurs',
                                    'Medecin' => 'Médecins',
                                    'Infirmier' => 'Infirmiers',
                                    'Secretaire' => 'Secrétaires'
                                ];
                                echo $roleLabels[$stat['role']] ?? $stat['role'];
                                ?>
                            </p>
                            <h3 class="mb-0"><?= intval($stat['count']) ?></h3>
                        </div>
                        <div style="font-size: 2.5rem; color: #007BFF; opacity: 0.1;">
                            <i class="fas fa-users"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Tableau du personnel -->
    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-light border-bottom">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-list me-2"></i>Liste du Personnel
                    </h5>
                </div>
                <div class="card-body">
                    <?php if (empty($personnel)): ?>
                        <div class="text-center py-5">
                            <i class="fas fa-users fa-3x text-muted mb-3"></i>
                            <p class="text-muted">Aucun membre du personnel trouvé.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Nom</th>
                                        <th>Rôle</th>
                                        <th>Département</th>
                                        <th>Email</th>
                                        <th>Téléphone</th>
                                        <th>Établissement</th>
                                        <th>Statut</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($personnel as $person): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="avatar me-2 bg-light rounded-circle d-flex align-items-center justify-content-center" style="width: 32px; height: 32px;">
                                                    <i class="fas fa-user text-muted"></i>
                                                </div>
                                                <div>
                                                    <div class="fw-bold"><?= htmlspecialchars($person['prenom'] . ' ' . $person['nom']) ?></div>
                                                    <small class="text-muted"><?= htmlspecialchars($person['username']) ?></small>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge" style="background-color: 
                                                <?php 
                                                $roleColors = [
                                                    'Admin' => '#DC3545',
                                                    'Medecin' => '#007BFF',
                                                    'Infirmier' => '#28A745',
                                                    'Secretaire' => '#FFC107'
                                                ];
                                                echo $roleColors[$person['role']] ?? '#6C757D';
                                                ?>;">
                                                <?= htmlspecialchars($person['role']) ?>
                                            </span>
                                        </td>
                                        <td><?= htmlspecialchars($person['departement'] ?? 'Non spécifié') ?></td>
                                        <td><?= htmlspecialchars($person['email'] ?? 'Non spécifié') ?></td>
                                        <td><?= htmlspecialchars($person['telephone'] ?? 'Non spécifié') ?></td>
                                        <td><?= htmlspecialchars($person['etablissement_nom'] ?? 'Non spécifié') ?></td>
                                        <td>
                                            <span class="badge <?= $person['statut'] === 'Actif' ? 'bg-success' : ($person['statut'] === 'Suspendu' ? 'bg-warning' : 'bg-danger') ?>">
                                                <?= htmlspecialchars($person['statut']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="dropdown">
                                                <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                                    <i class="fas fa-ellipsis-h"></i>
                                                </button>
                                                <ul class="dropdown-menu">
                                                    <li><a class="dropdown-item" href="/personnel/<?= $person['id_personnel'] ?>"><i class="fas fa-eye me-2"></i>Voir</a></li>
                                                    <?php if ($userRole === 'Admin'): ?>
                                                    <li><a class="dropdown-item" href="/personnel/<?= $person['id_personnel'] ?>/edit"><i class="fas fa-edit me-2"></i>Modifier</a></li>
                                                    <li><hr class="dropdown-divider"></li>
                                                    <li>
                                                        <form method="POST" action="/personnel/<?= $person['id_personnel'] ?>/status" class="d-inline">
                                                            <input type="hidden" name="csrf_token" value="<?= \App\Core\Security::generateCsrfToken() ?>"
                                                            <input type="hidden" name="statut" value="<?= $person['statut'] === 'Actif' ? 'Suspendu' : 'Actif' ?>">
                                                            <button type="submit" class="dropdown-item">
                                                                <i class="fas <?= $person['statut'] === 'Actif' ? 'fa-pause' : 'fa-play' ?> me-2"></i>
                                                                <?= $person['statut'] === 'Actif' ? 'Suspendre' : 'Activer' ?>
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