<?php
session_start();

// Vérifier si l'utilisateur est connecté en tant que compagnie
// More permissive check for company users
if (!isset($_SESSION['user_id']) || 
    (!isset($_SESSION['user_role']) || 
     ($_SESSION['user_role'] !== 'compagnie' && 
      $_SESSION['user_role'] !== 'admin'))) {
    // Rediriger vers la page de connexion si l'utilisateur n'est pas une compagnie
    header('Location: ../login_compagnie.php');
    exit;
}

require_once __DIR__ . '/../app/config/Database.php';

// Initialiser la connexion à la base de données
$conn = getPDO();

// Récupérer les informations de la compagnie
try {
    $stmt = $conn->prepare("SELECT * FROM compagnie WHERE id_compagnie = ?");
    $stmt->execute([$_SESSION['company_id'] ?? $_SESSION['user_id']]);
    $company = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $error_message = 'Erreur lors de la récupération des informations de la compagnie.';
}

// Compter les véhicules de la compagnie
try {
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM vehicule v 
                           WHERE v.id_compagnie = ?");
    $stmt->execute([$company['id_compagnie'] ?? 0]);
    $vehicle_count = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
} catch (Exception $e) {
    $vehicle_count = 0;
}

// Compter les trajets de la compagnie
try {
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM trajet WHERE id_compagnie = ?");
    $stmt->execute([$company['id_compagnie'] ?? 0]);
    $route_count = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
} catch (Exception $e) {
    $route_count = 0;
}

