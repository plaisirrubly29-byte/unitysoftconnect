<?php
session_start();

// Vérifier si l'utilisateur est connecté en tant que secrétaire
if (!isset($_SESSION['user_id']) || 
    ($_SESSION['user_role'] !== 'secretaire' && $_SESSION['user_role'] !== 'secrétaire')) {
    header('Location: ../');
    exit;
}

require_once __DIR__ . '/../app/config/config.php';
require_once __DIR__ . '/../app/config/Database.php';

$conn = getPDO();

// Get secretary ID
$secretary_id = $_SESSION['user_id'];

// Récupérer les informations de l'utilisateur et de la compagnie
$agentCompany = null;
try {
    $stmt = $conn->prepare("SELECT u.*, c.id_compagnie, c.nom as company_name FROM utilisateur u LEFT JOIN compagnie c ON u.id_compagnie = c.id_compagnie WHERE u.id_utilisateur = ?");
    $stmt->execute([$secretary_id]);
    $agentCompany = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $error_message = 'Erreur lors de la récupération des informations de la compagnie : ' . $e->getMessage();
}

// Get company name if available
$companyName = htmlspecialchars($agentCompany['company_name'] ?? 'Compagnie');

// Récupération des statistiques de réservations du secrétaire
$reservation_stats = [];
$total_reservations = 0;
$recent_reservations = 0;
$today_reservations = 0;
$popular_routes = [];

try {
    // Total reservations made by this secretary
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM reservation WHERE id_secretaire = ?");
    $stmt->execute([$secretary_id]);
    $total_result = $stmt->fetch(PDO::FETCH_ASSOC);
    $total_reservations = $total_result['total'];
    
    // Recent reservations (last 30 days)
    $stmt = $conn->prepare("SELECT COUNT(*) as recent FROM reservation 
                           WHERE id_secretaire = ? AND date_reservation >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)");
    $stmt->execute([$secretary_id]);
    $recent_result = $stmt->fetch(PDO::FETCH_ASSOC);
    $recent_reservations = $recent_result['recent'];
    
    // Today's reservations
    $stmt = $conn->prepare("SELECT COUNT(*) as today FROM reservation 
                           WHERE id_secretaire = ? AND date_reservation = CURDATE()");
    $stmt->execute([$secretary_id]);
    $today_result = $stmt->fetch(PDO::FETCH_ASSOC);
    $today_reservations = $today_result['today'];
    
    // Reservations by date
    $stmt = $conn->prepare("SELECT date_reservation, COUNT(*) as count 
                           FROM reservation 
                           WHERE id_secretaire = ? 
                           GROUP BY date_reservation 
                           ORDER BY date_reservation DESC 
                           LIMIT 10");
    $stmt->execute([$secretary_id]);
    $reservation_stats = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Popular routes
    $stmt = $conn->prepare("SELECT t.ville_depart, t.ville_arrivee, COUNT(*) as count
                           FROM reservation r
                           JOIN trajet t ON r.id_trajet = t.id_trajet
                           WHERE r.id_secretaire = ?
                           GROUP BY t.ville_depart, t.ville_arrivee
                           ORDER BY count DESC
                           LIMIT 5");
    $stmt->execute([$secretary_id]);
    $popular_routes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (Exception $e) {
    $error_message = 'Erreur lors de la récupération des statistiques : ' . $e->getMessage();
}

$nom = htmlspecialchars($_SESSION['user_nom'] ?? 'Secrétaire');
$companyName = ''; // We'll get this from the database if needed
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="theme-color" content="#2c3e50">
    <title>Mes Statistiques - <?php echo $nom; ?> - TransInter</title>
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
                <?php 
                $dashboard_url = '/Projet_Transport_Interrubain/agent/agent_dashboard.php';
                if ($_SESSION['user_role'] === 'secretaire' || $_SESSION['user_role'] === 'secrétaire') {
                    $dashboard_url = '/Projet_Transport_Interrubain/agent/secretary_dashboard.php';
                }
                ?>
                <a href="<?php echo $dashboard_url; ?>">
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
                <a href="/Projet_Transport_Interrubain/agent/my_reports.php" class="active">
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
                        <h2><i class="fas fa-chart-bar"></i> Mes Statistiques de Réservation</h2>
                    </div>
                    
                    <?php if (isset($error_message)): ?>
                        <div class="alert alert-error">
                            <?php echo htmlspecialchars($error_message); ?>
                        </div>
                    <?php endif; ?>
                    
                    <div class="dashboard-stats">
                        <div class="stat-card">
                            <i class="fas fa-ticket-alt text-primary"></i>
                            <h3><?php echo $total_reservations; ?></h3>
                            <p>Réservations Totales</p>
                        </div>
                        
                        <div class="stat-card">
                            <i class="fas fa-calendar-alt text-success"></i>
                            <h3><?php echo $recent_reservations; ?></h3>
                            <p>Réservations (30 jours)</p>
                        </div>
                        
                        <div class="stat-card">
                            <i class="fas fa-clock text-warning"></i>
                            <h3><?php echo $today_reservations; ?></h3>
                            <p>Réservations (Aujourd'hui)</p>
                        </div>
                    </div>
                    
                    <div class="admin-card">
                        <div class="admin-card-header">
                            <h2><i class="fas fa-calendar-alt"></i> Réservations Récentes</h2>
                        </div>
                        <?php if (count($reservation_stats) > 0): ?>
                            <div class="table-responsive">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Nombre de Réservations</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($reservation_stats as $stats): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($stats['date_reservation']); ?></td>
                                                <td><?php echo htmlspecialchars($stats['count']); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <p>Vous n'avez pas encore effectué de réservations.</p>
                        <?php endif; ?>
                    </div>
                    
                    <div class="admin-card">
                        <div class="admin-card-header">
                            <h2><i class="fas fa-road"></i> Trajets Populaires</h2>
                        </div>
                        <?php if (count($popular_routes) > 0): ?>
                            <div class="table-responsive">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>Trajet</th>
                                            <th>Nombre de Réservations</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($popular_routes as $route): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($route['ville_depart'] . ' → ' . $route['ville_arrivee']); ?></td>
                                                <td><?php echo htmlspecialchars($route['count']); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <p>Aucune donnée disponible.</p>
                        <?php endif; ?>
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
