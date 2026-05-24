<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="theme-color" content="#2c3e50">
    <title>Tableau de bord Agent - <?php echo $nom; ?> - TransInter</title>
    <link rel="stylesheet" href="/Projet_Transport_Interrubain/public/assets/css/admin.css">
    <link rel="stylesheet" href="/Projet_Transport_Interrubain/public/assets/css/responsive.css">
    <link rel="stylesheet" href="/Projet_Transport_Interrubain/public/assets/css/high-dpi.css">
    <link rel="stylesheet" href="/Projet_Transport_Interrubain/public/assets/css/overflow-fix.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .success-message {
            background-color: #d4edda;
            border: 1px solid #c3e6cb;
            color: #155724;
        }
        
        .success-message .message-icon {
            color: #28a745;
        }
        
        /* Remove green background from dashboard welcome message */
        .dashboard-message {
            background-color: transparent !important;
            border: none !important;
        }
        
        .dashboard-message .message-content {
            background-color: transparent !important;
        }
    </style>
</head>
<body>
    <div class="dashboard-wrapper">
        <!-- Header avec menu toggle -->
        <header class="dashboard-header">
            <div class="header-logo">
                <img src="/Projet_Transport_Interrubain/app/core/Images/logo1.png" alt="TransInter Logo" class="logo-img">
            </div>
            <button class="menu-toggle" id="menuToggle">
                <i class="fas fa-bars"></i>
            </button>
        </header>

        <!-- Overlay pour mobile -->
        <div class="overlay" id="overlay"></div>

        <!-- Sidebar pour navigation -->
        <aside class="dashboard-sidebar" id="sidebar">
            <nav class="sidebar-nav">
                <a href="/Projet_Transport_Interrubain/agent/agent_dashboard.php" class="active">
                    <i class="fas fa-home"></i>
                    <span>Accueil</span>
                </a>
                <a href="/Projet_Transport_Interrubain/agent/manage_company.php">
                    <i class="fas fa-building"></i>
                    <span>Gestion de Compagnie</span>
                </a>
                <a href="/Projet_Transport_Interrubain/agent/manage_employees.php">
                    <i class="fas fa-users"></i>
                    <span>Gestion des Employés</span>
                </a>
                <a href="/Projet_Transport_Interrubain/agent/assign_bus.php">
                    <i class="fas fa-route"></i>
                    <span>Affectations</span>
                </a>
                <a href="/Projet_Transport_Interrubain/agent/search_trips.php">
                    <i class="fas fa-search"></i>
                    <span>Rechercher</span>
                </a>
                <a href="/Projet_Transport_Interrubain/agent/reports.php">
                    <i class="fas fa-chart-bar"></i>
                    <span>Rapports</span>
                </a>
                <a href="/Projet_Transport_Interrubain/agent/manage_reservations.php">
                    <i class="fas fa-ticket-alt"></i>
                    <span>Réservations</span>
                </a>
                
                <!-- Welcome message -->
                <div class="sidebar-welcome">
                    <div class="user-name">Bienvenue, <?php echo $nom; ?></div>
                    <div class="company-name"><?php echo $companyName; ?></div>
                </div>
                
                <!-- Action links at bottom -->
                <a href="/Projet_Transport_Interrubain/logout.php" class="sidebar-action-link">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Déconnexion</span>
                </a>
            </nav>
        </aside>

        <main class="dashboard-main">
            <div class="admin-container">
                <div class="admin-card">
                    <div class="admin-card-header">
                        <h2><i class="fas fa-home"></i> Tableau de bord Agent</h2>
                    </div>
                    
                    <div class="dashboard-content">
                        <?php if (!$hasCompany): ?>
                        <div class="dashboard-message">
                            <div class="message-icon">
                                <i class="fas fa-info-circle"></i>
                            </div>
                            <div class="message-content">
                                <h3>Bienvenue sur votre tableau de bord, <?php echo $nom; ?>!</h3>
                                <p>Vous n'êtes pas encore affecté à une compagnie de transport.</p>
                                <p>Pour commencer à utiliser les fonctionnalités avancées, veuillez soumettre une demande de création de compagnie.</p>
                            </div>
                        </div>
                        
                        <div class="dashboard-actions">
                            <a href="/Projet_Transport_Interrubain/request_company_registration.php" class="btn btn-primary">
                                <i class="fas fa-building"></i> Demander la création d'une compagnie
                            </a>
                            <a href="/Projet_Transport_Interrubain/agent/manage_company.php" class="btn btn-secondary">
                                <i class="fas fa-sync-alt"></i> Actualiser la page
                            </a>
                        </div>
                        <?php else: ?>
                        <div class="dashboard-message">
                            <div class="message-icon">
                                <i class="fas fa-check-circle"></i>
                            </div>
                            <div class="message-content">
                                <h3>Bienvenue sur votre tableau de bord, <?php echo $nom; ?>!</h3>
                                <p>Vous êtes affecté à la compagnie: <strong><?php echo htmlspecialchars($companyName); ?></strong></p>
                                <p>Vous pouvez gérer votre compagnie et accéder à toutes les fonctionnalités avancées.</p>
                            </div>
                        </div>
                        
                        <div class="dashboard-actions">
                            <a href="/Projet_Transport_Interrubain/agent/manage_company.php" class="btn btn-primary">
                                <i class="fas fa-building"></i> Gérer ma compagnie
                            </a>
                            <a href="/Projet_Transport_Interrubain/agent/reports.php" class="btn btn-secondary">
                                <i class="fas fa-chart-bar"></i> Voir les rapports
                            </a>
                        </div>
                        <?php endif; ?>
                        
                        <div class="dashboard-info">
                            <h3>Fonctionnalités disponibles</h3>
                            <div class="features-grid">
                                <div class="feature-item">
                                    <i class="fas fa-ticket-alt"></i>
                                    <h4>Gestion des Réservations</h4>
                                    <p>Consultez et gérez les réservations</p>
                                </div>
                                <div class="feature-item">
                                    <i class="fas fa-search"></i>
                                    <h4>Recherche de Voyages</h4>
                                    <p>Recherchez les voyages disponibles</p>
                                </div>
                                <div class="feature-item">
                                    <i class="fas fa-chart-bar"></i>
                                    <h4>Rapports</h4>
                                    <p>Consultez les rapports de votre activité</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <script>
        // Script pour le menu mobile
        document.addEventListener('DOMContentLoaded', function() {
            const menuToggle = document.getElementById('menuToggle');
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('overlay');
            
            if (menuToggle && sidebar && overlay) {
                menuToggle.addEventListener('click', function() {
                    sidebar.classList.toggle('active');
                    overlay.classList.toggle('active');
                });
                
                overlay.addEventListener('click', function() {
                    sidebar.classList.remove('active');
                    overlay.classList.remove('active');
                });
            }
        });
    </script>
</body>
</html>