// Compter les réservations faites par les secrétaires de la compagnie
try {
    $stmt = $conn->prepare("SELECT COUNT(*) as total 
                           FROM reservation r
                           JOIN trajet t ON r.id_trajet = t.id_trajet
                           JOIN utilisateur s ON r.id_secretaire = s.id_utilisateur
                           WHERE t.id_compagnie = ? AND s.rôle = 'secrétaire'");
    $stmt->execute([$company['id_compagnie'] ?? 0]);
    $secretary_reservation_count = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
} catch (Exception $e) {
    $secretary_reservation_count = 0;
}

// Compter les agents en attente de validation
$pending_agents_count = 0;
try {
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM utilisateur 
                           WHERE statut = 'en_attente' AND rôle = 'agent' 
                           AND id_compagnie = ?");
    $stmt->execute([$company['id_compagnie'] ?? 0]);
    $pending_agents_count = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
} catch (Exception $e) {
    // Continue even if we can't fetch pending agents count
}

$nom = htmlspecialchars($_SESSION['user_nom'] ?? 'Compagnie');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="theme-color" content="#2c3e50">
    <title>Tableau de bord - <?php echo $nom; ?> - TransInter</title>
    <link rel="stylesheet" href="/Projet_Transport_Interrubain/public/assets/css/responsive.css">
    <link rel="stylesheet" href="/Projet_Transport_Interrubain/public/assets/css/high-dpi.css">
    <link rel="stylesheet" href="/Projet_Transport_Interrubain/public/assets/css/overflow-fix.css">
</head>
<body>
    <div class="top-bar">
        <div class="logo">
            <?php if (isset($company) && !empty($company['nom'])): ?>
                <h2 style="color: #003366; margin: 0;"><?php echo htmlspecialchars($company['nom']); ?></h2>
            <?php else: ?>
                <img src="../app/core/Images/logo1.png" alt="TransInter">
            <?php endif; ?>
        </div>
        <div class="welcome">
            Bienvenue, <?php echo $nom; ?>!
        </div>
        <div>
            <a href="buses.php" class="nav-link">Gestion des Bus</a>
            <a href="routes.php" class="nav-link">Planification des Trajets</a>
            <a href="validate_agents.php" class="nav-link">
                Validation Agents
                <?php if ($pending_agents_count > 0): ?>
                    <span style="background-color: #dc3545; color: white; border-radius: 50%; padding: 2px 6px; font-size: 12px; margin-left: 5px;">
                        <?php echo $pending_agents_count; ?>
                    </span>
                <?php endif; ?>
            </a>
            <a href="../logout.php" class="nav-link">Déconnexion</a>
        </div>
    </div>

    <div class="container">
        <div class="dashboard-header">
            <h1>Tableau de bord Compagnie</h1>
            <p>Gérez vos trajets, véhicules et réservations</p>
        </div>

        <?php if (isset($error_message)): ?>
            <div style="background: #f8d7da; color: #721c24; padding: 15px; border-radius: 4px; margin-bottom: 20px;">
                <?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>

        <?php if (isset($company)): ?>
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-number"><?php echo $vehicle_count; ?></div>
                    <div class="stat-label">Bus</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-number"><?php echo $route_count; ?></div>
                    <div class="stat-label">Trajets</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-number"><?php echo $secretary_reservation_count; ?></div>
                    <div class="stat-label">Réservations (Secrétaires)</div>
                </div>
            </div>

            <div class="actions-grid">
                <div class="action-card">
                    <h3>Gestion des Bus</h3>
                    <p>Ajoutez, modifiez ou supprimez des bus.</p>
                    <a href="buses.php" class="btn">Gérer les Bus</a>
                </div>
                
                <div class="action-card">
                    <h3>Gestion des Trajets</h3>
                    <p>Configurez les trajets de votre compagnie.</p>
                    <a href="routes.php" class="btn">Gérer les Trajets</a>
                </div>
                
                <div class="action-card">
                    <h3>Gestion des Horaires</h3>
                    <p>Planifiez les horaires de vos trajets.</p>
                    <a href="schedules.php" class="btn">Gérer les Horaires</a>
                </div>
                
                <div class="action-card">
                    <h3>Gestion du Personnel</h3>
                    <p>Gérez les employés de votre compagnie.</p>
                    <a href="manage_staff.php" class="btn">Gérer le Personnel</a>
                </div>
                
                <div class="action-card">
                    <h3>Affectation Chauffeurs</h3>
                    <p>Affectez des chauffeurs à vos bus.</p>
                    <a href="assign_driver.php" class="btn">Affecter Chauffeurs</a>
                </div>
                
                <div class="action-card">
                    <h3>Affectation Bus-Trajet</h3>
                    <p>Affectez des bus à vos trajets.</p>
                    <a href="assign_bus.php" class="btn">Affecter Bus</a>
                </div>
                
                <div class="action-card">
                    <h3>Rapports Secrétaires</h3>
                    <p>Consultez les statistiques de réservation par secrétaire.</p>
                    <a href="secretary_reports.php" class="btn">Voir Rapports</a>
                </div>
                
                <div class="action-card">
                    <h3>Profil</h3>
                    <p>Modifiez les informations de votre compagnie.</p>
                    <a href="#" class="btn">Modifier le profil</a>
                </div>
                
                <div class="action-card">
                    <h3>Validation des Agents</h3>
                    <p>Validez ou refusez les agents en attente.</p>
                    <a href="validate_agents.php" class="btn">Valider les Agents</a>
                </div>
                
                <div class="action-card">
                    <h3>Demandes d'Inscription</h3>
                    <p>Consultez les demandes d'inscription de nouvelles compagnies.</p>
                    <a href="company_registration_requests.php" class="btn">Voir les Demandes</a>
                </div>
            </div>
        <?php endif; ?>
    </div>
    
    <div class="section-indicator">
        <div class="indicator-content">
            Interface Compagnie - <?php echo $nom; ?>
        </div>
    </div>
    
    <script>
        // Handle browser back/forward navigation to prevent automatic logout
        window.addEventListener('pageshow', function(event) {
            // If the page is loaded from cache (back/forward navigation)
            if (event.persisted) {
                // Refresh the page to ensure correct session state
                window.location.reload();
            }
        });
    </script>
</body>
</html>
