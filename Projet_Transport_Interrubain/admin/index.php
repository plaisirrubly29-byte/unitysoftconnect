<?php
// Include secure session configuration
require_once __DIR__ . '/../app/config/session_config.php';
require_once __DIR__ . '/../app/middleware/password_change_check.php';

// Vérifier si l'utilisateur est connecté et est admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: /Projet_Transport_Interrubain/');
    exit;
}

// Include configuration and database connection
require_once __DIR__ . '/../app/config/config.php';
require_once __DIR__ . '/../app/config/Database.php';
require_once __DIR__ . '/../app/core/ActivityLogger.php';
$conn = getPDO();

// Initialize variables for dashboard statistics
$total_users = 0;
$total_companies = 0;
$total_routes = 0;
$reservations_this_month = 0;

try {
    // Get total active users (agents and admins)
    $stmt = $conn->query("SELECT COUNT(*) as count FROM utilisateur WHERE (statut = '1' OR statut = 'actif') AND rôle IN ('agent', 'admin')");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $total_users = $result['count'] ?? 0;

    // Get total companies
    $stmt = $conn->query("SELECT COUNT(*) as count FROM compagnie WHERE statut = '1' OR statut = 'actif'");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $total_companies = $result['count'] ?? 0;

    // Get total routes
    $stmt = $conn->query("SELECT COUNT(*) as count FROM trajet");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $total_routes = $result['count'] ?? 0;

    // Get reservations for current month
    $stmt = $conn->query("SELECT COUNT(*) as count FROM reservation WHERE MONTH(date_reservation) = MONTH(CURRENT_DATE()) AND YEAR(date_reservation) = YEAR(CURRENT_DATE())");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $reservations_this_month = $result['count'] ?? 0;
} catch (Exception $e) {
    // If there's an error, log it and continue with default values
    error_log("Error fetching dashboard statistics: " . $e->getMessage());
    $total_users = 0;
    $total_companies = 0;
    $total_routes = 0;
    $reservations_this_month = 0;
}


$nom = htmlspecialchars($_SESSION['user_nom'] ?? 'Administrateur');
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="theme-color" content="#2c3e50">
    <title>Tableau de bord Administrateur - TransInter</title>
    <!-- Load admin CSS first, then responsive CSS to ensure admin styles take precedence -->
    <link rel="stylesheet" href="../public/assets/css/admin.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="../public/assets/css/responsive.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="../public/assets/css/high-dpi.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="../public/assets/css/overflow-fix.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .stat-card-link {
            text-decoration: none;
            color: inherit;
            display: block;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            position: relative;
            z-index: 1;
        }
        
        .stat-card-link:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
        }
        
        .stat-card-link:focus {
            outline: 2px solid #3498db;
            outline-offset: 2px;
        }
        
        /* Ensure buttons are clickable */
        .stat-card-link, .stat-card {
            pointer-events: auto;
        }
        
        /* Fix potential z-index issues */
        .dashboard-stats {
            position: relative;
            z-index: 1;
        }
    </style>
</head>
<body>
    <div class="dashboard-wrapper">
        <?php include 'includes/navbar.php'; ?>
        
        <main class="dashboard-main">
        <div class="admin-container">
            <div class="admin-card">
                <div class="admin-card-header">
                    <h2><i class="fas fa-tachometer-alt"></i> Tableau de bord Administrateur</h2>
                </div>
                
                <div class="dashboard-stats">
                    <a href="/Projet_Transport_Interrubain/admin/users.php" class="stat-card-link">
                        <div class="stat-card">
                            <i class="fas fa-users text-primary"></i>
                            <h3><?php echo number_format($total_users); ?></h3>
                            <p>Utilisateurs actifs</p>
                        </div>
                    </a>
                    <a href="/Projet_Transport_Interrubain/admin/companies.php" class="stat-card-link">
                        <div class="stat-card">
                            <i class="fas fa-building text-success"></i>
                            <h3><?php echo number_format($total_companies); ?></h3>
                            <p>Compagnies partenaires</p>
                        </div>
                    </a>
                    <div class="stat-card">
                        <i class="fas fa-route text-warning"></i>
                        <h3><?php echo number_format($total_routes); ?></h3>
                        <p>Trajets disponibles</p>
                    </div>
                    <div class="stat-card">
                        <i class="fas fa-ticket-alt text-danger"></i>
                        <h3><?php echo number_format($reservations_this_month); ?></h3>
                        <p>Réservations ce mois</p>
                    </div>
                </div>

                <div class="quick-actions">
                    <a href="/Projet_Transport_Interrubain/admin/users.php" class="action-card" tabindex="0">
                        <i class="fas fa-user-plus"></i>
                        <h3>Ajouter un utilisateur</h3>
                        <p>Créer un nouvel agent ou administrateur</p>
                    </a>
                    <a href="/Projet_Transport_Interrubain/admin/companies.php" class="action-card" tabindex="0">
                        <i class="fas fa-building"></i>
                        <h3>Ajouter une compagnie</h3>
                        <p>Enregistrer une nouvelle compagnie partenaire</p>
                    </a>
                    <a href="/Projet_Transport_Interrubain/admin/users.php?tab=users" class="action-card" tabindex="0">
                        <i class="fas fa-list"></i>
                        <h3>Voir tous les utilisateurs</h3>
                        <p>Gérer les comptes existants</p>
                    </a>
                    <a href="/Projet_Transport_Interrubain/admin/companies.php" class="action-card" tabindex="0">
                        <i class="fas fa-clipboard-list"></i>
                        <h3>Voir toutes les compagnies</h3>
                        <p>Gérer les compagnies partenaires</p>
                    </a>
                </div>


            </div>
        </div>
    </main>
    </div>
    
    <script>
        // Ensure all stat card links are properly clickable
        document.addEventListener('DOMContentLoaded', function() {
            var statCardLinks = document.querySelectorAll('.stat-card-link');
            
            statCardLinks.forEach(function(link) {
                // Add click event listener to ensure navigation
                link.addEventListener('click', function(e) {
                    // Allow the default behavior (navigation)
                    // But also provide a fallback in case of issues
                    var href = this.getAttribute('href');
                    if (href && href !== '#') {
                        // If for some reason the default behavior is prevented, force navigation
                        if (e.defaultPrevented) {
                            window.location.href = href;
                        }
                    }
                });
                
                // Ensure the link is focusable
                link.setAttribute('tabindex', '0');
                
                // Add keyboard support
                link.addEventListener('keydown', function(e) {
                    if (e.key === 'Enter' || e.key === ' ') {
                        e.preventDefault();
                        this.click();
                    }
                });
            });
            
            // Handle quick action cards
            var actionCards = document.querySelectorAll('.action-card');
            actionCards.forEach(function(card) {
                // Add tabindex to make cards focusable
                card.setAttribute('tabindex', '0');
                
                card.addEventListener('click', function(e) {
                    var href = this.getAttribute('href');
                    if (href && href !== '#') {
                        window.location.href = href;
                    }
                });
                
                // Add keyboard support
                card.addEventListener('keydown', function(e) {
                    if (e.key === 'Enter' || e.key === ' ') {
                        e.preventDefault();
                        this.click();
                    }
                });
            });
        });
    </script>
</body>
</html>