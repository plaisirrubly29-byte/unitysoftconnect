<?php
$pageTitle = 'Sélection Établissement - Gestion du Personnel';
?>
<div class="container-fluid py-4">
    <style>
        @media (max-width: 768px) {
            .card-header .h3, .card-title { font-size: 1.2rem; }
            .card-body { padding: 1rem; }
        }
        .dashboard-card-modern { border-radius: 1rem; border: none; box-shadow: 0 2px 8px rgba(40,167,69,0.08); }
        .dashboard-card-modern .card-header { background: #f8f9fa; border-bottom: 1px solid #e9ecef; }
        .dashboard-card-modern .card-title { color: #28A745; font-weight: 600; }
        
        /* Styles pour les cartes de sélection */
        .selection-card {
            transition: all 0.3s ease;
            cursor: pointer;
            border: 2px solid transparent;
        }
        .selection-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15) !important;
            border-color: #28A745;
        }
        .icon-container {
            transition: all 0.3s ease;
        }
        .selection-card:hover .icon-container {
            transform: scale(1.1);
        }
    </style>
    
    <!-- En-tête -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0">Gestion du Personnel</h1>
                    <p class="text-muted">Sélectionnez l'établissement pour gérer ses effectifs</p>
                </div>
                <a href="<?= htmlspecialchars(($basePath ?? '/') . '/dashboard') ?>" class="btn btn-outline-success">
                    <i class="fas fa-arrow-left me-2"></i>Retour au tableau de bord
                </a>
            </div>
        </div>
    </div>

    <!-- Interface de sélection -->
    <div class="row">
        <div class="col-12">
            <div class="card dashboard-card-modern">
                <div class="card-header bg-white">
                    <h5 class="card-title mb-0 text-success">
                        <i class="fas fa-sitemap me-2"></i>Choisissez le niveau de gestion
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row g-4">
                        <!-- Personnel Central -->
                        <div class="col-lg-6">
                            <div class="card h-100 selection-card border-0 shadow-sm" 
                                 onclick="selectCentralPersonnel()"
                                 id="central-personnel-card">
                                <div class="card-body text-center p-4">
                                    <div class="mb-3">
                                        <div class="icon-container bg-danger rounded-circle d-flex align-items-center justify-content-center mx-auto" 
                                             style="width: 70px; height: 70px;">
                                            <i class="fas fa-user-tie text-white fs-2"></i>
                                        </div>
                                    </div>
                                    <h4 class="card-title fw-bold text-dark mb-3">Personnel Central</h4>
                                    <p class="text-muted mb-4">
                                        Gérez les employés du centre de coordination<br>
                                        <small>Utilisateurs du logiciel de gestion globale</small>
                                    </p>
                                    <ul class="text-start text-muted small mb-4" style="list-style-type: none; padding-left: 0;">
                                        <li><i class="fas fa-check-circle text-success me-2"></i>Administration globale</li>
                                        <li><i class="fas fa-check-circle text-success me-2"></i>Supervision du réseau</li>
                                        <li><i class="fas fa-check-circle text-success me-2"></i>Gestion des utilisateurs</li>
                                        <li><i class="fas fa-check-circle text-success me-2"></i>Support technique</li>
                                    </ul>
                                    <div class="badge bg-danger px-3 py-2 mb-3">
                                        <i class="fas fa-users me-1"></i>
                                        <?= $centralPersonnelCount ?> employés
                                    </div>
                                    <div class="mt-3">
                                        <button class="btn btn-danger btn-lg w-100" onclick="selectCentralPersonnel()">
                                            <i class="fas fa-arrow-right me-2"></i>Gérer le personnel central
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Personnel Hospitalier -->
                        <div class="col-lg-6">
                            <div class="card h-100 selection-card border-0 shadow-sm" 
                                 onclick="selectHospitalPersonnel()"
                                 id="hospital-personnel-card">
                                <div class="card-body text-center p-4">
                                    <div class="mb-3">
                                        <div class="icon-container bg-primary rounded-circle d-flex align-items-center justify-content-center mx-auto" 
                                             style="width: 70px; height: 70px;">
                                            <i class="fas fa-user-md text-white fs-2"></i>
                                        </div>
                                    </div>
                                    <h4 class="card-title fw-bold text-dark mb-3">Personnel Hospitalier</h4>
                                    <p class="text-muted mb-4">
                                        Gérez les employés affectés aux hôpitaux<br>
                                        <small>Accès limité à leur établissement respectif</small>
                                    </p>
                                    <ul class="text-start text-muted small mb-4" style="list-style-type: none; padding-left: 0;">
                                        <li><i class="fas fa-check-circle text-success me-2"></i>Médecins et Infirmiers</li>
                                        <li><i class="fas fa-check-circle text-success me-2"></i>Personnel administratif local</li>
                                        <li><i class="fas fa-check-circle text-success me-2"></i>Services médicaux</li>
                                        <li><i class="fas fa-check-circle text-success me-2"></i>Gestion opérationnelle</li>
                                    </ul>
                                    <div class="badge bg-primary px-3 py-2 mb-3">
                                        <i class="fas fa-hospital me-1"></i>
                                        <?= count($etablissements) ?> hôpitaux disponibles
                                    </div>
                                    <div class="mt-3">
                                        <button class="btn btn-primary btn-lg w-100" onclick="selectHospitalPersonnel()">
                                            <i class="fas fa-arrow-right me-2"></i>Sélectionner un hôpital
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal pour sélectionner l'hôpital -->
    <div class="modal fade" id="hospitalSelectionModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">
                        <i class="fas fa-hospital me-2"></i>Sélectionnez un hôpital
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <p class="text-muted">Choisissez l'hôpital dont vous souhaitez gérer le personnel :</p>
                    </div>
                    
                    <div class="row g-3">
                        <?php foreach ($etablissements as $etablissement): ?>
                        <div class="col-md-6">
                            <div class="card border-0 shadow-sm h-100 selection-card" 
                                 style="cursor: pointer;"
                                 onclick="selectHospital(<?= $etablissement['id_etablissement'] ?>)">
                                <div class="card-body p-3">
                                    <div class="d-flex align-items-center">
                                        <div class="icon-container bg-primary rounded-circle d-flex align-items-center justify-content-center me-3" 
                                             style="width: 40px; height: 40px; min-width: 40px;">
                                            <i class="fas fa-hospital text-white"></i>
                                        </div>
                                        <div class="flex-grow-1">
                                            <h6 class="mb-1 fw-bold"><?= htmlspecialchars($etablissement['nom']) ?></h6>
                                            <small class="text-muted">
                                                <i class="fas fa-map-marker-alt me-1"></i>
                                                <?= htmlspecialchars($etablissement['ville'] ?? 'Ville non spécifiée') ?>
                                            </small>
                                        </div>
                                        <div class="text-end">
                                            <span class="badge bg-primary">
                                                <?= $etablissement['personnel_count'] ?> employés
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times me-2"></i>Fermer
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function selectCentralPersonnel() {
        window.location.href = '<?= htmlspecialchars(($basePath ?? '/') . '/personnel?etablissement=central') ?>';
    }

    function selectHospitalPersonnel() {
        var hospitalModal = new bootstrap.Modal(document.getElementById('hospitalSelectionModal'));
        hospitalModal.show();
    }

    function selectHospital(id) {
        window.location.href = '<?= htmlspecialchars(($basePath ?? '/') . '/personnel?etablissement=') ?>' + id;
    }
</script>
