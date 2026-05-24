<?php $pageTitle = 'Bâtiments - ' . ($etablissement['nom'] ?? ''); ?>

<div class="container-fluid py-4">
    <!-- En-tête -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0">Bâtiments</h1>
                    <p class="text-muted mb-0"><?= htmlspecialchars($etablissement['nom'] ?? '') ?></p>
                </div>
                <a href="<?= htmlspecialchars(($basePath ?? '/') . '/hopital/' . $etablissement['id_etablissement'] . '/structure') ?>" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left me-2"></i>Retour à la structure
                </a>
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
    <div class="row mb-4">
        <div class="col-12">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-primary text-white">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-chart-bar me-2"></i>Statistiques de l'Infrastructure
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3">
                            <div class="text-center">
                                <h3 class="text-primary"><?= count($batiments ?? []) ?></h3>
                                <p class="text-muted mb-0">Bâtiments/Infrastructures</p>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="text-center">
                                <?php $totalCapacite = array_sum(array_column($batiments ?? [], 'capacite')); ?>
                                <h3 class="text-success"><?= $totalCapacite ?></h3>
                                <p class="text-muted mb-0">Capacité totale</p>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="text-center">
                                <h3 class="text-info"><?= $userCounts['personnel_total'] ?? 0 ?></h3>
                                <p class="text-muted mb-0">Personnel total</p>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="text-center">
                                <h3 class="text-warning"><?= $userCounts['total_users'] ?? 0 ?></h3>
                                <p class="text-muted mb-0">Utilisateurs total</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Liste des bâtiments -->
    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-building me-2 text-primary"></i>Liste des Bâtiments
                    </h5>
                    <a href="<?= htmlspecialchars(($basePath ?? '/') . '/hopital/' . $etablissement['id_etablissement'] . '/create-infrastructure') ?>" class="btn btn-primary">
                        <i class="fas fa-plus me-2"></i>Ajouter un bâtiment
                    </a>
                </div>
                <div class="card-body">
                    <?php if (!empty($batiments)): ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Nom du Bâtiment</th>
                                        <th>Type</th>
                                        <th>Capacité</th>
                                        <th>Responsable</th>
                                        <th>Statut</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($batiments as $batiment): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-bold"><?= htmlspecialchars($batiment['nom_infrastructure'] ?? '') ?></div>
                                        </td>
                                        <td>
                                            <span class="badge bg-secondary"><?= htmlspecialchars($batiment['type_infrastructure'] ?? '') ?></span>
                                        </td>
                                        <td><?= (int)($batiment['capacite'] ?? 0) ?></td>
                                        <td><?= htmlspecialchars($batiment['responsable'] ?? 'Non spécifié') ?></td>
                                        <td>
                                            <?php if (!empty($batiment['statut'])): ?>
                                                <span class="badge <?= $batiment['statut'] === 'Actif' ? 'bg-success' : 'bg-danger' ?>">
                                                    <?= htmlspecialchars($batiment['statut']) ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm" role="group">
                                                <a href="#" class="btn btn-outline-primary" title="Voir détails">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <a href="#" class="btn btn-outline-warning" title="Modifier">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <a href="#" class="btn btn-outline-danger" title="Supprimer">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-5">
                            <i class="fas fa-building fa-3x text-muted mb-3"></i>
                            <h4 class="text-muted">Aucun bâtiment</h4>
                            <p class="text-muted">Il n'y a aucun bâtiment enregistré pour cet établissement.</p>
                            <a href="<?= htmlspecialchars(($basePath ?? '/') . '/hopital/' . $etablissement['id_etablissement'] . '/create-infrastructure') ?>" class="btn btn-primary">
                                <i class="fas fa-plus me-2"></i>Créer un premier bâtiment
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
