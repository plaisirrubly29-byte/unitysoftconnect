<?php
$page_title = "TransInter - UnitySoftConnect";
$path_prefix = "../";
include '../includes/header.php';
?>

<div class="project-header py-5 bg-light">
    <div class="container mt-5">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="../index.php">Accueil</a></li>
                <li class="breadcrumb-item"><a href="../index.php#portfolio">Portfolio</a></li>
                <li class="breadcrumb-item active" aria-current="page">TransInter</li>
            </ol>
        </nav>
        <h1 class="display-4 fw-bold">TransInter</h1>
        <p class="lead text-muted">Plateforme de Gestion des Compagnies de transport autobus Interurbain Haïtien</p>
    </div>
</div>

<div class="container py-5">
    <div class="row">
        <div class="col-lg-8">
            <img src="https://images.unsplash.com/photo-1544620347-c4fd4a3d5957?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80" class="img-fluid rounded shadow-lg mb-4 w-100" alt="TransInter App">
            
            <h3 class="mb-3">À propos du projet</h3>
            <p class="lead">TransInter révolutionne le transport interurbain en Haïti en offrant une solution complète de gestion pour les compagnies d'autobus.</p>
            <p>La plateforme permet la gestion des flottes, la réservation de billets en ligne, le suivi des trajets et la gestion financière des compagnies. Elle vise à améliorer l'expérience des voyageurs tout en optimisant les opérations des transporteurs.</p>
            
            <h4 class="mt-4 mb-3">Fonctionnalités clés</h4>
            <ul class="list-group list-group-flush mb-4">
                <li class="list-group-item"><i class="fas fa-check text-primary me-2"></i> Réservation et billetterie en ligne</li>
                <li class="list-group-item"><i class="fas fa-check text-primary me-2"></i> Gestion de flotte et maintenance</li>
                <li class="list-group-item"><i class="fas fa-check text-primary me-2"></i> Suivi des trajets en temps réel (GPS)</li>
                <li class="list-group-item"><i class="fas fa-check text-primary me-2"></i> Gestion comptable et RH</li>
            </ul>
            
            <h4 class="mt-4">Technologies utilisées</h4>
            <div class="d-flex gap-2 flex-wrap mb-4">
                <span class="badge bg-primary px-3 py-2">React.js</span>
                <span class="badge bg-secondary px-3 py-2">Node.js</span>
                <span class="badge bg-info px-3 py-2">MongoDB</span>
                <span class="badge bg-warning text-dark px-3 py-2">Google Maps API</span>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card shadow-sm border-0 sticky-top" style="top: 100px;">
                <div class="card-body">
                    <h5 class="card-title mb-3">Détails du projet</h5>
                    <ul class="list-unstyled">
                        <li class="mb-3 border-bottom pb-2">
                            <strong>Client:</strong><br>
                            <span class="text-muted">Compagnies de Transport</span>
                        </li>
                        <li class="mb-3 border-bottom pb-2">
                            <strong>Catégorie:</strong><br>
                            <span class="text-muted">Plateforme Web / Transport</span>
                        </li>
                        <li class="mb-3 border-bottom pb-2">
                            <strong>Date:</strong><br>
                            <span class="text-muted">2024</span>
                        </li>
                        <li class="mb-3">
                            <strong>Statut:</strong><br>
                            <span class="badge bg-success">En développement</span>
                        </li>
                    </ul>
                    <a href="../Projet_Transport_interrubain/index.php" class="btn btn-primary w-100 rounded-pill py-2">
                        <i class="fas fa-external-link-alt me-2"></i> Voir la démo
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
