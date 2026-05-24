<?php
session_start();

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: ../');
    exit;
}

require_once __DIR__ . '/../../app/config/Database.php';

// Initialiser la connexion à la base de données
$conn = getPDO();

// Récupérer les informations de l'utilisateur et de l'entreprise
$userCompany = null;
try {
    $stmt = $conn->prepare("SELECT u.*, c.nom as company_name FROM utilisateur u LEFT JOIN compagnie c ON u.id_compagnie = c.id_compagnie WHERE u.id_utilisateur = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $userCompany = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    // Handle error silently
}

$nom = htmlspecialchars($_SESSION['user_nom'] ?? 'Utilisateur');
$userRole = $_SESSION['user_role'] ?? '';

// Get company name if available
$companyName = '';
if ($userCompany && !empty($userCompany['company_name'])) {
    $companyName = htmlspecialchars($userCompany['company_name']);
}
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
</head>
<body>
    <div class="container">
        <div class="sidebar">
            <h2>Menu Utilisateur</h2>
            <ul>
                <li><a href="dashboard.php">Tableau de bord</a></li>
                <li><a href="search_trips.php">Rechercher un Trajet</a></li>
                <li><a href="make_reservation.php">Réserver un Voyage</a></li>
                <li><a href="my_reservations.php">Mes Réservations</a></li>
            </ul>
            
            <div style="margin-top: auto; padding: 20px; border-top: 1px solid #ddd;">
                <div style="color: #003366; margin-bottom: 10px;">
                    Bienvenue, <?php echo $nom; ?>
                </div>
                <a href="../logout.php" style="color:#d32f2f;text-decoration:none;font-weight:bold;">Déconnexion</a>
            </div>
        </div>
        
        <div class="main-content">
            <div class="dashboard-header">
                <h1>Tableau de bord Utilisateur</h1>
                <p>Recherchez, réservez et gérez vos voyages</p>
            </div>

            <div class="actions-grid">
                <div class="action-card">
                    <h3>Rechercher un Trajet</h3>
                    <p>Trouvez le trajet parfait pour votre voyage.</p>
                    <a href="search_trips.php" class="btn">Rechercher</a>
                </div>
                
                <div class="action-card">
                    <h3>Parcourir les Trajets</h3>
                    <p>Découvrez tous les trajets disponibles par compagnie.</p>
                    <a href="browse_trips.php" class="btn">Parcourir</a>
                </div>
                
                <div class="action-card">
                    <h3>Mes Réservations</h3>
                    <p>Consultez et gérez vos réservations actives.</p>
                    <a href="my_reservations.php" class="btn">Voir mes réservations</a>
                </div>
                
                <div class="action-card">
                    <h3>Réserver un Voyage</h3>
                    <p>Réservez un nouveau voyage en quelques clics.</p>
                    <a href="search_trips.php" class="btn">Réserver</a>
                </div>
                
                <div class="action-card">
                    <h3>Mon Profil</h3>
                    <p>Modifiez vos informations personnelles.</p>
                    <a href="#" class="btn">Modifier le profil</a>
                </div>
            </div>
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
