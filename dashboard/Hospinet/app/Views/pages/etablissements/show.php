<?php
$pageTitle = 'Détails de l\'Établissement - HospiNet';
?>
<div class="container-fluid py-4">
    <!-- En-tête -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0">Détails de l'Établissement</h1>
                    <p class="text-muted">Informations complètes sur l'établissement</p>
                </div>
                <a href="<?= htmlspecialchars(($basePath ?? '/') . '/etablissements') ?>" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left me-2"></i>Retour à la liste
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

    <!-- Détails de l'établissement -->
    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-light border-bottom d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-hospital me-2"></i><?= htmlspecialchars($etablissement['nom'] ?? 'Établissement') ?>
                    </h5>
                    <div>
                        <?php if (!empty($etablissement['statut'])): ?>
                            <span class="badge <?= $etablissement['statut'] === 'Actif' ? 'bg-success' : 'bg-danger' ?>">
                                <i class="fas fa-circle me-1"></i><?= htmlspecialchars($etablissement['statut']) ?>
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-lg-6">
                            <h6 class="fw-bold mb-3 border-bottom pb-2">Informations Générales</h6>
                            
                            <div class="row mb-3">
                                <div class="col-sm-4">
                                    <label class="form-label fw-bold text-muted">Nom:</label>
                                </div>
                                <div class="col-sm-8">
                                    <p class="form-control-plaintext"><?= htmlspecialchars($etablissement['nom'] ?? 'Non spécifié') ?></p>
                                </div>
                            </div>
                            
                            <div class="row mb-3">
                                <div class="col-sm-4">
                                    <label class="form-label fw-bold text-muted">Type:</label>
                                </div>
                                <div class="col-sm-8">
                                    <p class="form-control-plaintext">
                                        <span class="badge bg-primary"><?= htmlspecialchars($etablissement['type'] ?? 'Non spécifié') ?></span>
                                    </p>
                                </div>
                            </div>
                            
                            <div class="row mb-3">
                                <div class="col-sm-4">
                                    <label class="form-label fw-bold text-muted">Statut:</label>
                                </div>
                                <div class="col-sm-8">
                                    <p class="form-control-plaintext">
                                        <?php if (!empty($etablissement['statut'])): ?>
                                            <span class="badge <?= $etablissement['statut'] === 'Actif' ? 'bg-success' : 'bg-danger' ?>">
                                                <i class="fas fa-circle me-1"></i><?= htmlspecialchars($etablissement['statut']) ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-lg-6">
                            <h6 class="fw-bold mb-3 border-bottom pb-2">Coordonnées</h6>
                            
                            <div class="row mb-3">
                                <div class="col-sm-4">
                                    <label class="form-label fw-bold text-muted">Adresse:</label>
                                </div>
                                <div class="col-sm-8">
                                    <p class="form-control-plaintext"><?= nl2br(htmlspecialchars($etablissement['adresse'] ?? 'Non spécifié')) ?></p>
                                </div>
                            </div>
                            
                            <div class="row mb-3">
                                <div class="col-sm-4">
                                    <label class="form-label fw-bold text-muted">Ville:</label>
                                </div>
                                <div class="col-sm-8">
                                    <p class="form-control-plaintext"><?= htmlspecialchars($etablissement['ville'] ?? 'Non spécifié') ?></p>
                                </div>
                            </div>
                            
                            <div class="row mb-3">
                                <div class="col-sm-4">
                                    <label class="form-label fw-bold text-muted">Code Postal:</label>
                                </div>
                                <div class="col-sm-8">
                                    <p class="form-control-plaintext"><?= htmlspecialchars($etablissement['code_postal'] ?? 'Non spécifié') ?></p>
                                </div>
                            </div>
                            
                            <div class="row mb-3">
                                <div class="col-sm-4">
                                    <label class="form-label fw-bold text-muted">Téléphone:</label>
                                </div>
                                <div class="col-sm-8">
                                    <p class="form-control-plaintext"><?= htmlspecialchars($etablissement['telephone'] ?? 'Non spécifié') ?></p>
                                </div>
                            </div>
                            
                            <div class="row mb-3">
                                <div class="col-sm-4">
                                    <label class="form-label fw-bold text-muted">Email:</label>
                                </div>
                                <div class="col-sm-8">
                                    <p class="form-control-plaintext"><?= htmlspecialchars($etablissement['email'] ?? 'Non spécifié') ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row mt-4 pt-3 border-top">
                        <div class="col-md-6">
                            <div class="row mb-3">
                                <div class="col-sm-4">
                                    <label class="form-label fw-bold text-muted">Date de création:</label>
                                </div>
                                <div class="col-sm-8">
                                    <p class="form-control-plaintext"><?= htmlspecialchars($etablissement['date_creation'] ?? 'Non spécifié') ?></p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="row mb-3">
                                <div class="col-sm-4">
                                    <label class="form-label fw-bold text-muted">Dernière mise à jour:</label>
                                </div>
                                <div class="col-sm-8">
                                    <p class="form-control-plaintext"><?= htmlspecialchars($etablissement['date_modification'] ?? 'Non spécifié') ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row mt-4">
                        <div class="col-12">
                            <a href="<?= htmlspecialchars(($basePath ?? '/') . '/etablissements/' . $etablissement['id_etablissement'] . '/edit') ?>" class="btn btn-primary">
                                <i class="fas fa-edit me-2"></i>Modifier
                            </a>
                            <a href="<?= htmlspecialchars(($basePath ?? '/') . '/etablissements') ?>" class="btn btn-outline-secondary ms-2">
                                <i class="fas fa-list me-2"></i>Liste des établissements
                            </a>
                            
                            <div class="float-end">
                                <form method="POST" action="<?= htmlspecialchars(($basePath ?? '/') . '/etablissements/' . $etablissement['id_etablissement'] . '/status') ?>" class="d-inline">
                                    <input type="hidden" name="csrf_token" value="<?= \App\Core\Security::generateCsrfToken() ?>">
                                    <button type="submit" class="btn <?= $etablissement['statut'] === 'Actif' ? 'btn-warning' : 'btn-success' ?>">
                                        <i class="fas fa-<?= $etablissement['statut'] === 'Actif' ? 'pause' : 'play' ?> me-2"></i>
                                        <?= $etablissement['statut'] === 'Actif' ? 'Désactiver' : 'Activer' ?>
                                    </button>
                                </form>
                                
                                <form method="POST" action="<?= htmlspecialchars(($basePath ?? '/') . '/etablissements/' . $etablissement['id_etablissement'] . '/delete') ?>" class="d-inline ms-2">
                                    <input type="hidden" name="csrf_token" value="<?= \App\Core\Security::generateCsrfToken() ?>">
                                    <button type="submit" class="btn btn-danger" onclick="return confirm('Êtes-vous sûr de vouloir supprimer cet établissement ?')">
                                        <i class="fas fa-trash me-2"></i>Supprimer
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>