<?php
$pageTitle = 'Tableau de Bord - HospiNet';
$userRole = $dashboard['role'] ?? 'Utilisateur';
$modeEmploye = $dashboard['mode_employe'] ?? false;
$userName = $user['prenom'] . ' ' . $user['nom'] ?? $user['username'] ?? 'Utilisateur';
$establishment = $dashboard['establishment'] ?? 'Non assigné';
$stats = $dashboard['stats'] ?? [];
$shortcuts = $dashboard['shortcuts'] ?? [];

// Données supplémentaires pour le dashboard ultra moderne
$monthlyTrends = $monthlyTrends ?? [];
$departmentPerformance = $departmentPerformance ?? [];
$aiInsights = $aiInsights ?? [];

// Définir l'icône et la couleur selon le rôle
$roleConfig = [
    'Admin' => ['icon' => 'fa-shield-alt', 'color' => '#DC3545', 'bg' => '#FFE5E5'],
    'Directeur' => ['icon' => 'fa-user-tie', 'color' => '#28A745', 'bg' => '#E8F5E9'],
    'Chef_Department' => ['icon' => 'fa-stethoscope', 'color' => '#28A745', 'bg' => '#E8F5E9'],
    'Medecin' => ['icon' => 'fa-user-md', 'color' => '#FFC107', 'bg' => '#FFFDE7'],
    'Infirmier' => ['icon' => 'fa-heart', 'color' => '#FF6B6B', 'bg' => '#FFE5E5'],
    'Receptionniste' => ['icon' => 'fa-phone', 'color' => '#28A745', 'bg' => '#E8F5E9'],
    'Pharmacien' => ['icon' => 'fa-pills', 'color' => '#6F42C1', 'bg' => '#F3E5F5'],
    'Patient' => ['icon' => 'fa-user', 'color' => '#28A745', 'bg' => '#E8F5E9'],
    'Visiteur' => ['icon' => 'fa-user-circle', 'color' => '#6C757D', 'bg' => '#F8F9FA']
];

$roleInfo = $roleConfig[$userRole] ?? $roleConfig['Visiteur'];
?>

