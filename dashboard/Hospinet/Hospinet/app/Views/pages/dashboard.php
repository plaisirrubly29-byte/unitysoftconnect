<?php
// Page du tableau de bord moderne avec support multi-rôles
$pageTitle = 'Tableau de Bord - HospiNet';
$userRole = $dashboard['role'] ?? 'Utilisateur';
$userName = $user['nom_complet'] ?? $user['username'] ?? 'Utilisateur';
$establishment = $dashboard['establishment'] ?? 'Non assigné';
$stats = $dashboard['stats'] ?? [];
$shortcuts = $dashboard['shortcuts'] ?? [];

// Définir l'icône et la couleur selon le rôle
$roleConfig = [
    'Admin' => ['icon' => 'fa-shield-alt', 'color' => '#DC3545', 'bg' => '#FFE5E5'],
    'Directeur' => ['icon' => 'fa-user-tie', 'color' => '#007BFF', 'bg' => '#E7F3FF'],
    'Chef_Department' => ['icon' => 'fa-stethoscope', 'color' => '#28A745', 'bg' => '#E8F5E9'],
    'Medecin' => ['icon' => 'fa-user-md', 'color' => '#FFC107', 'bg' => '#FFFDE7'],
    'Infirmier' => ['icon' => 'fa-heart', 'color' => '#FF6B6B', 'bg' => '#FFE5E5'],
    'Receptionniste' => ['icon' => 'fa-phone', 'color' => '#17A2B8', 'bg' => '#E0F7FA'],
    'Pharmacien' => ['icon' => 'fa-pills', 'color' => '#6F42C1', 'bg' => '#F3E5F5'],
    'Patient' => ['icon' => 'fa-user', 'color' => '#20C997', 'bg' => '#E8F5E9'],
    'Visiteur' => ['icon' => 'fa-user-circle', 'color' => '#6C757D', 'bg' => '#F8F9FA']
];

$roleInfo = $roleConfig[$userRole] ?? $roleConfig['Visiteur'];
?>

