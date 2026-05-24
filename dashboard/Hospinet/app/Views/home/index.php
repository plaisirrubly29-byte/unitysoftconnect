<?php
// Page d'accueil publique
$pageTitle = 'Accueil - HospiNet | Plateforme de Gestion Hospitalière';
?>

<!-- Section Héro -->
<section id="hero" class="d-flex align-items-center justify-content-center text-center text-light" style="min-height:70vh; background: linear-gradient(135deg, #066a6a 0%, #0ac2a6 100%); position: relative;">
    <div class="container position-relative" style="z-index:2; max-width: 900px;">
        <h1 class="display-4 fw-bold mb-4">
            <i class="fas fa-hospital-user me-3"></i>Bienvenue sur <span style="color: #fff;">Hospi</span><span style="color: #00ffcc;">Net</span>
        </h1>
        <p class="lead mb-4 fs-5">La plateforme complète de gestion hospitalière pour le 21ème siècle</p>
        <p class="mb-5 text-light-emphasis">Sécurisée • Intuitive • Accessible 24/7</p>
        
        <div class="row g-3 justify-content-center mb-5">
            <div class="col-md-auto">
                <a href="<?= htmlspecialchars($basePath . '/login') ?>" class="btn btn-light btn-lg px-5 fw-bold">
                    <i class="fas fa-sign-in-alt me-2"></i>Se Connecter
                </a>
            </div>
            <div class="col-md-auto">
                <a href="<?= htmlspecialchars($basePath . '/register') ?>" class="btn btn-outline-light btn-lg px-5 fw-bold">
                    <i class="fas fa-user-plus me-2"></i>Créer un Compte
                </a>
            </div>
        </div>
        
        <div class="text-light small">
            <i class="fas fa-users me-2"></i><strong><?= htmlspecialchars($countUsers ?? 0) ?></strong> utilisateurs nous font confiance
        </div>
    </div>
</section>

<!-- Section Fonctionnalités Principales -->
<section class="py-5 bg-light">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="display-6 fw-bold mb-2">Nos Fonctionnalités</h2>
            <p class="text-muted fs-5">Tout ce dont vous avez besoin pour une gestion hospitalière efficace</p>
        </div>
        
        <div class="row g-4">
            <!-- Gestion des Patients -->
            <div class="col-lg-4">
                <div class="card h-100 shadow-sm border-0 service-card">
                    <div class="card-body text-center p-4">
                        <div class="mb-3">
                            <i class="fas fa-user-injured fa-3x text-primary"></i>
                        </div>
                        <h5 class="card-title fw-bold">Gestion des Patients</h5>
                        <p class="card-text text-muted">
                            Dossiers médicaux centralisés, historique complet, gestion des rendez-vous et consultations en ligne
                        </p>
                    </div>
                </div>
            </div>
            
            <!-- Suivi Médical -->
            <div class="col-lg-4">
                <div class="card h-100 shadow-sm border-0 service-card">
                    <div class="card-body text-center p-4">
                        <div class="mb-3">
                            <i class="fas fa-heartbeat fa-3x" style="color: #dc3545;"></i>
                        </div>
                        <h5 class="card-title fw-bold">Suivi Médical</h5>
                        <p class="card-text text-muted">
                            Prescriptions numériques, résultats de laboratoire, alertes médicales et communication sécurisée avec les médecins
                        </p>
                    </div>
                </div>
            </div>
            
            <!-- Administration -->
            <div class="col-lg-4">
                <div class="card h-100 shadow-sm border-0 service-card">
                    <div class="card-body text-center p-4">
                        <div class="mb-3">
                            <i class="fas fa-hospital fa-3x text-success"></i>
                        </div>
                        <h5 class="card-title fw-bold">Administration</h5>
                        <p class="card-text text-muted">
                            Gestion du personnel, des ressources, des chambres, des horaires et des rapports détaillés
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Section Avantages -->
<section class="py-5 bg-white">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="display-6 fw-bold mb-2">Pourquoi Choisir HospiNet ?</h2>
        </div>
        
        <div class="row g-4">
            <div class="col-md-6">
                <div class="d-flex mb-4">
                    <div class="flex-shrink-0">
                        <div class="d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; background: #e3f2fd; border-radius: 50%; color: #066a6a;">
                            <i class="fas fa-lock fa-lg"></i>
                        </div>
                    </div>
                    <div class="flex-grow-1 ms-3">
                        <h5 class="fw-bold">Sécurité Maximale</h5>
                        <p class="text-muted">Chiffrement de bout en bout, conformité RGPD et authentification sécurisée</p>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="d-flex mb-4">
                    <div class="flex-shrink-0">
                        <div class="d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; background: #f3e5f5; border-radius: 50%; color: #066a6a;">
                            <i class="fas fa-mobile-alt fa-lg"></i>
                        </div>
                    </div>
                    <div class="flex-grow-1 ms-3">
                        <h5 class="fw-bold">Accès Partout</h5>
                        <p class="text-muted">Accessible sur tous les appareils : ordinateur, tablette, smartphone</p>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="d-flex mb-4">
                    <div class="flex-shrink-0">
                        <div class="d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; background: #e8f5e9; border-radius: 50%; color: #066a6a;">
                            <i class="fas fa-cog fa-lg"></i>
                        </div>
                    </div>
                    <div class="flex-grow-1 ms-3">
                        <h5 class="fw-bold">Facile à Utiliser</h5>
                        <p class="text-muted">Interface intuitive, pas besoin de formation complexe</p>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="d-flex mb-4">
                    <div class="flex-shrink-0">
                        <div class="d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; background: #fff3e0; border-radius: 50%; color: #066a6a;">
                            <i class="fas fa-headset fa-lg"></i>
                        </div>
                    </div>
                    <div class="flex-grow-1 ms-3">
                        <h5 class="fw-bold">Support 24/7</h5>
                        <p class="text-muted">Équipe technique toujours prête à vous aider</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Section Appel à l'Action -->
<section class="py-5" style="background: linear-gradient(135deg, #066a6a 0%, #0ac2a6 100%);">
    <div class="container text-center text-white">
        <h2 class="display-6 fw-bold mb-4">Prêt à commencer ?</h2>
        <p class="fs-5 mb-4">Rejoignez des centaines d'établissements qui modernisent leur gestion hospitalière</p>
        
        <div class="row g-3 justify-content-center">
            <div class="col-md-auto">
                <a href="<?= htmlspecialchars($basePath . '/login') ?>" class="btn btn-light btn-lg px-5 fw-bold">
                    <i class="fas fa-sign-in-alt me-2"></i>Connexion Employé
                </a>
            </div>
            <div class="col-md-auto">
                <a href="<?= htmlspecialchars($basePath . '/register') ?>" class="btn btn-outline-light btn-lg px-5 fw-bold">
                    <i class="fas fa-user-plus me-2"></i>Inscription Patient/Utilisateur
                </a>
            </div>
        </div>
    </div>
</section>

<!-- Styles supplémentaires -->
<style>
    .service-card {
        transition: transform 0.3s ease, box-shadow 0.3s ease;
    }
    
    .service-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15) !important;
    }
    
    .text-light-emphasis {
        color: rgba(255, 255, 255, 0.85);
    }
</style>
