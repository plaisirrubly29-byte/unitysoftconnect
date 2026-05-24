<?php $pageTitle = 'Services Médicaux - ' . ($etablissement['nom'] ?? ''); ?>

<div class="container-fluid py-4">
    <!-- En-tête -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0">Services Médicaux</h1>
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
                <div class="card-header bg-success text-white">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-chart-bar me-2"></i>Statistiques des Services
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3">
                            <div class="text-center">
                                <h3 class="text-success"><?= count($servicesMedicaux ?? []) ?></h3>
                                <p class="text-muted mb-0">Services médicaux</p>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="text-center">
                                <?php $totalLits = array_sum(array_column($servicesMedicaux ?? [], 'capacite_lits')); ?>
                                <h3 class="text-primary"><?= $totalLits ?></h3>
                                <p class="text-muted mb-0">Lits disponibles</p>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="text-center">
                                <?php $totalPers = array_sum(array_column($servicesMedicaux ?? [], 'nombre_personnel')); ?>
                                <h3 class="text-info"><?= $totalPers ?></h3>
                                <p class="text-muted mb-0">Personnel affecté</p>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="text-center">
                                <h3 class="text-warning"><?= $userCounts['patients_total'] ?? 0 ?></h3>
                                <p class="text-muted mb-0">Patients</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Liste des services médicaux -->
    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-heartbeat me-2 text-success"></i>Liste des Services Médicaux
                    </h5>
                    <a href="<?= htmlspecialchars(($basePath ?? '/') . '/hopital/' . $etablissement['id_etablissement'] . '/create-service-medical') ?>" class="btn btn-success">
                        <i class="fas fa-plus me-2"></i>Ajouter un service
                    </a>
                </div>
                <div class="card-body">
                    <?php if (!empty($servicesMedicaux)): ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Nom du Service</th>
                                        <th>Type</th>
                                        <th>Capacité Lits</th>
                                        <th>Personnel</th>
                                        <th>Responsable</th>
                                        <th>Statut</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($servicesMedicaux as $service): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-bold"><?= htmlspecialchars($service['nom_service'] ?? '') ?></div>
                                        </td>
                                        <td>
                                            <span class="badge bg-info"><?= htmlspecialchars($service['type_service'] ?? '') ?></span>
                                        </td>
                                        <td><?= (int)($service['capacite_lits'] ?? 0) ?></td>
                                        <td><?= (int)($service['nombre_personnel'] ?? 0) ?></td>
                                        <td><?= htmlspecialchars($service['responsable'] ?? 'Non spécifié') ?></td>
                                        <td>
                                            <?php if (!empty($service['statut'])): ?>
                                                <span class="badge <?= $service['statut'] === 'Actif' ? 'bg-success' : 'bg-danger' ?>">
                                                    <?= htmlspecialchars($service['statut']) ?>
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
                            <i class="fas fa-heartbeat fa-3x text-muted mb-3"></i>
                            <h4 class="text-muted">Aucun service médical</h4>
                            <p class="text-muted">Il n'y a aucun service médical enregistré pour cet établissement.</p>
                            <a href="<?= htmlspecialchars(($basePath ?? '/') . '/hopital/' . $etablissement['id_etablissement'] . '/create-service-medical') ?>" class="btn btn-success">
                                <i class="fas fa-plus me-2"></i>Créer un premier service
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>