<?php
session_start();

// Vérifier si l'utilisateur est connecté et est admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: /Projet_Transport_Interrubain/');
    exit;
}

require_once __DIR__ . '/../app/config/config.php';
require_once __DIR__ . '/../app/config/Database.php';
require_once __DIR__ . '/../app/core/ActivityLogger.php';

// Initialiser la connexion à la base de données
$conn = getPDO();

// Variables pour les messages et données
$message = '';
$messageType = '';
$reportData = [];

// Get recent activities
$recentActivities = ActivityLogger::getRecentActivities(10);

// Récupération des données pour les rapports
try {
    // Nombre total d'utilisateurs
    $stmt = $conn->query("SELECT COUNT(*) as total FROM utilisateur");
    $totalUsers = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Nombre total de compagnies
    $stmt = $conn->query("SELECT COUNT(*) as total FROM compagnie");
    $totalCompanies = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Nombre total de réservations
    $stmt = $conn->query("SELECT COUNT(*) as total FROM reservation");
    $totalReservations = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Nombre total de véhicules
    $stmt = $conn->query("SELECT COUNT(*) as total FROM vehicule");
    $totalVehicles = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Réservations par statut
    $stmt = $conn->query("SELECT statut, COUNT(*) as count FROM planification GROUP BY statut");
    $reservationsByStatus = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Compagnies avec le plus de trajets
    $stmt = $conn->query("SELECT c.nom, COUNT(t.id_trajet) as trajet_count FROM compagnie c LEFT JOIN trajet t ON c.id_compagnie = t.id_compagnie GROUP BY c.id_compagnie ORDER BY trajet_count DESC LIMIT 5");
    $topCompanies = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Données pour le rapport
    $reportData = [
        'totalUsers' => $totalUsers,
        'totalCompanies' => $totalCompanies,
        'totalReservations' => $totalReservations,
        'totalVehicles' => $totalVehicles,
        'reservationsByStatus' => $reservationsByStatus,
        'topCompanies' => $topCompanies
    ];
} catch (Exception $e) {
    $message = 'Erreur lors de la récupération des données : ' . $e->getMessage();
    $messageType = 'error';
}

$nom = htmlspecialchars($_SESSION['user_nom'] ?? 'Administrateur');

// Check if automatic redirection is requested
$autoRedirect = isset($_GET['auto_redirect']) ? $_GET['auto_redirect'] : '';

