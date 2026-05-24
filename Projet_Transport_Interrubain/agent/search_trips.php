<?php
session_start();

// Vérifier si l'utilisateur est connecté en tant qu'agent ou secrétaire
if (!isset($_SESSION['user_id']) || 
    ($_SESSION['user_role'] !== 'agent' && $_SESSION['user_role'] !== 'secretaire' && $_SESSION['user_role'] !== 'secrétaire')) {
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

// Fetch available cities for dropdowns
$available_cities = [];
try {
    $stmt = $conn->prepare("SELECT DISTINCT ville_depart FROM trajet WHERE id_compagnie = ? UNION SELECT DISTINCT ville_arrivee FROM trajet WHERE id_compagnie = ? ORDER BY ville_depart");
    $stmt->execute([$company_id, $company_id]);
    $available_cities = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (Exception $e) {
    $error_message = 'Erreur lors de la récupération des villes : ' . $e->getMessage();
}

// Handle search requests
$search_results = [];
$departure_city = '';
$arrival_city = '';
$search_date = '';

if (isset($_POST['search_trips'])) {
    $departure_city = trim($_POST['departure_city']);
    $arrival_city = trim($_POST['arrival_city']);
    $search_date = trim($_POST['search_date']);
    
    // Validate input
    if (empty($departure_city) || empty($arrival_city)) {
        $error_message = "Veuillez sélectionner une ville de départ et une ville d'arrivée.";
    } elseif (!preg_match('/^[a-zA-ZàáâãäåçèéêëìíîïðòóôõöùúûüýÿÀÁÂÃÄÅÇÈÉÊËÌÍÎÏÐÒÓÔÕÖÙÚÛÜÝŸ\s-]+$/', $departure_city)) {
        $error_message = "La ville de départ ne doit contenir que des lettres, espaces, tirets et accents.";
    } elseif (!preg_match('/^[a-zA-ZàáâãäåçèéêëìíîïðòóôõöùúûüýÿÀÁÂÃÄÅÇÈÉÊËÌÍÎÏÐÒÓÔÕÖÙÚÛÜÝŸ\s-]+$/', $arrival_city)) {
        $error_message = "La ville d'arrivée ne doit contenir que des lettres, espaces, tirets et accents.";
    } elseif (!empty($search_date) && strtotime($search_date) === false) {
        $error_message = "Format de date invalide.";
    } elseif (!empty($search_date) && $search_date < date('Y-m-d')) {
        $error_message = "La date ne peut pas être antérieure à aujourd'hui.";
    } else {
        try {
            // Search for available trips for the agent's company
            $sql = "SELECT t.*, c.nom as compagnie_nom, v.type as bus_type, v.immatriculation,
                       h.heure_depart, h.heure_arrivee, h.date,
                       COUNT(ps.id_siege) as sieges_disponibles
                    FROM trajet t
                    JOIN compagnie c ON t.id_compagnie = c.id_compagnie
                    JOIN horaire h ON t.id_trajet = h.id_trajet
                    JOIN affectation a ON t.id_trajet = a.id_trajet
                    JOIN vehicule v ON a.id_vehicule = v.id_vehicule
                    LEFT JOIN poste_siege ps ON v.id_vehicule = ps.id_vehic AND ps.statut = 'libre'
                    WHERE t.id_compagnie = ? AND t.ville_depart LIKE ? AND t.ville_arrivee LIKE ?";
                
            $params = [$company_id, "%$departure_city%", "%$arrival_city%"];
            
            if (!empty($search_date)) {
                $sql .= " AND h.date = ?";
                $params[] = $search_date;
            }
            
            $sql .= " GROUP BY t.id_trajet, h.id_horaire
                      ORDER BY h.date, h.heure_depart";
            
            $stmt = $conn->prepare($sql);
            $stmt->execute($params);
            $search_results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            $error_message = "Erreur lors de la recherche des trajets : " . $e->getMessage();
        }
    }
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
    <title>Rechercher des Trajets - <?php echo $nom; ?> - TransInter</title>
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
                <a href="/Projet_Transport_Interrubain/agent/search_trips.php" class="active">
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
                        <h2><i class="fas fa-search"></i> Rechercher des Trajets</h2>
                    </div>
                    
                    <?php if (isset($error_message)): ?>
                        <div class="alert alert-error">
                            <?php echo htmlspecialchars($error_message); ?>
                        </div>
                    <?php endif; ?>

                    <div class="admin-card">
                        <div class="admin-card-header">
                            <h3><i class="fas fa-filter"></i> Critères de Recherche</h3>
                        </div>
                        <div class="admin-card-body">
                            <form method="POST">
                                <div class="form-group">
                                    <label for="departure_city">Ville de départ :</label>
                                    <select id="departure_city" name="departure_city" required>
                                        <option value="">Sélectionnez une ville</option>
                                        <?php foreach ($available_cities as $city): ?>
                                            <option value="<?php echo htmlspecialchars($city); ?>" <?php echo ($departure_city === $city) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($city); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label for="arrival_city">Ville d'arrivée :</label>
                                    <select id="arrival_city" name="arrival_city" required>
                                        <option value="">Sélectionnez une ville</option>
                                        <?php foreach ($available_cities as $city): ?>
                                            <option value="<?php echo htmlspecialchars($city); ?>" <?php echo ($arrival_city === $city) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($city); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label for="search_date">Date (optionnel) :</label>
                                    <input type="date" id="search_date" name="search_date" value="<?php echo htmlspecialchars($search_date); ?>">
                                </div>

                                <div class="form-actions">
                                    <!-- Bouton rechercher retiré comme demandé -->
                                </div>
                            </form>
                        </div>
                    </div>

                    <?php if (isset($_POST['search_trips'])): ?>
                        <div class="admin-card">
                            <div class="admin-card-header">
                                <h3><i class="fas fa-list"></i> Résultats de la Recherche</h3>
                            </div>
                            <div class="admin-card-body">
                                <?php if (count($search_results) > 0): ?>
                                    <div class="table-responsive">
                                        <table>
                                            <thead>
                                                <tr>
                                                    <th>Trajet</th>
                                                    <th>Compagnie</th>
                                                    <th>Date</th>
                                                    <th>Départ</th>
                                                    <th>Arrivée</th>
                                                    <th>Places Dispo</th>
                                                    <th>Prix</th>
                                                    <th>Bus</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($search_results as $trip): ?>
                                                    <tr>
                                                        <td data-label="Trajet">
                                                            <strong><?php echo htmlspecialchars($trip['ville_depart'] . ' → ' . $trip['ville_arrivee']); ?></strong>
                                                        </td>
                                                        <td data-label="Compagnie"><?php echo htmlspecialchars($trip['compagnie_nom']); ?></td>
                                                        <td data-label="Date"><?php echo htmlspecialchars($trip['date']); ?></td>
                                                        <td data-label="Départ"><?php echo htmlspecialchars($trip['heure_depart']); ?></td>
                                                        <td data-label="Arrivée"><?php echo htmlspecialchars($trip['heure_arrivee']); ?></td>
                                                        <td data-label="Places Dispo" class="<?php echo ($trip['sieges_disponibles'] > 0) ? 'text-success' : 'text-danger'; ?>">
                                                            <?php echo htmlspecialchars($trip['sieges_disponibles']); ?>
                                                        </td>
                                                        <td data-label="Prix"><?php echo number_format($trip['prix'], 2); ?> HTG</td>
                                                        <td data-label="Bus"><?php echo htmlspecialchars($trip['bus_type'] . ' (' . $trip['immatriculation'] . ')'); ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php else: ?>
                                    <p>Aucun trajet trouvé avec ces critères.</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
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
