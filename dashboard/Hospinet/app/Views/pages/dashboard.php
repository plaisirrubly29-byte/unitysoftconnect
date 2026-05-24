<?php
$pageTitle = 'Tableau de Bord - HospiNet';
$userRole = $dashboard['role'] ?? 'Utilisateur';
$userName = $user['prenom'] . ' ' . $user['nom'] ?? ($user['nom_complet'] ?? ($user['username'] ?? 'Utilisateur'));
$establishment = $dashboard['establishment'] ?? null;
$doctorPatients = $doctorPatients ?? [];
$doctorSchedule = $doctorSchedule ?? [];

// Normaliser le rôle pour les comparaisons dans la vue
$isDoctorRole = stripos($userRole, 'medecin') !== false || stripos($userRole, 'médecin') !== false;
$isNurseRole  = stripos($userRole, 'infirmier') !== false;
$isReceptionistRole = stripos($userRole, 'receptionniste') !== false || stripos($userRole, 'secretaire') !== false || stripos($userRole, 'secrétaire') !== false;

// Déterminer si l'utilisateur est du système central ou d'un établissement
$isCentralSystem = empty($establishment);

// Adapter les libellés selon le contexte
if ($isCentralSystem) {
    $establishmentLabel = 'Employé Central';
    $subtitleText = 'Système Central - Gestion Nationale des Établissements';
} else {
    $establishmentLabel = htmlspecialchars($establishment);
    $subtitleText = 'Gestion administrative de votre établissement hospitalier';
}

$stats = $dashboard['stats'] ?? [];
$shortcuts = $dashboard['shortcuts'] ?? [];
$aiInsights = $aiInsights ?? [];

// Définir l'icône et la couleur selon le rôle - Palette Médicale & Santé
$roleConfig = [
    // Admin: Rouge urgence mais professionnel
    'Admin' => ['icon' => 'fa-shield-alt', 'color' => '#D32F2F', 'bg' => '#FFEBEE'],
    // Directeur: Bleu Roi institutionnel
    'Directeur' => ['icon' => 'fa-user-tie', 'color' => '#1976D2', 'bg' => '#E3F2FD'],
    // Chef Dept: Vert Chirurgical profond
    'Chef_Department' => ['icon' => 'fa-stethoscope', 'color' => '#00796B', 'bg' => '#E0F2F1'],
    // Medecin: Bleu/Vert Canard (Teal) apaisant
    'Medecin' => ['icon' => 'fa-user-md', 'color' => '#00ACC1', 'bg' => '#E0F7FA'],
    // Infirmier: Rose/Rouge doux ou Bleu ciel
    'Infirmier' => ['icon' => 'fa-heart', 'color' => '#EC407A', 'bg' => '#FCE4EC'],
    // Receptionniste: Cyan accueillant
    'Receptionniste' => ['icon' => 'fa-phone', 'color' => '#26C6DA', 'bg' => '#E0F7FA'],
    // Pharmacien: Violet clinique
    'Pharmacien' => ['icon' => 'fa-pills', 'color' => '#7E57C2', 'bg' => '#EDE7F6'],
    // Patient: Vert nature/santé
    'Patient' => ['icon' => 'fa-user', 'color' => '#43A047', 'bg' => '#E8F5E9'],
    // Visiteur: Gris neutre
    'Visiteur' => ['icon' => 'fa-user-circle', 'color' => '#78909C', 'bg' => '#ECEFF1']
];

$roleInfo = $roleConfig[$userRole] ?? $roleConfig['Visiteur'];
?>

