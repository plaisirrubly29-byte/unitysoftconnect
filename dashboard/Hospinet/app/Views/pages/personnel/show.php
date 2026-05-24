<?php
$pageTitle = 'Détails du Personnel - HospiNet';
?>

<div class="container-fluid py-4">
    <!-- En-tête -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0">Détails du Personnel</h1>
                    <p class="text-muted">Informations complètes sur <?= htmlspecialchars($person['prenom'] . ' ' . $person['nom']) ?></p>
                </div>
                <div>
                    <a href="<?= htmlspecialchars(($basePath ?? '/') . '/personnel') ?>" class="btn btn-outline-secondary me-2">
                        <i class="fas fa-arrow-left me-2"></i>Retour
                    </a>
                    <?php if ($userRole === 'Admin'): ?>
                    <a href="<?= htmlspecialchars(($basePath ?? '/') . '/personnel/' . $person['id_personnel'] . '/edit') ?>" class="btn btn-primary">
                        <i class="fas fa-edit me-2"></i>Modifier
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Détails du personnel -->
    <div class="row g-4">
        <!-- Informations générales -->
        <div class="col-lg-8">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-light border-bottom">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-user me-2"></i>Informations Générales
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <p><strong>Nom complet:</strong> <?= htmlspecialchars($person['prenom'] . ' ' . $person['nom']) ?></p>
                            <p><strong>Sexe:</strong> <?= htmlspecialchars($person['sexe'] ?? 'Non spécifié') ?></p>
                            <p><strong>Date de naissance:</strong> <?= htmlspecialchars($person['date_naissance'] ?? 'Non spécifiée') ?></p>
                            <p><strong>Adresse:</strong> <?= htmlspecialchars($person['adresse'] ?? 'Non spécifiée') ?></p>
                        </div>
                        <div class="col-md-6">
                            <p><strong>Email:</strong> <?= htmlspecialchars($person['email'] ?? 'Non spécifié') ?></p>
                            <p><strong>Téléphone:</strong> <?= htmlspecialchars($person['telephone'] ?? 'Non spécifié') ?></p>
                            <p><strong>Nom d'utilisateur:</strong> <?= htmlspecialchars($person['username'] ?? 'Non spécifié') ?></p>
                            <p><strong>Statut:</strong> 
                                <span class="badge <?= $person['statut'] === 'Actif' ? 'bg-success' : ($person['statut'] === 'Suspendu' ? 'bg-warning' : 'bg-danger') ?>">
                                    <?= htmlspecialchars($person['statut']) ?>
                                </span>
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Informations professionnelles -->
            <div class="card shadow-sm border-0 mt-4">
                <div class="card-header bg-light border-bottom">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-briefcase me-2"></i>Informations Professionnelles
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <p><strong>Rôle:</strong> 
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
                            </p>
                            <p><strong>Fonction:</strong> <?= htmlspecialchars($person['fonction'] ?? 'Non spécifiée') ?></p>
                        </div>
                        <div class="col-md-6">
                            <p><strong>Département:</strong> <?= htmlspecialchars($person['departement'] ?? 'Non spécifié') ?></p>
                            <p><strong>Établissement:</strong> <?= htmlspecialchars($person['etablissement_nom'] ?? 'Non spécifié') ?></p>
                            <?php if (!empty($person['specialite'])): ?>
                            <p><strong>Spécialité:</strong> <?= htmlspecialchars($person['specialite']) ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Informations complémentaires -->
        <div class="col-lg-4">
            <!-- Photo de profil -->
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-light border-bottom">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-image me-2"></i>Photo de Profil
                    </h5>
                </div>
                <div class="card-body text-center">
                    <div class="avatar mx-auto bg-light rounded-circle d-flex align-items-center justify-content-center" style="width: 120px; height: 120px;">
                        <i class="fas fa-user fa-3x text-muted"></i>
                    </div>
                    <p class="mt-3 mb-0 text-muted">Aucune photo disponible</p>
                </div>
            </div>

            <!-- Actions -->
            <div class="card shadow-sm border-0">
                <div class="card-header bg-light border-bottom">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-cogs me-2"></i>Actions
                    </h5>
                </div>
                <div class="card-body">
                    <?php if ($userRole === 'Admin'): ?>
                    <form method="POST" action="<?= htmlspecialchars(($basePath ?? '/') . '/personnel/' . $person['id_personnel'] . '/status') ?>" class="mb-3">
                        <input type="hidden" name="csrf_token" value="<?= \App\Core\Security::generateCsrfToken() ?>">
                        <input type="hidden" name="statut" value="<?= $person['statut'] === 'Actif' ? 'Suspendu' : 'Actif' ?>">
                        <button type="submit" class="btn w-100 <?= $person['statut'] === 'Actif' ? 'btn-warning' : 'btn-success' ?>">
                            <i class="fas <?= $person['statut'] === 'Actif' ? 'fa-pause' : 'fa-play' ?> me-2"></i>
                            <?= $person['statut'] === 'Actif' ? 'Suspendre' : 'Activer' ?>
                        </button>
                    </form>
                    <?php endif; ?>
                    
                    <a href="<?= htmlspecialchars(($basePath ?? '/') . '/personnel') ?>" class="btn btn-outline-secondary w-100">
                        <i class="fas fa-list me-2"></i>Voir tous
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>