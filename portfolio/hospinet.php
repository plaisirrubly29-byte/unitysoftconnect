<?php
$page_title = "HospiNet - UnitySoftConnect";
$path_prefix = "../";
include '../includes/header.php';
?>

<div class="project-header py-5 bg-light">
    <div class="container mt-5">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="../index.php">Accueil</a></li>
                <li class="breadcrumb-item"><a href="../index.php#portfolio">Portfolio</a></li>
                <li class="breadcrumb-item active" aria-current="page">HospiNet</li>
            </ol>
        </nav>
        <h1 class="display-4 fw-bold">HospiNet</h1>
        <p class="lead text-muted">Plateforme d'Interconnexion et de gestion des Hôpitaux publics Haïtiens</p>
    </div>
</div>

<div class="container py-5">
    <div class="row">
        <div class="col-lg-8">
            <img src="https://images.unsplash.com/photo-1538108149393-fbbd81895907?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80" class="img-fluid rounded shadow-lg mb-4 w-100" alt="HospiNet Dashboard">
            
            <h3 class="mb-3">À propos du projet</h3>
            <p class="lead">HospiNet est une solution innovante visant à moderniser et centraliser la gestion du système de santé public en Haïti.</p>
            <p>Cette plateforme permet l'interconnexion entre les différents hôpitaux et centres de santé, facilitant ainsi le partage d'informations médicales, la gestion des stocks de médicaments, et le suivi des patients. Elle offre une vue d'ensemble en temps réel pour les administrateurs et améliore considérablement l'efficacité des soins prodigués.</p>
            
            <h4 class="mt-4 mb-3">Fonctionnalités clés</h4>
            <ul class="list-group list-group-flush mb-4">
                <li class="list-group-item"><i class="fas fa-check text-primary me-2"></i> Dossier patient électronique centralisé</li>
                <li class="list-group-item"><i class="fas fa-check text-primary me-2"></i> Gestion des stocks et pharmacie</li>
                <li class="list-group-item"><i class="fas fa-check text-primary me-2"></i> Prise de rendez-vous et gestion des lits</li>
                <li class="list-group-item"><i class="fas fa-check text-primary me-2"></i> Rapports et statistiques décisionnels</li>
            </ul>
            
            <h4 class="mt-4">Technologies utilisées</h4>
            <div class="d-flex gap-2 flex-wrap mb-4">
                <span class="badge bg-primary px-3 py-2">PHP / Laravel</span>
                <span class="badge bg-secondary px-3 py-2">Vue.js</span>
                <span class="badge bg-info px-3 py-2">MySQL</span>
                <span class="badge bg-dark px-3 py-2">API REST</span>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card shadow-sm border-0 sticky-top" style="top: 100px;">
                <div class="card-body">
                    <h5 class="card-title mb-3">Détails du projet</h5>
                    <ul class="list-unstyled">
                        <li class="mb-3 border-bottom pb-2">
                            <strong>Client:</strong><br>
                            <span class="text-muted">Ministère de la Santé Publique</span>
                        </li>
                        <li class="mb-3 border-bottom pb-2">
                            <strong>Catégorie:</strong><br>
                            <span class="text-muted">Plateforme Web / Santé</span>
                        </li>
                        <li class="mb-3 border-bottom pb-2">
                            <strong>Date:</strong><br>
                            <span class="text-muted">2024</span>
                        </li>
                        <li class="mb-3">
                            <strong>Statut:</strong><br>
                            <span class="badge bg-success">En production</span>
                        </li>
                    </ul>
                    <a href="../dashboard/Hospinet/index.php" class="btn btn-primary w-100 rounded-pill py-2">
                        <i class="fas fa-external-link-alt me-2"></i> Visiter la plateforme
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