<style>
    :root {
        --primary-500: #2563eb;
        --primary-600: #1d4ed8;
        --primary-700: #1e40af;
        --success-500: #16a34a;
        --success-600: #15803d;
        --warning-500: #ea580c;
        --warning-600: #dc2626;
        --neutral-50: #f8fafc;
        --neutral-100: #f1f5f9;
        --neutral-200: #e2e8f0;
        --neutral-700: #334155;
        --neutral-800: #1e293b;
        --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
        --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
        --radius-sm: 0.5rem;
        --radius-md: 0.75rem;
        --radius-lg: 1rem;
        --radius-xl: 1.5rem;
        --transition-all: all 0.2s ease-in-out;
    }

    body {
        background-color: var(--neutral-50);
        color: var(--neutral-800);
        font-family: system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        line-height: 1.5;
    }

    .dashboard-container {
        padding: 1.5rem;
        max-width: 100%;
    }

    /* Welcome Header - Professional and Human */
    .welcome-section {
        background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
        border: 1px solid var(--neutral-200);
        border-radius: var(--radius-xl);
        padding: 2rem;
        margin-bottom: 1.5rem;
        box-shadow: var(--shadow-md);
    }

    .welcome-avatar {
        width: 72px;
        height: 72px;
        border-radius: 50%;
        background: linear-gradient(135deg, var(--primary-500), var(--primary-600));
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 1.75rem;
        box-shadow: var(--shadow-sm);
    }

    .welcome-title {
        font-size: 1.75rem;
        font-weight: 600;
        color: var(--neutral-800);
        margin-bottom: 0.5rem;
    }

    .welcome-subtitle {
        color: var(--neutral-700);
        font-size: 1.125rem;
        margin-bottom: 1.5rem;
    }

    .info-badge {
        background-color: var(--neutral-100);
        color: var(--neutral-700);
        padding: 0.375rem 0.75rem;
        border-radius: 9999px;
        font-size: 0.875rem;
        font-weight: 500;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
    }

    /* Stats Cards - Clean and Professional */
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
        gap: 1.25rem;
        margin-bottom: 1.5rem;
    }

    .stat-card {
        background: white;
        border: 1px solid var(--neutral-200);
        border-radius: var(--radius-lg);
        padding: 1.5rem;
        box-shadow: var(--shadow-sm);
        transition: var(--transition-all);
    }

    .stat-card:hover {
        border-color: var(--primary-500);
        box-shadow: var(--shadow-md);
        transform: translateY(-2px);
    }

    .stat-icon-wrapper {
        width: 48px;
        height: 48px;
        border-radius: var(--radius-md);
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 1rem;
        background-color: var(--icon-bg, var(--neutral-100));
        color: var(--icon-color, var(--neutral-700));
    }

    .stat-number {
        font-size: 2rem;
        font-weight: 700;
        color: var(--neutral-800);
        margin-bottom: 0.25rem;
        line-height: 1.2;
    }

    .stat-label {
        color: var(--neutral-700);
        font-size: 0.875rem;
        font-weight: 500;
        margin-bottom: 0.5rem;
    }

    .stat-status {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        font-size: 0.75rem;
        font-weight: 500;
    }

    /* Quick Actions - Simple and Functional */
    .actions-section {
        background: white;
        border: 1px solid var(--neutral-200);
        border-radius: var(--radius-lg);
        padding: 1.5rem;
        margin-bottom: 1.5rem;
        box-shadow: var(--shadow-sm);
    }

    .section-title {
        font-size: 1.25rem;
        font-weight: 600;
        color: var(--neutral-800);
        margin-bottom: 1.5rem;
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }

    .actions-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
        gap: 1rem;
    }

    .action-button {
        background: white;
        border: 1px solid var(--neutral-200);
        border-radius: var(--radius-md);
        padding: 1.25rem 1rem;
        text-align: center;
        text-decoration: none;
        color: var(--neutral-800);
        transition: var(--transition-all);
        display: block;
    }

    .action-button:hover {
        border-color: var(--primary-500);
        background-color: #f0f9ff;
        transform: translateY(-1px);
        box-shadow: var(--shadow-sm);
    }

    .action-icon {
        width: 40px;
        height: 40px;
        border-radius: var(--radius-md);
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 0.75rem;
        background-color: var(--action-bg, var(--neutral-100));
        color: var(--action-color, var(--neutral-700));
        font-size: 1.125rem;
    }

    .action-label {
        font-weight: 500;
        font-size: 0.875rem;
    }

    /* Content Sections - Clean Layout */
    .content-grid {
        display: grid;
        grid-template-columns: 2fr 1fr;
        gap: 1.5rem;
    }

    .content-card {
        background: white;
        border: 1px solid var(--neutral-200);
        border-radius: var(--radius-lg);
        padding: 1.5rem;
        box-shadow: var(--shadow-sm);
    }

    .activity-item {
        display: flex;
        align-items: flex-start;
        gap: 1rem;
        padding: 1rem 0;
        border-bottom: 1px solid var(--neutral-100);
    }

    .activity-item:last-child {
        border-bottom: none;
    }

    .activity-avatar {
        width: 36px;
        height: 36px;
        border-radius: var(--radius-md);
        background-color: var(--activity-bg, var(--neutral-100));
        color: var(--activity-color, var(--neutral-700));
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.875rem;
        flex-shrink: 0;
    }

    .activity-content {
        flex: 1;
    }

    .activity-title {
        font-weight: 500;
        color: var(--neutral-800);
        margin-bottom: 0.25rem;
    }

    .activity-meta {
        font-size: 0.8125rem;
        color: var(--neutral-600);
    }

    .activity-time {
        font-size: 0.75rem;
        color: var(--neutral-500);
        white-space: nowrap;
    }

    /* Status Indicators - Subtle and Professional */
    .status-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 0.75rem 0;
        border-bottom: 1px solid var(--neutral-100);
    }

    .status-item:last-child {
        border-bottom: none;
    }

    .status-label {
        color: var(--neutral-700);
        font-size: 0.875rem;
    }

    .status-badge {
        font-size: 0.75rem;
        font-weight: 500;
        padding: 0.25rem 0.625rem;
        border-radius: 9999px;
    }

    /* Responsive Adjustments */
    @media (max-width: 992px) {
        .content-grid {
            grid-template-columns: 1fr;
        }
        
        .stats-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }

    @media (max-width: 768px) {
        .dashboard-container {
            padding: 1rem;
        }
        
        .welcome-section {
            padding: 1.5rem;
        }
        
        .stats-grid {
            grid-template-columns: 1fr;
        }
        
        .actions-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }

    @media (max-width: 480px) {
        .actions-grid {
            grid-template-columns: 1fr;
        }
        
        .welcome-section {
            text-align: center;
        }
        
        .welcome-avatar {
            margin: 0 auto 1rem;
        }
    }