// If auto_redirect parameter is set, redirect to the appropriate page
if ($autoRedirect === 'users') {
    header('Location: /Projet_Transport_Interrubain/admin/users.php');
    exit;
} elseif ($autoRedirect === 'companies') {
    header('Location: /Projet_Transport_Interrubain/admin/companies.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rapports - Admin TransInter</title>
    <!-- Load admin CSS first, then responsive CSS to ensure admin styles take precedence -->
    <link rel="stylesheet" href="/Projet_Transport_Interrubain/public/assets/css/admin.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="/Projet_Transport_Interrubain/public/assets/css/responsive.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="/Projet_Transport_Interrubain/public/assets/css/high-dpi.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="/Projet_Transport_Interrubain/public/assets/css/overflow-fix.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .recent-activities-list {
            max-height: 400px;
            overflow-y: auto;
            padding: 15px 0;
        }
        
        .activity-item {
            padding: 12px 15px;
            border-left: 3px solid #3498db;
            margin-bottom: 10px;
            background-color: #f8f9fa;
            border-radius: 4px;
            transition: all 0.3s ease;
        }
        
        .activity-item:hover {
            background-color: #e9ecef;
            transform: translateX(5px);
        }
        
        .activity-content {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }
        
        .activity-description {
            margin: 0;
            color: #333;
            font-size: 0.95rem;
            line-height: 1.4;
        }
        
        .activity-time {
            color: #6c757d;
            font-size: 0.85rem;
        }
        
        .no-activity {
            text-align: center;
            color: #6c757d;
            font-style: italic;
            padding: 30px;
        }
        
        /* Scrollbar styling */
        .recent-activities-list::-webkit-scrollbar {
            width: 6px;
        }
        
        .recent-activities-list::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 3px;
        }
        
        .recent-activities-list::-webkit-scrollbar-thumb {
            background: #c1c1c1;
            border-radius: 3px;
        }
        
        .recent-activities-list::-webkit-scrollbar-thumb:hover {
            background: #a8a8a8;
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
                    <h2><i class="fas fa-chart-bar"></i> Rapports et Statistiques</h2>
                </div>
                
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $messageType; ?>">
                        <?php echo $message; ?>
                    </div>
                <?php endif; ?>
                
                <div class="stats-grid">
                    <div class="stat-card" onclick="redirectTo('users')">
                        <div class="stat-number"><?php echo $reportData['totalUsers'] ?? 0; ?></div>
                        <div class="stat-label">Utilisateurs</div>
                    </div>
                    
                    <div class="stat-card" onclick="redirectTo('companies')">
                        <div class="stat-number"><?php echo $reportData['totalCompanies'] ?? 0; ?></div>
                        <div class="stat-label">Compagnies</div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $reportData['totalReservations'] ?? 0; ?></div>
                        <div class="stat-label">Réservations</div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $reportData['totalVehicles'] ?? 0; ?></div>
                        <div class="stat-label">Véhicules</div>
                    </div>
                </div>
                
                <!-- Recent Activity Section -->
                <div class="admin-card">
                    <div class="admin-card-header">
                        <h3><i class="fas fa-history"></i> Activité récente</h3>
                    </div>
                    <?php if (!empty($recentActivities)): ?>
                        <div class="recent-activities-list">
                            <?php foreach ($recentActivities as $activity): ?>
                                <div class="activity-item">
                                    <div class="activity-content">
                                        <p class="activity-description"><?php echo htmlspecialchars($activity['description']); ?></p>
                                        <small class="activity-time"><?php echo ActivityLogger::getTimeAgo($activity['timestamp']); ?></small>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="no-activity">Aucune activité récente.</p>
                    <?php endif; ?>
                </div>
                
                <div class="admin-card">
                    <h3>Répartition des Réservations par Statut</h3>
                    <?php if (!empty($reportData['reservationsByStatus'])): ?>
                        <div class="table-responsive">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Statut</th>
                                        <th>Nombre</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($reportData['reservationsByStatus'] as $status): ?>
                                        <tr>
                                            <td><?php 
                                                switch($status['statut']) {
                                                    case 'prévu': echo 'Prévu'; break;
                                                    case 'annulé': echo 'Annulé'; break;
                                                    case 'terminé': echo 'Terminé'; break;
                                                    default: echo $status['statut'];
                                                }
                                            ?></td>
                                            <td><?php echo $status['count']; ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p>Aucune donnée de réservation disponible.</p>
                    <?php endif; ?>
                </div>
                
                <div class="admin-card">
                    <h3>Top 5 des Compagnies par Nombre de Trajets</h3>
                    <?php if (!empty($reportData['topCompanies'])): ?>
                        <div class="table-responsive">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Compagnie</th>
                                        <th>Nombre de Trajets</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($reportData['topCompanies'] as $company): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($company['nom']); ?></td>
                                            <td><?php echo $company['trajet_count']; ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p>Aucune donnée de compagnie disponible.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>
    </div>
    
    <script>
        // Function to redirect to the specified page
        function redirectTo(page) {
            if (page === 'users') {
                window.location.href = '/Projet_Transport_Interrubain/admin/users.php';
            } else if (page === 'companies') {
                window.location.href = '/Projet_Transport_Interrubain/admin/companies.php';
            }
        }
        
        // Check if we should auto-redirect after a delay
        document.addEventListener('DOMContentLoaded', function() {
            const urlParams = new URLSearchParams(window.location.search);
            const autoRedirect = urlParams.get('auto_redirect');
            
            if (autoRedirect) {
                // Set a small delay before redirecting to show the user what's happening
                setTimeout(function() {
                    if (autoRedirect === 'users') {
                        window.location.href = '/Projet_Transport_Interrubain/admin/users.php';
                    } else if (autoRedirect === 'companies') {
                        window.location.href = '/Projet_Transport_Interrubain/admin/companies.php';
                    }
                }, 2000); // 2 second delay
            }
        });
    </script>
</body>
</html>
