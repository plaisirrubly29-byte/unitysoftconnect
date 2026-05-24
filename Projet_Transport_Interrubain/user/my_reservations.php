<?php
session_start();

// Vérifier si l'utilisateur est connecté en tant que passager
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'passager') {
    header('Location: ../');
    exit;
}

require_once __DIR__ . '/../../app/config/Database.php';

// Initialiser la connexion à la base de données
$conn = getPDO();

// Récupérer les informations de l'utilisateur
$user = null;
try {
    $stmt = $conn->prepare("SELECT * FROM utilisateur WHERE id_utilisateur = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    // Handle error silently
}

$nom = htmlspecialchars($_SESSION['user_nom'] ?? 'Passager');

// Fetch user's reservations
$reservations = [];
try {
    $stmt = $conn->prepare("SELECT r.*, t.ville_depart, t.ville_arrivee, t.prix, c.nom as compagnie_nom,
                           h.heure_depart, h.heure_arrivee, h.date,
                           v.immatriculation, v.type as bus_type,
                           ps.numero_siege
                           FROM reservation r
                           JOIN trajet t ON r.id_trajet = t.id_trajet
                           JOIN compagnie c ON t.id_compagnie = c.id_compagnie
                           JOIN horaire h ON r.id_trajet = h.id_trajet
                           JOIN affectation a ON t.id_trajet = a.id_trajet
                           JOIN vehicule v ON a.id_vehicule = v.id_vehicule
                           JOIN poste_siege ps ON r.id_siege = ps.id_siege
                           WHERE r.id_utilisateur = ?
                           ORDER BY h.date DESC, h.heure_depart DESC");
    $stmt->execute([$_SESSION['user_id']]);
    $reservations = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $error_message = "Erreur lors de la récupération des réservations : " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes Réservations - <?php echo $nom; ?> - TransInter</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f5f5f5;
            padding-top: 20px;
        }
        .container {
            max-width: 100%;
            margin: 0;
            padding: 0;
            display: flex;
        }
        .sidebar {
            width: 250px;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            padding: 20px;
            position: fixed;
            top: 20px;
            left: 20px;
            bottom: 20px;
            overflow-y: auto;
            z-index: 999;
            display: flex;
            flex-direction: column;
        }
        .sidebar h2 {
            color: #003366;
            border-bottom: 2px solid #003366;
            padding-bottom: 10px;
            margin-top: 0;
        }
        .sidebar ul {
            list-style: none;
            padding: 0;
            flex-grow: 1;
        }
        .sidebar li {
            margin-bottom: 15px;
        }
        .sidebar a {
            color: #003366;
            text-decoration: none;
            display: block;
            padding: 10px;
            border-radius: 4px;
            transition: background-color 0.3s;
        }
        .sidebar a:hover {
            background-color: #f0f0f0;
        }
        .main-content {
            flex: 1;
            min-width: 0;
            margin-left: 290px;
            margin-right: 20px;
        }
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }
        .page-header h1 {
            color: #003366;
            margin: 0;
        }
        .btn {
            display: inline-block;
            background: #003366;
            color: white;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 4px;
            border: none;
            cursor: pointer;
            font-size: 14px;
        }
        .btn:hover {
            background: #002244;
        }
        .btn-success {
            background: #28a745;
        }
        .btn-success:hover {
            background: #218838;
        }
        .alert {
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
        }
        .alert-error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .logout-link {
            color: #d32f2f;
            text-decoration: none;
            font-weight: bold;
        }
        .logout-link:hover {
            text-decoration: underline;
        }
        .reservation-card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        .reservation-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 1px solid #eee;
        }
        .reservation-route {
            font-size: 1.2em;
            font-weight: bold;
            color: #003366;
        }
        .reservation-price {
            font-size: 1.1em;
            font-weight: bold;
            color: #FF6B00;
        }
        .reservation-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }
        .detail-item {
            margin-bottom: 10px;
        }
        .detail-label {
            font-weight: bold;
            color: #666;
        }
        .status-active {
            background-color: #d4edda;
            color: #155724;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.9em;
        }
    </style>
</head>
<body>
    <!-- Top bar removed as per requirements -->

    <div class="container">
        <div class="sidebar">
            <h2>Menu Utilisateur</h2>
            <ul>
                <li><a href="dashboard.php">Tableau de bord</a></li>
                <li><a href="search_trips.php">Rechercher un Trajet</a></li>
                <li><a href="make_reservation.php">Réserver un Voyage</a></li>
                <li><a href="my_reservations.php" class="active">Mes Réservations</a></li>
            </ul>
            
            <div style="margin-top: auto; padding: 20px; border-top: 1px solid #ddd;">
                <div style="color: #003366; margin-bottom: 10px;">
                    Bienvenue, <?php echo $nom; ?>
                </div>
                <a href="../logout.php" style="color:#d32f2f;text-decoration:none;font-weight:bold;">Déconnexion</a>
            </div>
        </div>
        
        <div class="main-content">
            <div class="page-header">
                <h1>Mes Réservations</h1>
                <a href="search_trips.php" class="btn btn-success">Réserver un nouveau trajet</a>
            </div>

        <?php if (isset($error_message)): ?>
            <div class="alert alert-error">
                <?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>

        <?php if (count($reservations) > 0): ?>
            <?php foreach ($reservations as $reservation): ?>
                <div class="reservation-card">
                    <div class="reservation-header">
                        <div class="reservation-route">
                            <?php echo htmlspecialchars($reservation['ville_depart'] . ' ↔ ' . $reservation['ville_arrivee']); ?>
                        </div>
                        <div class="reservation-price">
                            <?php echo number_format($reservation['prix'], 2); ?> HTG
                        </div>
                    </div>
                    
                    <div class="reservation-details">
                        <div class="detail-item">
                            <div class="detail-label">Compagnie</div>
                            <div><?php echo htmlspecialchars($reservation['compagnie_nom']); ?></div>
                        </div>
                        
                        <div class="detail-item">
                            <div class="detail-label">Date</div>
                            <div><?php echo htmlspecialchars($reservation['date']); ?></div>
                        </div>
                        
                        <div class="detail-item">
                            <div class="detail-label">Départ</div>
                            <div><?php echo htmlspecialchars($reservation['heure_depart']); ?></div>
                        </div>
                        
                        <div class="detail-item">
                            <div class="detail-label">Arrivée</div>
                            <div><?php echo htmlspecialchars($reservation['heure_arrivee']); ?></div>
                        </div>
                        
                        <div class="detail-item">
                            <div class="detail-label">Bus</div>
                            <div><?php echo htmlspecialchars($reservation['immatriculation'] . ' (' . $reservation['bus_type'] . ')'); ?></div>
                        </div>
                        
                        <div class="detail-item">
                            <div class="detail-label">Siège</div>
                            <div><?php echo htmlspecialchars($reservation['numero_siege']); ?></div>
                        </div>
                        
                        <div class="detail-item">
                            <div class="detail-label">Statut</div>
                            <div><span class="status-active">Confirmé</span></div>
                        </div>
                        
                        <div class="detail-item">
                            <div class="detail-label">Réservation #</div>
                            <div><?php echo htmlspecialchars($reservation['id_reservation']); ?></div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="reservation-card">
                <p>Vous n'avez aucune réservation pour le moment.</p>
                <p><a href="search_trips.php" class="btn btn-success">Réserver un trajet maintenant</a></p>
            </div>
        <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
