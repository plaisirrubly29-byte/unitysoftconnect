<?php
$pageTitle = 'Sélection Administration - HospiNet';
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
        .selection-card.selected {
            border-color: #28A745;
            background-color: rgba(40,167,69,0.05);
        }
        .icon-container {
            transition: all 0.3s ease;
        }
        .selection-card:hover .icon-container {
            transform: scale(1.1);
        }
        .btn-action { min-width: 150px; }
    </style>
    
    <!-- En-tête -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0">Administration</h1>
                    <p class="text-muted">Choisissez le type d'administration à gérer</p>
                </div>
                <a href="<?= htmlspecialchars(($basePath ?? '/') . '/users') ?>" class="btn btn-outline-success">
                    <i class="fas fa-arrow-left me-2"></i>Retour aux catégories
                </a>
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

    <!-- Interface de sélection -->
    <div class="row">
        <div class="col-12">
            <div class="card dashboard-card-modern">
                <div class="card-header bg-white">
                    <h5 class="card-title mb-0 text-success">
                        <i class="fas fa-sitemap me-2"></i>Choisissez le niveau d'administration
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row g-4">
                        <!-- Administration Centrale -->
                        <div class="col-lg-6">
                            <div class="card h-100 selection-card border-0 shadow-sm" 
                                 onclick="selectCentralAdmin()"
                                 id="central-admin-card">
                                <div class="card-body text-center p-4">
                                    <div class="mb-3">
                                        <div class="icon-container bg-danger rounded-circle d-flex align-items-center justify-content-center mx-auto" 
                                             style="width: 70px; height: 70px;">
                                            <i class="fas fa-building text-white fs-2"></i>
                                        </div>
                                    </div>
                                    <h4 class="card-title fw-bold text-dark mb-3">Administration Centrale</h4>
                                    <p class="text-muted mb-4">
                                        Gérez les administrateurs du système central<br>
                                        <small>Responsables de la supervision nationale</small>
                                    </p>
                                    <ul class="text-start text-muted small mb-4" style="list-style-type: none; padding-left: 0;">
                                        <li><i class="fas fa-check-circle text-success me-2"></i>Configuration système</li>
                                        <li><i class="fas fa-check-circle text-success me-2"></i>Gestion des hôpitaux</li>
                                        <li><i class="fas fa-check-circle text-success me-2"></i>Politiques nationales</li>
                                        <li><i class="fas fa-check-circle text-success me-2"></i>Statistiques globales</li>
                                    </ul>
                                    <div class="badge bg-danger px-3 py-2 mb-3">
                                        <i class="fas fa-users me-1"></i>
                                        <?= $centralAdminCount ?> administrateurs
                                    </div>
                                    <div class="mt-3">
                                        <button class="btn btn-danger btn-lg w-100 btn-action" onclick="selectCentralAdmin()">
                                            <i class="fas fa-arrow-right me-2"></i>Gérer l'administration centrale
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Administration Hôpital -->
                        <div class="col-lg-6">
                            <div class="card h-100 selection-card border-0 shadow-sm" 
                                 id="hospital-admin-card">
                                <div class="card-body text-center p-4">
                                    <div class="mb-3">
                                        <div class="icon-container bg-primary rounded-circle d-flex align-items-center justify-content-center mx-auto" 
                                             style="width: 70px; height: 70px;">
                                            <i class="fas fa-hospital text-white fs-2"></i>
                                        </div>
                                    </div>
                                    <h4 class="card-title fw-bold text-dark mb-3">Administration Hôpital</h4>
                                    <p class="text-muted mb-4">
                                        Gérez les administrateurs des hôpitaux<br>
                                        <small>Responsables locaux de chaque établissement</small>
                                    </p>
                                    <ul class="text-start text-muted small mb-4" style="list-style-type: none; padding-left: 0;">
                                        <li><i class="fas fa-check-circle text-success me-2"></i>Gestion du personnel</li>
                                        <li><i class="fas fa-check-circle text-success me-2"></i>Services médicaux</li>
                                        <li><i class="fas fa-check-circle text-success me-2"></i>Ressources locales</li>
                                        <li><i class="fas fa-check-circle text-success me-2"></i>Statistiques locales</li>
                                    </ul>
                                    <div class="badge bg-primary px-3 py-2 mb-3">
                                        <i class="fas fa-hospital me-1"></i>
                                        <?= count($etablissements) ?> hôpitaux disponibles
                                    </div>
                                    <div class="mt-3">
                                        <a href="<?= htmlspecialchars(($basePath ?? '/') . '/users/hospital-selection') ?>" class="btn btn-primary btn-lg w-100 btn-action">
                                            <i class="fas fa-arrow-right me-2"></i>Gérer les hôpitaux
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
</div>

<script>
    function selectCentralAdmin() {
        window.location.href = '<?= htmlspecialchars(($basePath ?? '/') . '/users/admin/central') ?>';
    }

    // Animation au survol
    document.addEventListener('DOMContentLoaded', function() {
        const cards = document.querySelectorAll('.selection-card');
        
        cards.forEach(card => {
            card.addEventListener('mouseenter', function() {
                this.classList.add('selected');
            });
            
            card.addEventListener('mouseleave', function() {
                this.classList.remove('selected');
            });
        });
    });
</script>