</style>

<div class="dashboard-container">
    <!-- Welcome Section - Human and Professional -->
    <div class="welcome-section">
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-start align-items-lg-center gap-4">
            <div class="d-flex align-items-center flex-grow-1">
                <div class="me-4">
                    <div class="welcome-avatar">
                        <i class="fas <?= $roleInfo['icon'] ?>"></i>
                    </div>
                </div>
                <div class="flex-grow-1">
                    <h1 class="welcome-title">Bonjour, <?= htmlspecialchars($userName) ?></h1>
                    <p class="welcome-subtitle"><?= $subtitleText ?></p>
                    <div class="d-flex flex-wrap gap-2">
                        <span class="info-badge">
                            <i class="fas <?= $isCentralSystem ? 'fa-globe' : 'fa-hospital' ?>"></i>
                            <?= $establishmentLabel ?>
                        </span>
                        <span class="info-badge">
                            <i class="fas fa-clock"></i>
                            <span id="current-time"><?= date('H:i') ?></span>
                        </span>
                        <span class="info-badge">
                            <i class="fas <?= $roleInfo['icon'] ?>"></i>
                            <?= htmlspecialchars($userRole) ?>
                        </span>
                    </div>
                </div>
            </div>
            <div class="d-flex gap-2">
                <div class="dropdown">
                    <button class="btn btn-outline-secondary btn-sm dropdown-toggle" type="button" id="filterDropdown" data-bs-toggle="dropdown">
                        <i class="fas fa-filter me-2"></i><span id="filter-label">Filtres</span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item filter-option" href="#" data-filter="today"><i class="fas fa-calendar-day me-2"></i>Aujourd'hui</a></li>
                        <li><a class="dropdown-item filter-option" href="#" data-filter="week"><i class="fas fa-calendar-week me-2"></i>Cette semaine</a></li>
                        <li><a class="dropdown-item filter-option" href="#" data-filter="month"><i class="fas fa-calendar-alt me-2"></i>Ce mois</a></li>
                        <li><a class="dropdown-item filter-option" href="#" data-filter="year"><i class="fas fa-calendar me-2"></i>Cette année</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item filter-option" href="#" data-filter="all"><i class="fas fa-globe me-2"></i>Tout afficher</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <!-- Statistics Cards - Clean and Professional -->
    <div class="stats-grid">
        <?php if (!empty($stats['establishments'])): ?>
        <div class="stat-card" style="--icon-bg: #dbeafe; --icon-color: #2563eb;">
            <div class="stat-icon-wrapper">
                <i class="fas fa-hospital"></i>
            </div>
            <div class="stat-number"><?= intval($stats['establishments']) ?></div>
            <div class="stat-label">Établissements actifs</div>
            <div class="stat-status text-success">
                <i class="fas fa-check-circle"></i>
                Opérationnels
                <?php if (!empty($stats['establishments_inactive'])): ?>
                <span class="text-muted ms-2">| <?= intval($stats['establishments_inactive']) ?> inactif(s)</span>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <?php if (!empty($stats['users'])): ?>
        <div class="stat-card" style="--icon-bg: #dcfce7; --icon-color: #16a34a;">
            <div class="stat-icon-wrapper">
                <i class="fas fa-users"></i>
            </div>
            <div class="stat-number"><?= intval($stats['users']) ?></div>
            <div class="stat-label">Utilisateurs actifs</div>
            <div class="stat-status text-success">
                <i class="fas fa-user-check"></i>
                Connectés
                <?php if (!empty($stats['users_suspended'])): ?>
                <span class="text-warning ms-2">| <?= intval($stats['users_suspended']) ?> suspendu(s)</span>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <?php if (!empty($stats['personnel'])): ?>
        <div class="stat-card" style="--icon-bg: #fef3c7; --icon-color: #ea580c;">
            <div class="stat-icon-wrapper">
                <i class="fas fa-user-md"></i>
            </div>
            <div class="stat-number"><?= intval($stats['personnel']) ?></div>
            <div class="stat-label">Personnel médical</div>
            <div class="stat-status text-warning">
                <i class="fas fa-stethoscope"></i>
                En service
            </div>
        </div>
        <?php endif; ?>

        <?php if (!empty($stats['patients']) || !empty($stats['doctors'])): ?>
        <div class="stat-card" style="--icon-bg: #fee2e2; --icon-color: #dc2626;">
            <div class="stat-icon-wrapper">
                <i class="fas fa-procedures"></i>
            </div>
            <div class="stat-number"><?= intval($stats['patients'] ?? $stats['doctors'] ?? 0) ?></div>
            <div class="stat-label">Patients pris en charge</div>
            <div class="stat-status text-danger">
                <i class="fas fa-heartbeat"></i>
                Soins médicaux
            </div>
        </div>
        <?php endif; ?>

        <?php if (!empty($stats['services'])): ?>
        <div class="stat-card" style="--icon-bg: #e0f2fe; --icon-color: #0369a1;">
            <div class="stat-icon-wrapper">
                <i class="fas fa-notes-medical"></i>
            </div>
            <div class="stat-number"><?= intval($stats['services']) ?></div>
            <div class="stat-label">Services médicaux</div>
            <div class="stat-status text-info">
                <i class="fas fa-check-circle"></i>
                Actifs
                <?php if (!empty($stats['services_inactive'])): ?>
                <span class="text-muted ms-2">| <?= intval($stats['services_inactive']) ?> inactif(s)</span>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <?php if (!empty($stats['batiments'])): ?>
        <div class="stat-card" style="--icon-bg: #f3f4f6; --icon-color: #4b5563;">
            <div class="stat-icon-wrapper">
                <i class="fas fa-building"></i>
            </div>
            <div class="stat-number"><?= intval($stats['batiments']) ?></div>
            <div class="stat-label">Bâtiments & Infrastructures</div>
            <div class="stat-status text-secondary">
                <i class="fas fa-map-marker-alt"></i>
                Référencés
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Quick Actions - Simple and Functional -->
    <?php if (!empty($shortcuts)): ?>
    <div class="actions-section">
        <h2 class="section-title">
            <i class="fas fa-bolt text-primary"></i>
            Actions rapides
        </h2>
        <div class="actions-grid">
            <?php foreach ($shortcuts as $shortcut): ?>
                <?php if (!in_array($shortcut['title'], ['Gestion du Personnel', 'Créer un établissement'])): ?>
                <a href="<?= htmlspecialchars($shortcut['url']) ?>" class="action-button">
                    <div class="action-icon" style="--action-bg: #f1f5f9; --action-color: #64748b;">
                        <i class="fas <?= $shortcut['icon'] ?>"></i>
                    </div>
                    <div class="action-label"><?= htmlspecialchars($shortcut['title']) ?></div>
                </a>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Main Content - Professional Layout -->
    <div class="content-grid">
        <div class="content-card">
            <?php if ($isDoctorRole || $isNurseRole): ?>
            <h2 class="section-title mb-4">
                <i class="fas fa-user-injured text-success"></i>
                Mes patients
            </h2>

            <?php if (!empty($doctorPatients)): ?>
                <?php foreach ($doctorPatients as $patient): ?>
                <div class="status-item">
                    <div>
                        <div class="fw-medium">
                            <?= htmlspecialchars($patient['prenom'] . ' ' . $patient['nom']) ?>
                        </div>
                        <small class="text-muted">
                            <?= htmlspecialchars($patient['contexte']) ?> 
                            • <?= htmlspecialchars($patient['statut']) ?>
                        </small>
                    </div>
                    <div>
                        <a href="<?= htmlspecialchars(($basePath ?? '') . '/patient-records/' . $patient['id_patient']) ?>" class="btn btn-sm btn-outline-primary">
                            Voir dossier
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
            <div class="text-center py-4">
                <i class="fas fa-user-clock fa-2x text-muted mb-2"></i>
                <p class="text-muted mb-1">Aucun patient à afficher pour le moment.</p>
                <small class="text-muted">Les patients de vos consultations et hospitalisations apparaîtront ici.</small>
            </div>
            <?php endif; ?>

            <hr class="my-4">
            <?php endif; ?>

            <h2 class="section-title mb-4">
                <i class="fas fa-history text-info"></i>
                Activités récentes
            </h2>
            
            <?php 
                if (!empty($recentActivities)):
                    foreach ($recentActivities as $activity):
                        $timeDiff = strtotime('now') - strtotime($activity['date_creation']);
                        if ($timeDiff < 3600) {
                            $timeDisplay = floor($timeDiff/60) . ' min';
                        } elseif ($timeDiff < 86400) {
                            $timeDisplay = floor($timeDiff/3600) . ' h';
                        } else {
                            $timeDisplay = floor($timeDiff/86400) . ' j';
                        }
            ?>
            <div class="activity-item">
                <div class="activity-avatar" style="--activity-bg: #f1f5f9; --activity-color: #64748b;">
                    <i class="fas fa-<?= $activity['icon'] ?>"></i>
                </div>
                <div class="activity-content">
                    <div class="activity-title"><?= htmlspecialchars($activity['activity_type']) ?></div>
                    <div class="activity-meta"><?= htmlspecialchars($activity['prenom'] . ' ' . $activity['nom']) ?> • <?= htmlspecialchars($activity['etablissement'] ?? 'Système') ?></div>
                </div>
                <div class="activity-time"><?= $timeDisplay ?></div>
            </div>
            <?php 
                    endforeach;
                else:
            ?>
            <div class="text-center py-5">
                <i class="fas fa-inbox fa-2x text-muted mb-3"></i>
                <p class="text-muted mb-1">Aucune activité récente</p>
                <small class="text-muted">Les nouvelles activités apparaîtront ici</small>
            </div>
            <?php 
                endif;
            ?>
        </div>
        
        <div>
            <?php if ($isDoctorRole || $isNurseRole): ?>
            <div class="content-card mb-4">
                <h2 class="section-title mb-4">
                    <i class="fas fa-calendar-alt text-primary"></i>
                    Mon planning
                </h2>

                <?php if (!empty($doctorSchedule)): ?>
                    <?php foreach ($doctorSchedule as $item): ?>
                    <div class="status-item">
                        <div>
                            <div class="fw-medium">
                                <?= htmlspecialchars($item['prenom'] . ' ' . $item['nom']) ?>
                            </div>
                            <small class="text-muted">
                                Consultation • <?= htmlspecialchars($item['etablissement'] ?? 'Établissement') ?>
                            </small>
                        </div>
                        <div class="text-end">
                            <div class="small fw-medium">
                                <?= date('d/m H:i', strtotime($item['date_consultation'])) ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                <div class="text-center py-3">
                    <small class="text-muted">Aucune consultation planifiée à venir.</small>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <?php if ($isReceptionistRole): ?>
            <div class="content-card mb-4">
                <h2 class="section-title mb-4">
                    <i class="fas fa-calendar-check text-success"></i>
                    Rendez-vous du jour
                </h2>

                <div class="status-item">
                    <span class="status-label">Total rendez-vous</span>
                    <span class="status-badge bg-primary text-white"><?= intval($dashboard['stats']['appointments_today'] ?? 0) ?></span>
                </div>
                
                <div class="status-item">
                    <span class="status-label">À venir (7 jours)</span>
                    <span class="status-badge bg-info text-white"><?= intval($dashboard['stats']['appointments_upcoming'] ?? 0) ?></span>
                </div>
                
                <hr class="my-3">
                
                <h3 class="h6 text-muted mb-3">
                    <i class="fas fa-user-plus"></i> Activité récente
                </h3>
                
                <div class="status-item">
                    <span class="status-label">Patients enregistrés (7j)</span>
                    <span class="status-badge bg-success text-white"><?= intval($dashboard['stats']['patients_today'] ?? 0) ?></span>
                </div>
                
                <div class="status-item">
                    <span class="status-label">Total patients</span>
                    <span class="status-badge bg-secondary text-white"><?= intval($dashboard['stats']['patients_total'] ?? 0) ?></span>
                </div>
            </div>
            <?php endif; ?>

            <!-- Personnel Distribution -->
            <?php if (!empty($etablissementStats) && empty($user['id_etablissement'])): ?>
            <div class="content-card mb-4">
                <h2 class="section-title mb-4">
                    <i class="fas fa-building text-success"></i>
                    Établissements
                </h2>
                
                <?php 
                usort($etablissementStats, function($a, $b) {
                    return $b['count'] - $a['count'];
                });
                
                foreach ($etablissementStats as $index => $stat): 
                ?>
                <div class="status-item">
                    <div>
                        <div class="fw-medium"><?= htmlspecialchars(substr($stat['etablissement'], 0, 22)) ?><?= strlen($stat['etablissement']) > 22 ? '...' : '' ?></div>
                        <small class="text-muted"><?= htmlspecialchars($stat['type']) ?></small>
                    </div>
                    <span class="status-badge bg-primary text-white"><?= intval($stat['count']) ?></span>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
            
            <!-- System Status -->
            <div class="content-card">
                <h2 class="section-title mb-4">
                    <i class="fas fa-chart-bar text-warning"></i>
                    Statistiques
                </h2>
                
                <?php 
                // Afficher des statistiques adaptées au rôle
                try {
                    // Pour les médecins et infirmiers : statistiques personnelles
                    if ($isDoctorRole || $isNurseRole) {
                        // Afficher leurs statistiques personnelles depuis $dashboard['stats']
                        ?>
                        <div class="status-item">
                            <span class="status-label">Mes consultations (30 jours)</span>
                            <span class="status-badge bg-primary text-white"><?= intval($dashboard['stats']['consultations'] ?? 0) ?></span>
                        </div>
                        
                        <div class="status-item">
                            <span class="status-label">Mes patients suivis</span>
                            <span class="status-badge bg-info text-white"><?= intval($dashboard['stats']['patients'] ?? 0) ?></span>
                        </div>
                        
                        <div class="status-item">
                            <span class="status-label">Mes prescriptions (30 jours)</span>
                            <span class="status-badge bg-success text-white"><?= intval($dashboard['stats']['prescriptions'] ?? 0) ?></span>
                        </div>
                        <?php
                    } elseif ($isReceptionistRole) {
                        // Pour la réceptionniste/secrétaire : statistiques administratives
                        ?>
                        <div class="status-item">
                            <span class="status-label">Patients enregistrés aujourd'hui</span>
                            <span class="status-badge bg-success text-white"><?= intval($dashboard['stats']['patients_today'] ?? 0) ?></span>
                        </div>
                        
                        <div class="status-item">
                            <span class="status-label">Rendez-vous du jour</span>
                            <span class="status-badge bg-primary text-white"><?= intval($dashboard['stats']['appointments_today'] ?? 0) ?></span>
                        </div>
                        
                        <div class="status-item">
                            <span class="status-label">Admissions (7 jours)</span>
                            <span class="status-badge bg-info text-white"><?= intval($dashboard['stats']['admissions_week'] ?? 0) ?></span>
                        </div>
                        <?php
                    } else {
                        // Pour les administrateurs : statistiques des comptes
                        if (!empty($user['id_etablissement'])) {
                            // Stats filtrées pour l'établissement
                            $pdo = \App\Models\BaseModel::getConnection();
                            $activeTodayQuery = "SELECT COUNT(*) as count FROM login 
                                               WHERE DATE(date_creation) = CURDATE() 
                                               AND statut = 'Actif'
                                               AND id_etablissement = :etab_id";
                            $stmt = $pdo->prepare($activeTodayQuery);
                            $stmt->execute([':etab_id' => $user['id_etablissement']]);
                            $activeToday = $stmt->fetch(\PDO::FETCH_ASSOC)['count'] ?? 0;
                        } else {
                            // Admin central : toutes les stats
                            $pdo = \App\Models\BaseModel::getConnection();
                            $activeTodayQuery = "SELECT COUNT(*) as count FROM login WHERE DATE(date_creation) = CURDATE() AND statut = 'Actif'";
                            $stmt = $pdo->prepare($activeTodayQuery);
                            $stmt->execute();
                            $activeToday = $stmt->fetch(\PDO::FETCH_ASSOC)['count'] ?? 0;
                        }
                        ?>
                        <div class="status-item">
                            <span class="status-label">Nouveaux comptes aujourd'hui</span>
                            <span class="status-badge bg-success text-white"><?= $activeToday ?></span>
                        </div>
                        <?php
                    }
                ?>
                
                <div class="status-item">
                    <span class="status-label">Performances système</span>
                    <span class="status-badge bg-success text-white">Stable</span>
                </div>
                
                <div class="status-item">
                    <span class="status-label">Données synchronisées</span>
                    <span class="status-badge bg-info text-white">Temps réel</span>
                </div>
                
                <?php } catch (Exception $e) { ?>
                <div class="text-center py-3">
                    <small class="text-muted">Statistiques temporaires indisponibles</small>
                </div>
                <?php } ?>
            </div>
        </div>
    </div>
