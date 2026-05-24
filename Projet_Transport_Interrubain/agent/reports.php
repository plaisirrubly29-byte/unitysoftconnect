<?php
session_start();

// Vérifier si l'utilisateur est connecté en tant qu'agent ou secrétaire
if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] !== 'agent' && $_SESSION['user_role'] !== 'secretaire' && $_SESSION['user_role'] !== 'secrétaire')) {
    header('Location: ../');
    exit;
}

require_once __DIR__ . '/../app/config/config.php';
require_once __DIR__ . '/../app/config/Database.php';

$conn = getPDO();

// Get company ID for the agent
$agentCompany = null;
try {
    $stmt = $conn->prepare("SELECT u.*, c.id_compagnie, c.nom as company_name FROM utilisateur u LEFT JOIN compagnie c ON u.id_compagnie = c.id_compagnie WHERE u.id_utilisateur = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $agentCompany = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$agentCompany || empty($agentCompany['id_compagnie'])) {
        header('Location: /Projet_Transport_Interrubain/agent/agent_dashboard.php');
        exit;
    }
    
    $company_id = $agentCompany['id_compagnie'];
} catch (Exception $e) {
    header('Location: /Projet_Transport_Interrubain/agent/agent_dashboard.php');
    exit;
}

// Récupérer les statistiques de réservations pour la compagnie
$reservation_stats = [];
try {
    // Total des réservations pour la compagnie
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM reservation r 
                           JOIN trajet t ON r.id_trajet = t.id_trajet 
                           WHERE t.id_compagnie = ?");
    $stmt->execute([$company_id]);
    $reservation_stats['total'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Réservations par secrétaire
    $stmt = $conn->prepare("SELECT u.nom as secretaire, COUNT(r.id_reservation) as reservations
                           FROM reservation r
                           JOIN trajet t ON r.id_trajet = t.id_trajet
                           LEFT JOIN utilisateur u ON r.id_secretaire = u.id_utilisateur
                           WHERE t.id_compagnie = ?
                           GROUP BY r.id_secretaire, u.nom
                           ORDER BY reservations DESC");
    $stmt->execute([$company_id]);
    $reservation_stats['by_secretary'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Réservations par trajet
    $stmt = $conn->prepare("SELECT CONCAT(t.ville_depart, ' → ', t.ville_arrivee) as trajet, COUNT(r.id_reservation) as reservations
                           FROM reservation r
                           JOIN trajet t ON r.id_trajet = t.id_trajet
                           WHERE t.id_compagnie = ?
                           GROUP BY t.id_trajet, t.ville_depart, t.ville_arrivee
                           ORDER BY reservations DESC");
    $stmt->execute([$company_id]);
    $reservation_stats['by_route'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Réservations par date (30 derniers jours)
    $stmt = $conn->prepare("SELECT DATE(r.date_reservation) as date, COUNT(r.id_reservation) as reservations
                           FROM reservation r
                           JOIN trajet t ON r.id_trajet = t.id_trajet
                           WHERE t.id_compagnie = ? AND r.date_reservation >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
                           GROUP BY DATE(r.date_reservation)
                           ORDER BY r.date_reservation DESC");
    $stmt->execute([$company_id]);
    $reservation_stats['by_date'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (Exception $e) {
    $error_message = 'Erreur lors de la récupération des statistiques : ' . $e->getMessage();
}

$nom = htmlspecialchars($_SESSION['user_nom'] ?? 'Agent');
$companyName = htmlspecialchars($agentCompany['company_name'] ?? 'Compagnie');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="theme-color" content="#2c3e50">
    <title>Rapports - <?php echo $nom; ?> - TransInter</title>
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
                <a href="/Projet_Transport_Interrubain/agent/reports.php" class="active">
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
                        <h2><i class="fas fa-chart-bar"></i> Rapports de Réservations</h2>
                    </div>
                    
                    <?php if (isset($error_message)): ?>
                        <div class="alert alert-error">
                            <?php echo htmlspecialchars($error_message); ?>
                        </div>
                    <?php endif; ?>
                    
                    <div class="dashboard-stats">
                        <div class="stat-card">
                            <i class="fas fa-ticket-alt text-primary"></i>
                            <h3><?php echo $reservation_stats['total'] ?? 0; ?></h3>
                            <p>Réservations totales</p>
                        </div>
                    </div>
                    
                    <div class="admin-card">
                        <div class="admin-card-header">
                            <h2><i class="fas fa-users"></i> Réservations par Secrétaire</h2>
                        </div>
                        <?php if (!empty($reservation_stats['by_secretary'])): ?>
                            <div class="table-responsive">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>Secrétaire</th>
                                            <th>Nombre de Réservations</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($reservation_stats['by_secretary'] as $stat): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($stat['secretaire'] ?? 'Non spécifié'); ?></td>
                                                <td><?php echo htmlspecialchars($stat['reservations']); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <p>Aucune réservation enregistrée par les secrétaires.</p>
                        <?php endif; ?>
                    </div>
                    
                    <div class="admin-card">
                        <div class="admin-card-header">
                            <h2><i class="fas fa-road"></i> Réservations par Trajet</h2>
                        </div>
                        <?php if (!empty($reservation_stats['by_route'])): ?>
                            <div class="table-responsive">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>Trajet</th>
                                            <th>Nombre de Réservations</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($reservation_stats['by_route'] as $stat): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($stat['trajet']); ?></td>
                                                <td><?php echo htmlspecialchars($stat['reservations']); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <p>Aucune réservation enregistrée par trajet.</p>
                        <?php endif; ?>
                    </div>
                    
                    <div class="admin-card">
                        <div class="admin-card-header">
                            <h2><i class="fas fa-calendar-alt"></i> Réservations des 30 Derniers Jours</h2>
                        </div>
                        <?php if (!empty($reservation_stats['by_date'])): ?>
                            <div class="table-responsive">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Nombre de Réservations</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($reservation_stats['by_date'] as $stat): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($stat['date']); ?></td>
                                                <td><?php echo htmlspecialchars($stat['reservations']); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <p>Aucune réservation enregistrée dans les 30 derniers jours.</p>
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
