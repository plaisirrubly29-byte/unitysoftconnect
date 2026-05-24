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

// Vérifier si l'utilisateur est bloqué
try {
    $stmt = $conn->prepare("SELECT statut FROM utilisateur WHERE id_utilisateur = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user && isset($user['statut']) && $user['statut'] == 0) {
        // User is blocked, destroy session and redirect to login
        session_destroy();
        header('Location: ../?error=blocked');
        exit;
    }
} catch (Exception $e) {
    // If there's an error checking the status, allow access for now
    // In a production environment, you might want to handle this differently
}

$message = '';
$message_type = '';

// Get company ID from agent
$agentCompany = null;
try {
    $stmt = $conn->prepare("SELECT u.*, c.id_compagnie, c.nom as company_name FROM utilisateur u LEFT JOIN compagnie c ON u.id_compagnie = c.id_compagnie WHERE u.id_utilisateur = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $agentCompany = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$agentCompany || empty($agentCompany['id_compagnie'])) {
        header('Location: agent_dashboard.php');
        exit;
    }
    
    $company_id = $agentCompany['id_compagnie'];
} catch (Exception $e) {
    header('Location: agent_dashboard.php');
    exit;
}

// Traitement du formulaire d'affectation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assign_bus'])) {
    $id_trajet = $_POST['id_trajet'];
    $id_vehicule = $_POST['id_vehicule'];
    
    if (empty($id_trajet) || empty($id_vehicule)) {
        $message = 'Veuillez sélectionner un trajet et un bus.';
        $message_type = 'error';
    } else {
        try {
            // Vérifier que le trajet appartient à la compagnie
            $stmt = $conn->prepare("SELECT COUNT(*) as count FROM trajet WHERE id_trajet = ? AND id_compagnie = ?");
            $stmt->execute([$id_trajet, $company_id]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($result['count'] == 0) {
                $message = 'Trajet non autorisé.';
                $message_type = 'error';
            } else {
                // Vérifier que le véhicule existe et appartient à la compagnie
                $stmt = $conn->prepare("SELECT COUNT(*) as count FROM vehicule WHERE id_vehicule = ? AND id_compagnie = ?");
                $stmt->execute([$id_vehicule, $company_id]);
                $result = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($result['count'] == 0) {
                    $message = 'Bus non trouvé ou non autorisé.';
                    $message_type = 'error';
                } else {
                    // Vérifier si l'affectation existe déjà
                    $stmt = $conn->prepare("SELECT id_affectation FROM affectation WHERE id_trajet = ? AND id_vehicule = ?");
                    $stmt->execute([$id_trajet, $id_vehicule]);
                    if ($stmt->fetch()) {
                        $message = 'Ce bus est déjà affecté à ce trajet.';
                        $message_type = 'error';
                    } else {
                        // Créer l'affectation
                        $stmt = $conn->prepare("INSERT INTO affectation (id_vehicule, id_trajet, date_affectation) VALUES (?, ?, CURDATE())");
                        $stmt->execute([$id_vehicule, $id_trajet]);
                        $message = 'Bus affecté au trajet avec succès.';
                        $message_type = 'success';
                        
                        // Créer les sièges pour ce véhicule si nécessaire
                        create_seats_for_vehicle($conn, $id_vehicule);
                    }
                }
            }
        } catch (Exception $e) {
            $message = 'Erreur lors de l\'affectation du bus : ' . $e->getMessage();
            $message_type = 'error';
        }
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove_bus'])) {
    // Retirer un bus d'un trajet
    $id_affectation = $_POST['id_affectation'];
    
    try {
        // Vérifier que l'affectation existe et appartient à la compagnie
        $stmt = $conn->prepare("SELECT a.id_affectation FROM affectation a 
                               JOIN trajet t ON a.id_trajet = t.id_trajet 
                               WHERE a.id_affectation = ? AND t.id_compagnie = ?");
        $stmt->execute([$id_affectation, $company_id]);
        
        if ($stmt->fetch()) {
            $stmt = $conn->prepare("DELETE FROM affectation WHERE id_affectation = ?");
            $stmt->execute([$id_affectation]);
            $message = 'Bus retiré du trajet avec succès.';
            $message_type = 'success';
        } else {
            $message = 'Affectation non trouvée ou non autorisée.';
            $message_type = 'error';
        }
    } catch (Exception $e) {
        $message = 'Erreur lors du retrait du bus : ' . $e->getMessage();
        $message_type = 'error';
    }
}

// Fonction pour créer les sièges pour un véhicule
function create_seats_for_vehicle($conn, $vehicle_id) {
    try {
        // Vérifier si les sièges existent déjà
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM poste_siege WHERE id_vehicule = ?");
        $stmt->execute([$vehicle_id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result['count'] == 0) {
            // Récupérer la capacité du véhicule
            $stmt = $conn->prepare("SELECT capacite FROM vehicule WHERE id_vehicule = ?");
            $stmt->execute([$vehicle_id]);
            $vehicle = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($vehicle) {
                // Créer les sièges
                for ($i = 1; $i <= $vehicle['capacite']; $i++) {
                    $stmt = $conn->prepare("INSERT INTO poste_siege (id_vehicule, numero_siege, statut) VALUES (?, ?, 'libre')");
                    $stmt->execute([$vehicle_id, $i]);
                }
            }
        }
    } catch (Exception $e) {
        // Silently handle errors in seat creation
    }
}

// Récupération des trajets de la compagnie avec information sur les bus assignés
$routes = [];
try {
    $stmt = $conn->prepare("SELECT t.id_trajet, t.ville_depart, t.ville_arrivee, t.prix, 
                           GROUP_CONCAT(CONCAT(v.immatriculation, ' (', v.type, ')') SEPARATOR ', ') as assigned_buses
                           FROM trajet t 
                           LEFT JOIN affectation a ON t.id_trajet = a.id_trajet
                           LEFT JOIN vehicule v ON a.id_vehicule = v.id_vehicule
                           WHERE t.id_compagnie = ? 
                           GROUP BY t.id_trajet 
                           ORDER BY t.ville_depart, t.ville_arrivee");
    $stmt->execute([$company_id]);
    $routes = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $message = 'Erreur lors de la récupération des trajets.';
    $message_type = 'error';
}

// Récupération des bus de la compagnie non affectés
$buses = [];
try {
    $stmt = $conn->prepare("SELECT id_vehicule, type, immatriculation, capacite FROM vehicule 
                           WHERE id_compagnie = ? 
                           AND id_vehicule NOT IN (SELECT id_vehicule FROM affectation WHERE id_vehicule IS NOT NULL)
                           ORDER BY immatriculation");
    $stmt->execute([$company_id]);
    $buses = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $message = 'Erreur lors de la récupération des bus.';
    $message_type = 'error';
}

// Récupération des affectations actives
$assignments = [];
try {
    $stmt = $conn->prepare("SELECT a.*, t.ville_depart, t.ville_arrivee, v.immatriculation, v.type 
                           FROM affectation a
                           JOIN trajet t ON a.id_trajet = t.id_trajet
                           JOIN vehicule v ON a.id_vehicule = v.id_vehicule
                           WHERE t.id_compagnie = ?
                           ORDER BY a.date_affectation DESC");
    $stmt->execute([$company_id]);
    $assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $message = 'Erreur lors de la récupération des affectations.';
    $message_type = 'error';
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
    <title>Affectation Bus-Trajet - <?php echo $nom; ?> - TransInter</title>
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
                <a href="/Projet_Transport_Interrubain/agent/assign_bus.php" class="active">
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
                        <h2><i class="fas fa-route"></i> Affectation Bus-Trajet</h2>
                    </div>
                    
                    <?php if ($message): ?>
                        <div class="alert alert-<?php echo $message_type; ?>">
                            <?php echo htmlspecialchars($message); ?>
                        </div>
                    <?php endif; ?>
                    
                    <div class="two-column-layout">
                        <!-- Left Column: Affecter un Bus à un Trajet -->
                        <div class="form-column">
                            <div class="admin-card">
                                <div class="admin-card-header">
                                    <h2><i class="fas fa-plus-circle"></i> Affecter un Bus à un Trajet</h2>
                                </div>
                                <form method="POST">
                                    <input type="hidden" name="assign_bus" value="1">
                                    <div class="form-group">
                                        <label for="id_trajet">Trajet :</label>
                                        <select id="id_trajet" name="id_trajet" class="form-control" required>
                                            <option value="">Sélectionnez un trajet</option>
                                            <?php foreach ($routes as $route): ?>
                                                <option value="<?php echo $route['id_trajet']; ?>">
                                                    <?php echo htmlspecialchars($route['ville_depart'] . ' → ' . $route['ville_arrivee'] . ' (' . number_format($route['prix'], 2) . ' HTG)'); ?>
                                                    <?php if (!empty($route['assigned_buses'])): ?>
                                                        - Bus: <?php echo htmlspecialchars($route['assigned_buses']); ?>
                                                    <?php endif; ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label for="id_vehicule">Bus :</label>
                                        <select id="id_vehicule" name="id_vehicule" class="form-control" required>
                                            <option value="">Sélectionnez un bus</option>
                                            <?php foreach ($buses as $bus): ?>
                                                <option value="<?php echo $bus['id_vehicule']; ?>">
                                                    <?php echo htmlspecialchars($bus['immatriculation'] . ' (' . $bus['type'] . ', ' . $bus['capacite'] . ' places)'); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-check"></i> Affecter le Bus
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                        
                        <!-- Right Column: Affectations Actives -->
                        <div class="list-column">
                            <div class="admin-card">
                                <div class="admin-card-header">
                                    <h2><i class="fas fa-list"></i> Affectations Actives</h2>
                                </div>
                                
                                <?php if (count($assignments) > 0): ?>
                                    <div class="table-responsive">
                                        <table>
                                            <thead>
                                                <tr>
                                                    <th>Trajet</th>
                                                    <th>Bus</th>
                                                    <th>Date d'Affectation</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($assignments as $assignment): ?>
                                                    <tr>
                                                        <td><?php echo htmlspecialchars($assignment['ville_depart'] . ' → ' . $assignment['ville_arrivee']); ?></td>
                                                        <td><?php echo htmlspecialchars($assignment['immatriculation'] . ' (' . $assignment['type'] . ')'); ?></td>
                                                        <td><?php echo htmlspecialchars($assignment['date_affectation']); ?></td>
                                                        <td>
                                                            <form method="POST" style="display: inline;" onsubmit="return confirm('Êtes-vous sûr de vouloir retirer ce bus de ce trajet ?')">
                                                                <input type="hidden" name="remove_bus" value="1">
                                                                <input type="hidden" name="id_affectation" value="<?php echo $assignment['id_affectation']; ?>">
                                                                <button type="submit" class="btn btn-danger btn-sm">
                                                                    <i class="fas fa-times"></i> Retirer
                                                                </button>
                                                            </form>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php else: ?>
                                    <p>Aucune affectation active.</p>
                                <?php endif; ?>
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
