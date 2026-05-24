<?php
session_start();

// Vérifier si l'utilisateur est connecté en tant que secrétaire uniquement
// Accept both 'secretaire' and 'secrétaire' for backward compatibility
if (!isset($_SESSION['user_id']) || 
    ($_SESSION['user_role'] !== 'secretaire' && $_SESSION['user_role'] !== 'secrétaire')) {
    header('Location: ../');
    exit;
}

require_once __DIR__ . '/../app/config/config.php';
require_once __DIR__ . '/../app/config/Database.php';

// Initialiser la connexion à la base de données
$conn = getPDO();

// Récupérer les informations de l'agent et de l'entreprise
$agentCompany = null;
try {
    $stmt = $conn->prepare("SELECT u.*, c.id_compagnie, c.nom as company_name FROM utilisateur u LEFT JOIN compagnie c ON u.id_compagnie = c.id_compagnie WHERE u.id_utilisateur = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $agentCompany = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    // Handle error silently
}

$nom = htmlspecialchars($_SESSION['user_nom'] ?? 'Agent');

// Get company name if available
$companyName = '';
if ($agentCompany && !empty($agentCompany['company_name'])) {
    $companyName = htmlspecialchars($agentCompany['company_name']);
}

// For secretary, get some quick stats
$reservation_count = 0;
if ($_SESSION['user_role'] === 'secretaire' || $_SESSION['user_role'] === 'secrétaire') {
    try {
        $stmt = $conn->prepare("SELECT COUNT(*) as total FROM reservation WHERE id_secretaire = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $reservation_count = $result['total'];
    } catch (Exception $e) {
        // Silently ignore
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="theme-color" content="#2c3e50">
    <title>Tableau de bord Secrétaire - <?php echo $nom; ?> - TransInter</title>
    <link rel="stylesheet" href="/Projet_Transport_Interrubain/public/assets/css/admin.css">
    <link rel="stylesheet" href="/Projet_Transport_Interrubain/public/assets/css/responsive.css">
    <link rel="stylesheet" href="/Projet_Transport_Interrubain/public/assets/css/high-dpi.css">
    <link rel="stylesheet" href="/Projet_Transport_Interrubain/public/assets/css/overflow-fix.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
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
                <a href="/Projet_Transport_Interrubain/agent/secretary_dashboard.php">
                    <i class="fas fa-home"></i>
                    <span>Accueil</span>
                </a>
                <a href="/Projet_Transport_Interrubain/agent/search_trips.php">
                    <i class="fas fa-search"></i>
                    <span>Rechercher des Trajets</span>
                </a>
                <a href="/Projet_Transport_Interrubain/agent/manage_reservations.php">
                    <i class="fas fa-ticket-alt"></i>
                    <span>Gestion des Réservations</span>
                </a>
                <a href="/Projet_Transport_Interrubain/agent/my_reports.php">
                    <i class="fas fa-chart-bar"></i>
                    <span>Mes Statistiques</span>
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
                        <h2><i class="fas fa-tachometer-alt"></i> Tableau de bord Secrétaire</h2>
                    </div>
                    
                    <div class="dashboard-stats">
                        <div class="stat-card">
                            <i class="fas fa-ticket-alt text-primary"></i>
                            <h3><?php echo $reservation_count; ?></h3>
                            <p>Réservations effectuées</p>
                        </div>
                    </div>
                    
                    <div class="quick-actions">
                        <a href="/Projet_Transport_Interrubain/agent/manage_reservations.php" class="action-card">
                            <i class="fas fa-ticket-alt"></i>
                            <h3>Gestion des Réservations</h3>
                            <p>Consultez et gérez toutes les réservations</p>
                        </a>
                        
                        <a href="/Projet_Transport_Interrubain/agent/search_trips.php" class="action-card">
                            <i class="fas fa-search"></i>
                            <h3>Rechercher des Trajets</h3>
                            <p>Recherchez les trajets disponibles pour les passagers</p>
                        </a>
                        
                        <a href="/Projet_Transport_Interrubain/agent/my_reports.php" class="action-card">
                            <i class="fas fa-chart-bar"></i>
                            <h3>Mes Statistiques</h3>
                            <p>Consultez vos statistiques de réservation</p>
                        </a>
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
            
            // Handle browser back/forward navigation to prevent automatic logout
            window.addEventListener('pageshow', function(event) {
                // If the page is loaded from cache (back/forward navigation)
                if (event.persisted) {
                    // Refresh the page to ensure correct session state
                    window.location.reload();
                }
            });
        });
    </script>
</body>
</html>
