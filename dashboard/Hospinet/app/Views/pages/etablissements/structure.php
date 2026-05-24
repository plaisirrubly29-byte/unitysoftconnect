<?php $this->layout('layouts/header', ['title' => 'Structure de l\'établissement']) ?>

<div class="container-fluid py-4">
    <div class="row">
        <?php $this->insert('layouts/sidebar') ?>
        
        <div class="col-md-10">
            <!-- En-tête -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h1 class="h3 mb-0">Structure de l'établissement</h1>
                            <p class="text-muted mb-0"><?= htmlspecialchars($etablissement['nom'] ?? '') ?></p>
                        </div>
                        <a href="<?= $basePath ?>/etablissements" class="btn btn-outline-secondary">
                            <i class="fas fa-arrow-left me-2"></i>Retour à la liste
                        </a>
                    </div>
                </div>
            </div>

            <?php if (isset($_SESSION['success_message'])): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <?= htmlspecialchars($_SESSION['success_message']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                <?php unset($_SESSION['success_message']); ?>
            <?php endif; ?>

            <?php if (isset($_SESSION['error_message'])): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?= htmlspecialchars($_SESSION['error_message']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                <?php unset($_SESSION['error_message']); ?>
            <?php endif; ?>

            <!-- Carte Bâtiments -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card shadow-sm border-0">
                        <div class="card-header bg-primary text-white">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-building me-2"></i>Bâtiments
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-8">
                                    <p class="mb-3">Gérez les bâtiments de votre établissement. Créez, modifiez ou consultez les bâtiments existants.</p>
                                    <div class="d-flex align-items-center mb-3">
                                        <span class="badge bg-light text-dark me-3">
                                            <i class="fas fa-building me-1"></i><?= count($infrastructures ?? []) ?> bâtiment(s)
                                        </span>
                                        <span class="badge bg-light text-dark">
                                            <i class="fas fa-users me-1"></i><?= $userCounts['total_users'] ?? 0 ?> utilisateur(s) total
                                        </span>
                                    </div>
                                </div>
                                <div class="col-md-4 text-md-end">
                                    <a href="<?= $basePath ?>/hopital/<?= $etablissement['id_etablissement'] ?>/batiments" class="btn btn-primary btn-lg w-100 mb-2">
                                        <i class="fas fa-eye me-2"></i>Voir les bâtiments
                                    </a>
                                    <a href="<?= $basePath ?>/hopital/<?= $etablissement['id_etablissement'] ?>/create-infrastructure" class="btn btn-outline-primary w-100">
                                        <i class="fas fa-plus me-2"></i>Ajouter un bâtiment
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Carte Services Médicaux -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card shadow-sm border-0">
                        <div class="card-header bg-success text-white">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-heartbeat me-2"></i>Services Médicaux
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-8">
                                    <p class="mb-3">Gérez les services médicaux de vos bâtiments. Organisez les départements et spécialités médicales.</p>
                                    <div class="d-flex align-items-center mb-3">
                                        <span class="badge bg-light text-dark me-3">
                                            <i class="fas fa-clinic-medical me-1"></i><?= count($servicesMedicaux ?? []) ?> service(s)
                                        </span>
                                        <?php 
                                        $totalLits = array_sum(array_column($servicesMedicaux ?? [], 'capacite_lits')); 
                                        $totalPers = array_sum(array_column($servicesMedicaux ?? [], 'nombre_personnel')); 
                                        ?>
                                        <span class="badge bg-light text-dark me-3">
                                            <i class="fas fa-bed me-1"></i><?= $totalLits ?> lit(s)
                                        </span>
                                        <span class="badge bg-light text-dark">
                                            <i class="fas fa-user-injured me-1"></i><?= $userCounts['patients_total'] ?? 0 ?> patient(s)
                                        </span>
                                    </div>
                                </div>
                                <div class="col-md-4 text-md-end">
                                    <a href="<?= $basePath ?>/hopital/<?= $etablissement['id_etablissement'] ?>/services-medicaux" class="btn btn-success btn-lg w-100 mb-2">
                                        <i class="fas fa-eye me-2"></i>Voir les services
                                    </a>
                                    <a href="<?= $basePath ?>/hopital/<?= $etablissement['id_etablissement'] ?>/create-service-medical" class="btn btn-outline-success w-100">
                                        <i class="fas fa-plus me-2"></i>Ajouter un service
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Carte Personnel -->
            <div class="row">
                <div class="col-12">
                    <div class="card shadow-sm border-0 mb-4">
                        <div class="card-header bg-info text-white">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-users me-2"></i>Personnel
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-8">
                                    <p class="mb-3">Gérez l'ensemble du personnel de votre établissement. Répartissez les équipes et suivez les affectations.</p>
                                    <div class="d-flex flex-wrap gap-2">
                                        <span class="badge bg-light text-dark">
                                            <i class="fas fa-user-md me-1"></i><?= $userCounts['medecins'] ?? 0 ?> médecin(s)
                                        </span>
                                        <span class="badge bg-light text-dark">
                                            <i class="fas fa-user-nurse me-1"></i><?= $userCounts['infirmiers'] ?? 0 ?> infirmier(s)
                                        </span>
                                        <span class="badge bg-light text-dark">
                                            <i class="fas fa-user me-1"></i><?= $userCounts['soignants_autres'] ?? 0 ?> autre(s) soignant(s)
                                        </span>
                                        <span class="badge bg-light text-dark">
                                            <i class="fas fa-briefcase me-1"></i><?= $userCounts['administratifs'] ?? 0 ?> administratif(s)
                                        </span>
                                        <span class="badge bg-light text-dark">
                                            <i class="fas fa-tools me-1"></i><?= $userCounts['techniques'] ?? 0 ?> technique(s)
                                        </span>
                                        <span class="badge bg-light text-dark">
                                            <i class="fas fa-users me-1"></i>Total: <?= $userCounts['personnel_total'] ?? 0 ?>
                                        </span>
                                    </div>
                                </div>
                                <div class="col-md-4 text-md-end">
                                    <a href="<?= $basePath ?>/hopital/<?= $etablissement['id_etablissement'] ?>/personnel" class="btn btn-info btn-lg w-100 mb-2">
                                        <i class="fas fa-eye me-2"></i>Voir le personnel
                                    </a>
                                    <a href="<?= $basePath ?>/hopital/<?= $etablissement['id_etablissement'] ?>/create-personnel" class="btn btn-outline-info w-100">
                                        <i class="fas fa-plus me-2"></i>Ajouter du personnel
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php $this->layout('layouts/footer') ?>