<div class="container-fluid ultra-modern-dashboard" style="padding-top: 0.5rem; min-height: 100vh; margin: 0; padding-left: 0; padding-right: 0; overflow-x: hidden;">
    <!-- En-tête du dashboard avec filtres intelligents -->
    <div class="row mb-2">
        <div class="col-12">
            <div class="card welcome-banner floating mb-2">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-start flex-wrap">
                        <div class="d-flex align-items-center mb-3 mb-md-0">
                            <div class="avatar-xl bg-white rounded-circle d-flex align-items-center justify-content-center me-4 pulsing" style="border: 3px solid <?= $roleInfo['color'] ?>;">
                                <i class="fas <?= $roleInfo['icon'] ?> fa-2x" style="color: <?= $roleInfo['color'] ?>;"></i>
                            </div>
                            <div>
                                <h1 class="h2 mb-2">Bonjour, <?= htmlspecialchars($userName) ?></h1>
                                <div class="d-flex align-items-center mb-2 flex-wrap">
                                    <span class="badge px-3 py-2 me-3 mb-2" style="background-color: <?= $roleInfo['color'] ?>; color: white;">
                                        <i class="fas <?= $roleInfo['icon'] ?> me-1"></i>
                                        <?= htmlspecialchars($userRole) ?>
                                    </span>
                                    <span class="text-muted me-3 mb-2">
                                        <i class="fas fa-hospital me-1"></i>
                                        <?= htmlspecialchars($establishment) ?>
                                    </span>
                                    <span class="badge bg-info px-3 py-2 mb-2">
                                        <i class="fas fa-clock me-1"></i>
                                        <span id="current-time"><?= date('H:i') ?></span>
                                    </span>
                                </div>
                                <p class="text-muted mb-0">Votre centre de contrôle hospitalier</p>
                            </div>
                        </div>
                        <div class="d-flex gap-2 flex-wrap">
                            <div class="dropdown">
                                <button class="btn btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                    <i class="fas fa-calendar me-2"></i>Période
                                </button>
                                <ul class="dropdown-menu">
                                    <li><a class="dropdown-item" href="#">Aujourd'hui</a></li>
                                    <li><a class="dropdown-item" href="#">Cette semaine</a></li>
                                    <li><a class="dropdown-item" href="#">Ce mois</a></li>
                                    <li><a class="dropdown-item" href="#">Cette année</a></li>
                                    <li><hr class="dropdown-divider"></li>
                                    <li><a class="dropdown-item" href="#">Personnalisé</a></li>
                                </ul>
                            </div>
                            <a href="<?= htmlspecialchars($basePath . '/logout') ?>" class="btn btn-outline-danger">
                                <i class="fas fa-sign-out-alt me-2"></i>Déconnexion
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Zone KPI avec indicateurs stratégiques -->
    <div class="row mb-4 g-4">
        <?php if (!empty($stats['establishments'])): ?>
        <div class="col-md-6 col-lg-3" data-kpi="establishments">
            <div class="card stat-card h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted small mb-1"><i class="fas fa-hospital me-2"></i>Établissements</p>
                            <h3 class="mb-0 value"><?= intval($stats['establishments']) ?></h3>
                            <small class="text-success"><i class="fas fa-arrow-up me-1"></i>5% vs mois dernier</small>
                        </div>
                        <div class="avatar-md bg-success bg-opacity-10 rounded-circle d-flex align-items-center justify-content-center">
                            <i class="fas fa-hospital text-success"></i>
                        </div>
                    </div>
                    <div class="progress mt-3">
                        <div class="progress-bar bg-success" role="progressbar" style="width: <?= min(100, intval($stats['establishments']) * 10) ?>%"></div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <?php if (!empty($stats['users'])): ?>
        <div class="col-md-6 col-lg-3" data-kpi="users">
            <div class="card stat-card h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted small mb-1"><i class="fas fa-users me-2"></i>Utilisateurs</p>
                            <h3 class="mb-0 value"><?= intval($stats['users']) ?></h3>
                            <small class="text-success"><i class="fas fa-arrow-up me-1"></i>12% vs mois dernier</small>
                        </div>
                        <div class="avatar-md bg-success bg-opacity-10 rounded-circle d-flex align-items-center justify-content-center">
                            <i class="fas fa-users text-success"></i>
                        </div>
                    </div>
                    <div class="progress mt-3">
                        <div class="progress-bar bg-success" role="progressbar" style="width: <?= min(100, intval($stats['users']) * 2) ?>%"></div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <?php if (!empty($stats['personnel'])): ?>
        <div class="col-md-6 col-lg-3" data-kpi="personnel">
            <div class="card stat-card h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted small mb-1"><i class="fas fa-stethoscope me-2"></i>Personnel</p>
                            <h3 class="mb-0 value"><?= intval($stats['personnel']) ?></h3>
                            <small class="text-warning"><i class="fas fa-minus me-1"></i>2% vs mois dernier</small>
                        </div>
                        <div class="avatar-md bg-warning bg-opacity-10 rounded-circle d-flex align-items-center justify-content-center">
                            <i class="fas fa-stethoscope text-warning"></i>
                        </div>
                    </div>
                    <div class="progress mt-3">
                        <div class="progress-bar bg-warning" role="progressbar" style="width: <?= min(100, intval($stats['personnel']) * 5) ?>%"></div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <?php if (!empty($stats['patients']) || !empty($stats['doctors'])): ?>
        <div class="col-md-6 col-lg-3" data-kpi="patients">
            <div class="card stat-card h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted small mb-1"><i class="fas fa-bed me-2"></i>Patients</p>
                            <h3 class="mb-0 value"><?= intval($stats['patients'] ?? $stats['doctors'] ?? 0) ?></h3>
                            <small class="text-success"><i class="fas fa-arrow-up me-1"></i>8% vs mois dernier</small>
                        </div>
                        <div class="avatar-md bg-danger bg-opacity-10 rounded-circle d-flex align-items-center justify-content-center">
                            <i class="fas fa-bed text-danger"></i>
                        </div>
                    </div>
                    <div class="progress mt-3">
                        <div class="progress-bar bg-danger" role="progressbar" style="width: <?= min(100, intval($stats['patients'] ?? $stats['doctors'] ?? 0) * 3) ?>%"></div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <?php if (!empty($stats['services'])): ?>
        <div class="col-md-6 col-lg-3" data-kpi="services">
            <div class="card stat-card h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted small mb-1"><i class="fas fa-notes-medical me-2"></i>Services</p>
                            <h3 class="mb-0 value"><?= intval($stats['services']) ?></h3>
                            <small class="text-info"><i class="fas fa-check-circle me-1"></i>Opérationnels</small>
                        </div>
                        <div class="avatar-md bg-info bg-opacity-10 rounded-circle d-flex align-items-center justify-content-center">
                            <i class="fas fa-notes-medical text-info"></i>
                        </div>
                    </div>
                    <div class="progress mt-3">
                        <div class="progress-bar bg-info" role="progressbar" style="width: 100%"></div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <?php if (!empty($stats['batiments'])): ?>
        <div class="col-md-6 col-lg-3" data-kpi="batiments">
            <div class="card stat-card h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted small mb-1"><i class="fas fa-building me-2"></i>Bâtiments</p>
                            <h3 class="mb-0 value"><?= intval($stats['batiments']) ?></h3>
                            <small class="text-secondary"><i class="fas fa-map-marker-alt me-1"></i>Localisés</small>
                        </div>
                        <div class="avatar-md bg-secondary bg-opacity-10 rounded-circle d-flex align-items-center justify-content-center">
                            <i class="fas fa-building text-secondary"></i>
                        </div>
                    </div>
                    <div class="progress mt-3">
                        <div class="progress-bar bg-secondary" role="progressbar" style="width: 100%"></div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>


    <!-- Dashboard Patient -->
    <?php if (strtolower($userRole) === 'patient' && !($modeEmploye && strtolower($userRole) === 'patient')) { ?>
        <!-- Cartes patient sous forme d'accordéon -->
        <div class="accordion" id="patientAccordion">
            <div class="accordion-item">
                            <h2 class="accordion-header" id="headingInfoPerso">
                                <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#collapseInfoPerso" aria-expanded="true" aria-controls="collapseInfoPerso">
                                    <i class="fas fa-user me-2"></i> Informations personnelles
                                </button>
                            </h2>
                            <div id="collapseInfoPerso" class="accordion-collapse collapse show" aria-labelledby="headingInfoPerso" data-bs-parent="#patientAccordion">
                                <div class="accordion-body">
                                    <!-- Informations personnelles -->
                                    <div class="card dashboard-card mb-4 border-info">
                                        <div class="card-header dashboard-card-header bg-info text-white d-flex align-items-center">
                                            <i class="fas fa-user fa-lg me-3"></i>
                                            <h5 class="mb-0">Informations personnelles</h5>
                                        </div>
                                        <div class="card-body">
                                            <div class="row g-3">
                                                <div class="col-md-6">
                                                    <ul class="list-group list-group-flush">
                                                        <li class="list-group-item"><i class="fas fa-id-card me-2 text-info"></i><strong>Nom :</strong> <span class="text-dark ms-1 fw-bold"><?php echo htmlspecialchars($user['nom'] ?? ''); ?></span></li>
                                                        <li class="list-group-item"><i class="fas fa-user-tag me-2 text-info"></i><strong>Prénom :</strong> <span class="text-dark ms-1 fw-bold"><?php echo htmlspecialchars($user['prenom'] ?? ''); ?></span></li>
                                                        <li class="list-group-item"><i class="fas fa-birthday-cake me-2 text-info"></i><strong>Âge :</strong> <span class="badge bg-info text-white ms-1"><?php echo htmlspecialchars($user['age'] ?? ''); ?></span></li>
                                                        <li class="list-group-item"><i class="fas fa-venus-mars me-2 text-info"></i><strong>Sexe :</strong> <span class="text-dark ms-1 fw-bold"><?php echo htmlspecialchars($user['sexe'] ?? ''); ?></span></li>
                                                    </ul>
                                                </div>
                                                <div class="col-md-6">
                                                    <ul class="list-group list-group-flush">
                                                        <li class="list-group-item"><i class="fas fa-map-marker-alt me-2 text-info"></i><strong>Adresse :</strong> <span class="text-dark ms-1 fw-bold"><?php echo htmlspecialchars($user['adresse'] ?? ''); ?></span></li>
                                                        <li class="list-group-item"><i class="fas fa-phone me-2 text-info"></i><strong>Téléphone :</strong> <span class="text-dark ms-1 fw-bold"><?php echo htmlspecialchars($user['telephone'] ?? ''); ?></span></li>
                                                        <li class="list-group-item"><i class="fas fa-envelope me-2 text-info"></i><strong>Email :</strong> <span class="text-dark ms-1 fw-bold"><?php echo htmlspecialchars($user['email'] ?? ''); ?></span></li>
                                                        <li class="list-group-item"><i class="fas fa-file-medical me-2 text-info"></i><strong>N° dossier médical :</strong> <span class="badge bg-info text-white ms-2"><?php echo htmlspecialchars($user['dossier_medical'] ?? ''); ?></span></li>
                                                    </ul>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="accordion-item">
                            <h2 class="accordion-header" id="headingMedical">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseMedical" aria-expanded="false" aria-controls="collapseMedical">
                                    <i class="fas fa-notes-medical me-2"></i> Données médicales
                                </button>
                            </h2>
                            <div id="collapseMedical" class="accordion-collapse collapse" aria-labelledby="headingMedical" data-bs-parent="#patientAccordion">
                                <div class="accordion-body">
                                    <!-- Données médicales -->
                                    <div class="card dashboard-card mb-4 border-success">
                                        <div class="card-header dashboard-card-header bg-success text-white d-flex align-items-center">
                                            <i class="fas fa-notes-medical fa-lg me-3"></i>
                                            <h5 class="mb-0">Données médicales</h5>
                                        </div>
                                        <div class="card-body">
                                            <div class="row g-3">
                                                <div class="col-md-6">
                                                    <ul class="list-group list-group-flush">
                                                        <li class="list-group-item"><i class="fas fa-heartbeat me-2 text-success"></i><strong>Antécédents :</strong> <span class="text-dark ms-1"><?= htmlspecialchars($user['antecedents'] ?? '—') ?></span></li>
                                                        <li class="list-group-item"><i class="fas fa-allergies me-2 text-success"></i><strong>Allergies :</strong> <span class="text-dark ms-1"><?= htmlspecialchars($user['allergies'] ?? '—') ?></span></li>
                                                        <li class="list-group-item"><i class="fas fa-user-injured me-2 text-success"></i><strong>Opérations :</strong> <span class="text-dark ms-1"><?= htmlspecialchars($user['operations'] ?? '—') ?></span></li>
                                                    </ul>
                                                </div>
                                                <div class="col-md-6">
                                                    <ul class="list-group list-group-flush">
                                                        <li class="list-group-item"><i class="fas fa-vials me-2 text-success"></i><strong>Examens :</strong> <span class="text-dark ms-1"><?= htmlspecialchars($user['examens'] ?? '—') ?></span></li>
                                                        <li class="list-group-item"><i class="fas fa-stethoscope me-2 text-success"></i><strong>Consultations :</strong> <span class="text-dark ms-1"><?= htmlspecialchars($user['consultations'] ?? '—') ?></span></li>
                                                        <li class="list-group-item"><i class="fas fa-pills me-2 text-success"></i><strong>Prescriptions :</strong> <span class="text-dark ms-1"><?= htmlspecialchars($user['prescriptions'] ?? '—') ?></span></li>
                                                        <li class="list-group-item"><i class="fas fa-syringe me-2 text-success"></i><strong>Vaccinations :</strong> <span class="text-dark ms-1"><?= htmlspecialchars($user['vaccinations'] ?? '—') ?></span></li>
                                                    </ul>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="accordion-item">
                            <h2 class="accordion-header" id="headingOrganisation">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseOrganisation" aria-expanded="false" aria-controls="collapseOrganisation">
                                    <i class="fas fa-calendar-check me-2"></i> Organisation et suivi
                                </button>
                            </h2>
                            <div id="collapseOrganisation" class="accordion-collapse collapse" aria-labelledby="headingOrganisation" data-bs-parent="#patientAccordion">
                                <div class="accordion-body">
                                    <!-- Organisation et suivi -->
                                    <div class="card dashboard-card mb-4 border-warning">
                                        <div class="card-header dashboard-card-header bg-warning text-dark d-flex align-items-center">
                                            <i class="fas fa-calendar-check fa-lg me-3"></i>
                                            <h5 class="mb-0">Organisation et suivi</h5>
                                        </div>
                                        <div class="card-body">
                                            <ul class="list-group list-group-flush">
                                                <li class="list-group-item"><i class="fas fa-calendar-alt me-2 text-warning"></i><strong>Agenda :</strong> <span class="text-dark ms-1"><?= htmlspecialchars($user['agenda'] ?? '—') ?></span></li>
                                                <li class="list-group-item"><i class="fas fa-bell me-2 text-warning"></i><strong>Rappels :</strong> <span class="text-dark ms-1"><?= htmlspecialchars($user['rappels'] ?? '—') ?></span></li>
                                                <li class="list-group-item"><i class="fas fa-file-prescription me-2 text-warning"></i><strong>Plan de traitement :</strong> <span class="text-dark ms-1"><?= htmlspecialchars($user['plan_traitement'] ?? '—') ?></span></li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="accordion-item">
                            <h2 class="accordion-header" id="headingSuivi">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseSuivi" aria-expanded="false" aria-controls="collapseSuivi">
                                    <i class="fas fa-chart-bar me-2"></i> Suivi en temps réel
                                </button>
                            </h2>
                            <div id="collapseSuivi" class="accordion-collapse collapse" aria-labelledby="headingSuivi" data-bs-parent="#patientAccordion">
                                <div class="accordion-body">
                                    <!-- Suivi en temps réel -->
                                    <div class="card dashboard-card mb-4 border-primary">
                                        <div class="card-header dashboard-card-header bg-primary text-white d-flex align-items-center">
                                            <i class="fas fa-chart-bar fa-lg me-3"></i>
                                            <h5 class="mb-0">Suivi en temps réel</h5>
                                        </div>
                                        <div class="card-body">
                                            <div class="row g-3">
                                                <div class="col-md-6">
                                                    <ul class="list-group list-group-flush">
                                                        <li class="list-group-item"><i class="fas fa-tachometer-alt me-2 text-primary"></i><strong>Pression artérielle :</strong> <span class="text-dark ms-1"><?= htmlspecialchars($user['pression'] ?? '—') ?></span></li>
                                                        <li class="list-group-item"><i class="fas fa-heart me-2 text-primary"></i><strong>Fréquence cardiaque :</strong> <span class="text-dark ms-1"><?= htmlspecialchars($user['frequence_cardiaque'] ?? '—') ?></span></li>
                                                    </ul>
                                                </div>
                                                <div class="col-md-6">
                                                    <ul class="list-group list-group-flush">
                                                        <li class="list-group-item"><i class="fas fa-lungs me-2 text-primary"></i><strong>Saturation O₂ :</strong> <span class="text-dark ms-1"><?= htmlspecialchars($user['saturation'] ?? '—') ?></span></li>
                                                        <li class="list-group-item"><i class="fas fa-tint me-2 text-primary"></i><strong>Glycémie :</strong> <span class="text-dark ms-1"><?= htmlspecialchars($user['glycemie'] ?? '—') ?></span></li>
                                                    </ul>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="accordion-item">
                            <h2 class="accordion-header" id="headingComm">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseComm" aria-expanded="false" aria-controls="collapseComm">
                                    <i class="fas fa-comments me-2"></i> Communication
                                </button>
                            </h2>
                            <div id="collapseComm" class="accordion-collapse collapse" aria-labelledby="headingComm" data-bs-parent="#patientAccordion">
                                <div class="accordion-body">
                                    <!-- Communication -->
                                    <div class="card dashboard-card mb-4 border-secondary">
                                        <div class="card-header dashboard-card-header bg-secondary text-white d-flex align-items-center">
                                            <i class="fas fa-comments fa-lg me-3"></i>
                                            <h5 class="mb-0">Communication</h5>
                                        </div>
                                        <div class="card-body">
                                            <ul class="list-group list-group-flush">
                                                <li class="list-group-item"><i class="fas fa-envelope-open-text me-2 text-secondary"></i>Messagerie sécurisée</li>
                                                <li class="list-group-item"><i class="fas fa-video me-2 text-secondary"></i>Téléconsultation</li>
                                                <li class="list-group-item"><i class="fas fa-file-upload me-2 text-secondary"></i>Partage de documents</li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="accordion-item">
                            <h2 class="accordion-header" id="headingRessources">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseRessources" aria-expanded="false" aria-controls="collapseRessources">
                                    <i class="fas fa-book-open me-2"></i> Ressources et services
                                </button>
                            </h2>
                            <div id="collapseRessources" class="accordion-collapse collapse" aria-labelledby="headingRessources" data-bs-parent="#patientAccordion">
                                <div class="accordion-body">
                                    <!-- Ressources et services -->
                                    <div class="card dashboard-card mb-4 border-info">
                                        <div class="card-header dashboard-card-header bg-info text-white d-flex align-items-center">
                                            <i class="fas fa-book-open fa-lg me-3"></i>
                                            <h5 class="mb-0">Ressources et services</h5>
                                        </div>
                                        <div class="card-body">
                                            <ul class="list-group list-group-flush">
                                                <li class="list-group-item"><i class="fas fa-lightbulb me-2 text-info"></i>Conseils personnalisés</li>
                                                <li class="list-group-item"><i class="fas fa-file-alt me-2 text-info"></i>Documents éducatifs</li>
                                                <li class="list-group-item"><i class="fas fa-link me-2 text-info"></i>Liens vers services hospitaliers</li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php } ?>

    <!-- Contenu principal -->
    <div class="row g-4">
        <!-- Section principale : toutes les cards -->
        <div class="col-12">
            <div class="row g-4">
                <!-- Raccourcis / Actions rapides -->
                <?php if (!empty($shortcuts)): ?>
                <div class="col-12">
                    <div class="card dashboard-card mb-4">
                        <div class="card-header dashboard-card-header">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-bolt me-2"></i>Accès Rapide
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="row g-3">
                                <?php foreach ($shortcuts as $shortcut): ?>
                                <div class="col-md-6 col-lg-4">
                                    <a href="<?= htmlspecialchars($shortcut['url']) ?>" class="card shortcut-card h-100 text-decoration-none">
                                        <div class="card-body text-center">
                                            <div class="avatar-md bg-light rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3">
                                                <i class="fas <?= $shortcut['icon'] ?> fa-lg" style="color: <?= $shortcut['color'] ?>;"></i>
                                            </div>
                                            <h6 class="card-title mb-0"><?= htmlspecialchars($shortcut['title']) ?></h6>
                                        </div>
                                    </a>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Analyses et rapports -->
                <div class="col-12">
                    <div class="card dashboard-card">
                        <div class="card-header dashboard-card-header d-flex justify-content-between align-items-center">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-chart-line me-2"></i>Analyses et Performances
                            </h5>
                            <span class="badge bg-info">Données actualisées</span>
                        </div>
                        <div class="card-body">
                            <div class="row g-4">
                                <!-- Tendances mensuelles -->
                                <div class="col-md-6">
                                    <h6 class="mb-3"><i class="fas fa-chart-bar me-2"></i>Activité mensuelle</h6>
                                    <div class="progress-stacked mb-3">
                                        <div class="progress" role="progressbar">
                                            <div class="progress-bar bg-success" style="width: 75%">Consultations</div>
                                        </div>
                                    </div>
                                    <div class="progress-stacked mb-3">
                                        <div class="progress" role="progressbar">
                                            <div class="progress-bar bg-info" style="width: 60%">Hospitalisations</div>
                                        </div>
                                    </div>
                                    <div class="progress-stacked">
                                        <div class="progress" role="progressbar">
                                            <div class="progress-bar bg-warning" style="width: 45%">Interventions</div>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Performance par département -->
                                <div class="col-md-6">
                                    <h6 class="mb-3"><i class="fas fa-award me-2"></i>Top départements</h6>
                                    <div class="list-group">
                                        <div class="list-group-item d-flex justify-content-between align-items-center">
                                            <span><i class="fas fa-stethoscope me-2 text-primary"></i>Médecine générale</span>
                                            <span class="badge bg-primary rounded-pill">1,240 patients</span>
                                        </div>
                                        <div class="list-group-item d-flex justify-content-between align-items-center">
                                            <span><i class="fas fa-heartbeat me-2 text-success"></i>Cardiologie</span>
                                            <span class="badge bg-success rounded-pill">890 patients</span>
                                        </div>
                                        <div class="list-group-item d-flex justify-content-between align-items-center">
                                            <span><i class="fas fa-baby me-2 text-info"></i>Pédiatrie</span>
                                            <span class="badge bg-info rounded-pill">756 patients</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <?php $lowerRole = function($r){ return function_exists('mb_strtolower') ? mb_strtolower($r) : strtolower($r); }; ?>
                <?php $isMedecin = in_array($lowerRole($userRole), ['medecin','médecin','utilisateur']); ?>
                <?php if ($isMedecin): ?>
                <div class="col-12">
                    <div class="card dashboard-card mb-4">
                        <div class="card-header dashboard-card-header d-flex justify-content-between align-items-center">
                            <h5 class="card-title mb-0"><i class="fas fa-user-injured me-2"></i>Informations patient</h5>
                            <a class="btn btn-sm btn-outline-primary" href="<?= htmlspecialchars(($basePath ?? '/') . '/patients') ?>"><i class="fas fa-list me-2"></i>Ouvrir la liste</a>
                        </div>
                        <div class="card-body">
                            <div class="input-group mb-3">
                                <span class="input-group-text"><i class="fas fa-search"></i></span>
                                <input type="text" class="form-control" placeholder="Rechercher un patient">
                                <a class="btn btn-primary" href="<?= htmlspecialchars(($basePath ?? '/') . '/patients') ?>">Rechercher</a>
                            </div>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <div class="card h-100">
                                        <div class="card-body">
                                            <h6 class="mb-3"><i class="fas fa-notes-medical me-2"></i>Dossier médical électronique</h6>
                                            <div class="d-grid gap-2">
                                                <a class="btn btn-outline-secondary" href="<?= htmlspecialchars(($basePath ?? '/') . '/consultations') ?>"><i class="fas fa-file-medical me-2"></i>Antécédents et consultations</a>
                                                <a class="btn btn-outline-secondary" href="<?= htmlspecialchars(($basePath ?? '/') . '/prescriptions') ?>"><i class="fas fa-prescription-bottle-alt me-2"></i>Traitements et ordonnances</a>
                                                <button class="btn btn-outline-secondary" type="button"><i class="fas fa-allergies me-2"></i>Allergies</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="card h-100">
                                        <div class="card-body">
                                            <h6 class="mb-3"><i class="fas fa-vials me-2"></i>Résultats d’examens</h6>
                                            <ul class="list-group list-group-flush">
                                                <li class="list-group-item d-flex justify-content-between align-items-center">Laboratoire<span class="badge bg-light text-dark">—</span></li>
                                                <li class="list-group-item d-flex justify-content-between align-items-center">Imagerie<span class="badge bg-light text-dark">—</span></li>
                                                <li class="list-group-item d-flex justify-content-between align-items-center">Radiologie<span class="badge bg-light text-dark">—</span></li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="mt-3">
                                <h6 class="mb-2"><i class="fas fa-heartbeat me-2"></i>Suivi en temps réel</h6>
                                <div class="d-flex flex-wrap gap-2">
                                    <span class="badge bg-primary">Tension: —</span>
                                    <span class="badge bg-success">Glycémie: —</span>
                                    <span class="badge bg-info">Saturation O₂: —</span>
                                    <span class="badge bg-warning">Fréquence cardiaque: —</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card dashboard-card mb-4">
                        <div class="card-header dashboard-card-header d-flex justify-content-between align-items-center">
                            <h5 class="card-title mb-0"><i class="fas fa-calendar-check me-2"></i>Organisation et agenda</h5>
                            <a class="btn btn-sm btn-outline-primary" href="<?= htmlspecialchars(($basePath ?? '/') . '/consultations') ?>"><i class="fas fa-calendar-alt me-2"></i>Calendrier</a>
                        </div>
                        <div class="card-body">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <ul class="list-group list-group-flush">
                                        <li class="list-group-item">Rendez-vous à venir</li>
                                        <li class="list-group-item">Opérations planifiées</li>
                                        <li class="list-group-item">Réunions d’équipe</li>
                                    </ul>
                                </div>
                                <div class="col-md-6">
                                    <ul class="list-group list-group-flush">
                                        <li class="list-group-item">Notifications et rappels</li>
                                        <li class="list-group-item">Gestion des urgences</li>
                                        <li class="list-group-item">Priorisation des cas critiques</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card dashboard-card mb-4">
                        <div class="card-header dashboard-card-header d-flex justify-content-between align-items-center">
                            <h5 class="card-title mb-0"><i class="fas fa-chart-line me-2"></i>Outils de suivi et d’analyse</h5>
                            <a class="btn btn-sm btn-outline-secondary" href="#"><i class="fas fa-file-export me-2"></i>Rapports</a>
                        </div>
                        <div class="card-body">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <div class="d-flex flex-wrap gap-2">
                                        <span class="badge bg-primary">Glycémie: —</span>
                                        <span class="badge bg-secondary">Tension: —</span>
                                        <span class="badge bg-info">Saturation O₂: —</span>
                                    </div>
                                    <div class="mt-3">
                                        <a class="btn btn-outline-primary" href="#"><i class="fas fa-table me-2"></i>Tableaux comparatifs</a>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <ul class="list-group list-group-flush">
                                        <li class="list-group-item">Nombre de consultations</li>
                                        <li class="list-group-item">Temps moyen par patient</li>
                                        <li class="list-group-item">Pathologies fréquentes</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="<?= htmlspecialchars($basePath ?? '') ?>/assets/js/dashboard-ultra-modern.js"></script>