<div class="container-fluid py-4">
    <!-- En-tête du tableau de bord -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card shadow-sm border-0" style="background: linear-gradient(135deg, <?= $roleInfo['color'] ?>1A 0%, <?= $roleInfo['color'] ?>0A 100%);">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="d-flex align-items-center mb-2">
                                <div style="font-size: 2rem; color: <?= $roleInfo['color'] ?>; margin-right: 1rem;">
                                    <i class="fas <?= $roleInfo['icon'] ?>"></i>
                                </div>
                                <div>
                                    <h1 class="h3 mb-0">Bienvenue, <?= htmlspecialchars($userName) ?></h1>
                                    <p class="text-muted small mb-0">
                                        <span class="badge" style="background-color: <?= $roleInfo['color'] ?>; color: white;">
                                            <?= htmlspecialchars($userRole) ?>
                                        </span>
                                        <span class="ms-2">• <?= htmlspecialchars($establishment) ?></span>
                                    </p>
                                </div>
                            </div>
                        </div>
                        <div>
                            <a href="<?= htmlspecialchars($basePath . '/logout') ?>" class="btn btn-outline-danger btn-sm">
                                <i class="fas fa-sign-out-alt me-2"></i>Déconnexion
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Cartes de statistiques rapides -->
    <div class="row mb-4 g-3">
        <?php if (!empty($stats['establishments'])): ?>
        <div class="col-md-6 col-lg-3">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted small mb-1"><i class="fas fa-hospital me-2"></i>Établissements</p>
                            <h3 class="mb-0"><?= intval($stats['establishments']) ?></h3>
                        </div>
                        <div style="font-size: 2.5rem; color: #28A745; opacity: 0.1;">
                            <i class="fas fa-hospital"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Statistiques par établissement -->
        <?php if (!empty($etablissementStats)): ?>
        <div class="col-12">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-light border-bottom">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-chart-bar me-2"></i>Personnel par Établissement
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <?php foreach ($etablissementStats as $stat): ?>
                        <div class="col-md-6 col-lg-4">
                            <div class="d-flex justify-content-between align-items-center p-3 bg-light rounded">
                                <div>
                                    <h6 class="mb-1"><?= htmlspecialchars($stat['etablissement']) ?></h6>
                                    <small class="text-muted"><?= htmlspecialchars($stat['type']) ?></small>
                                </div>
                                <span class="badge bg-primary fs-6"><?= intval($stat['count']) ?></span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <?php if (!empty($stats['users'])): ?>
        <div class="col-md-6 col-lg-3">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted small mb-1"><i class="fas fa-users me-2"></i>Utilisateurs</p>
                            <h3 class="mb-0"><?= intval($stats['users']) ?></h3>
                        </div>
                        <div style="font-size: 2.5rem; color: #007BFF; opacity: 0.1;">
                            <i class="fas fa-users"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <?php if (!empty($stats['personnel'])): ?>
        <div class="col-md-6 col-lg-3">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted small mb-1"><i class="fas fa-stethoscope me-2"></i>Personnel</p>
                            <h3 class="mb-0"><?= intval($stats['personnel']) ?></h3>
                        </div>
                        <div style="font-size: 2.5rem; color: #FFC107; opacity: 0.1;">
                            <i class="fas fa-stethoscope"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <?php if (!empty($stats['patients']) || !empty($stats['doctors'])): ?>
        <div class="col-md-6 col-lg-3">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted small mb-1"><i class="fas fa-bed me-2"></i>Patients</p>
                            <h3 class="mb-0"><?= intval($stats['patients'] ?? $stats['doctors'] ?? 0) ?></h3>
                        </div>
                        <div style="font-size: 2.5rem; color: #DC3545; opacity: 0.1;">
                            <i class="fas fa-bed"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Contenu principal -->
    <div class="row g-3">
        <!-- Section Gauche -->
        <div class="col-lg-8">
            <!-- Raccourcis / Actions Rapides -->
            <?php if (!empty($shortcuts)): ?>
            <div class="card shadow-sm border-0 mb-3">
                <div class="card-header bg-light border-bottom">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-lightning-bolt me-2"></i>Accès Rapide
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row g-2">
                        <?php foreach ($shortcuts as $shortcut): ?>
                        <div class="col-md-6">
                            <a href="<?= htmlspecialchars($shortcut['url']) ?>" class="btn btn-outline-secondary w-100 text-start">
                                <i class="fas <?= $shortcut['icon'] ?> me-2" style="color: <?= $shortcut['color'] ?>;"></i>
                                <span><?= htmlspecialchars($shortcut['title']) ?></span>
                            </a>
                        </div>
                        <?php endforeach; ?>
                        
                        <!-- Lien vers la gestion du personnel pour les rôles appropriés -->
                        <?php if (in_array($userRole, ['Admin', 'Directeur'])): ?>
                        <div class="col-md-6">
                            <a href="/personnel" class="btn btn-outline-secondary w-100 text-start">
                                <i class="fas fa-users me-2" style="color: #007BFF;"></i>
                                <span>Gestion du Personnel</span>
                            </a>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Informations supplémentaires selon le rôle -->
            <?php if ($userRole === 'Patient'): ?>
            <div class="card shadow-sm border-0">
                <div class="card-header bg-light border-bottom">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-file-medical me-2"></i>Mon Dossier Médical
                    </h5>
                </div>
                <div class="card-body">
                    <?php if ($stats['has_file'] ?? false): ?>
                        <p class="text-success"><i class="fas fa-check-circle me-2"></i>Vous avez un dossier médical enregistré</p>
                        <a href="#" class="btn btn-sm btn-primary">Consulter mon dossier</a>
                    <?php else: ?>
                        <p class="text-muted">Aucun dossier médical enregistré pour le moment.</p>
                        <p class="small text-muted">Un dossier sera créé lors de votre première visite.</p>
                    <?php endif; ?>
                </div>
            </div>
            <?php else: ?>
            <div class="card shadow-sm border-0">
                <div class="card-header bg-light border-bottom">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-info-circle me-2"></i>Information Système
                    </h5>
                </div>
                <div class="card-body">
                    <p class="mb-2"><strong>Rôle:</strong> <span class="badge" style="background-color: <?= $roleInfo['color'] ?>; color: white;"><?= htmlspecialchars($userRole) ?></span></p>
                    <p class="mb-2"><strong>Établissement:</strong> <?= htmlspecialchars($establishment) ?></p>
                    <p class="mb-0 small text-muted"><i class="fas fa-shield-alt me-1"></i>Vous disposez de toutes les permissions associées à votre rôle.</p>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- Section Droite -->
        <div class="col-lg-4">
            <!-- Aide et Documentation -->
            <div class="card shadow-sm border-0 mb-3">
                <div class="card-header bg-light border-bottom">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-question-circle me-2"></i>Aide Rapide
                    </h5>
                </div>
                <div class="card-body">
                    <div class="list-group list-group-flush">
                        <a href="#" class="list-group-item list-group-item-action">
                            <small><i class="fas fa-book me-2"></i>Guide utilisateur</small>
                        </a>
                        <a href="#" class="list-group-item list-group-item-action">
                            <small><i class="fas fa-video me-2"></i>Tutoriels vidéo</small>
                        </a>
                        <a href="#" class="list-group-item list-group-item-action">
                            <small><i class="fas fa-headset me-2"></i>Support technique</small>
                        </a>
                        <a href="#" class="list-group-item list-group-item-action">
                            <small><i class="fas fa-exclamation-circle me-2"></i>Signaler un problème</small>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Informations Système -->
            <div class="card shadow-sm border-0">
                <div class="card-header bg-light border-bottom">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-cogs me-2"></i>Système
                    </h5>
                </div>
                <div class="card-body p-3">
                    <small class="d-block mb-2">
                        <strong>HospiNet v1.0</strong>
                        <span class="badge bg-success">Production</span>
                    </small>
                    <small class="text-muted d-block">Plateforme de gestion hospitalière moderne pour le Maroc</small>
                    <small class="text-muted d-block mt-2">Support: <a href="mailto:support@hospinet.com">support@hospinet.com</a></small>
                </div>
            </div>
        </div>
    </div>
</div>