</div>

<!-- Time Update Script -->
<script>
(function() {
    function updateTime() {
        const now = new Date();
        const timeString = now.toLocaleTimeString('fr-FR', { 
            hour: '2-digit', 
            minute: '2-digit'
        });
        const timeElement = document.getElementById('current-time');
        if (timeElement) {
            timeElement.textContent = timeString;
        }
    }
    
    updateTime();
    setInterval(updateTime, 60000); // Mise à jour chaque minute
})();

// Système de filtrage du dashboard
(function() {
    const filterOptions = document.querySelectorAll('.filter-option');
    const filterLabel = document.getElementById('filter-label');
    const statsCards = document.querySelectorAll('.stat-card');
    const activitiesSection = document.querySelector('.activity-item');
    
    // Charger le filtre sauvegardé depuis localStorage
    const savedFilter = localStorage.getItem('dashboard_filter') || 'all';
    applyFilter(savedFilter, false);
    
    // Gestion des clics sur les options de filtre
    filterOptions.forEach(option => {
        option.addEventListener('click', function(e) {
            e.preventDefault();
            const filter = this.getAttribute('data-filter');
            applyFilter(filter, true);
        });
    });
    
    function applyFilter(filter, saveToStorage) {
        // Sauvegarder le filtre si demandé
        if (saveToStorage) {
            localStorage.setItem('dashboard_filter', filter);
        }
        
        // Mettre à jour le label du bouton
        const filterLabels = {
            'today': 'Aujourd\'hui',
            'week': 'Cette semaine',
            'month': 'Ce mois',
            'year': 'Cette année',
            'all': 'Tout afficher'
        };
        
        if (filterLabel) {
            filterLabel.textContent = filterLabels[filter] || 'Filtres';
        }
        
        // Ici vous pouvez ajouter la logique pour filtrer les données
        // Par exemple, recharger les statistiques via AJAX
        console.log('Filtre appliqué:', filter);
        
        // Option: Recharger la page avec le paramètre de filtre
        if (saveToStorage) {
            const url = new URL(window.location);
            url.searchParams.set('filter', filter);
            // Commenter la ligne suivante pour éviter le rechargement automatique
            // window.location.href = url.toString();
            
            // Alternative: Notification visuelle
            showFilterNotification(filterLabels[filter]);
        }
    }
    
    function showFilterNotification(filterName) {
        // Créer une notification temporaire
        const notification = document.createElement('div');
        notification.className = 'alert alert-success alert-dismissible fade show position-fixed';
        notification.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
        notification.innerHTML = `
            <i class="fas fa-check-circle me-2"></i>
            Filtre appliqué: <strong>${filterName}</strong>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        `;
        
        document.body.appendChild(notification);
        
        // Supprimer après 3 secondes
        setTimeout(() => {
            notification.classList.remove('show');
            setTimeout(() => notification.remove(), 150);
        }, 3000);
    }
})();
</script>

            <?php if ($userRole === 'Patient'): ?>
            <div class="card dashboard-card mb-3">
                <div class="card-header dashboard-card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-file-medical me-2"></i>Mon dossier médical
                    </h5>
                </div>
                <div class="card-body">
                    <?php if ($stats['has_file'] ?? false): ?>
                        <p class="text-success mb-2"><i class="fas fa-check-circle me-2"></i>Vous avez un dossier médical enregistré.</p>
                        <a href="#" class="btn btn-primary btn-sm">Consulter mon dossier</a>
                    <?php else: ?>
                        <p class="text-muted mb-1">Aucun dossier médical enregistré pour le moment.</p>
                        <p class="small text-muted mb-0">Un dossier sera créé lors de votre première visite.</p>
                    <?php endif; ?>
                </div>
            </div>
            <?php else: ?>
            <div class="card dashboard-card mb-3">
                <div class="card-header dashboard-card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-stream me-2"></i>Vue opérationnelle
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <div class="p-3 rounded bg-light h-100">
                                <p class="text-muted small mb-1">Ressources</p>
                                <h4 class="mb-1"><?= intval($stats['personnel'] ?? 0) ?></h4>
                                <small class="text-muted">Personnel référencé</small>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="p-3 rounded bg-light h-100">
                                <p class="text-muted small mb-1">Population suivie</p>
                                <h4 class="mb-1"><?= intval($stats['patients'] ?? 0) ?></h4>
                                <small class="text-muted">Patients enregistrés</small>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="p-3 rounded bg-light h-100">
                                <p class="text-muted small mb-1">Établissements</p>
                                <h4 class="mb-1"><?= intval($stats['establishments'] ?? 0) ?></h4>
                                <small class="text-muted">Sites connectés</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <div class="col-xl-4">
        </div>
    </div>
</div>
