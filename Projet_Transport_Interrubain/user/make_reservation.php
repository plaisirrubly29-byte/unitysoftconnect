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

// Get trip and schedule information
$trip_id = intval($_GET['trip_id'] ?? 0);
$schedule_id = intval($_GET['schedule_id'] ?? 0);

if (empty($trip_id) || empty($schedule_id)) {
    header('Location: search_trips.php');
    exit;
}

// Fetch trip details
$trip = null;
$schedule = null;
$vehicle = null;
$seats = [];

try {
    // Get trip information
    $stmt = $conn->prepare("SELECT t.*, c.nom as compagnie_nom FROM trajet t JOIN compagnie c ON t.id_compagnie = c.id_compagnie WHERE t.id_trajet = ?");
    $stmt->execute([$trip_id]);
    $trip = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$trip) {
        header('Location: search_trips.php');
        exit;
    }
    
    // Get schedule information
    $stmt = $conn->prepare("SELECT * FROM horaire WHERE id_horaire = ? AND id_trajet = ?");
    $stmt->execute([$schedule_id, $trip_id]);
    $schedule = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$schedule) {
        header('Location: search_trips.php');
        exit;
    }
    
    // Get vehicle information and available seats for this specific schedule
    $stmt = $conn->prepare("SELECT v.*, 
                           (SELECT COUNT(*) FROM poste_siege ps WHERE ps.id_vehicule = v.id_vehicule AND ps.statut = 'libre') as sieges_disponibles,
                           (SELECT COUNT(*) FROM poste_siege ps WHERE ps.id_vehicule = v.id_vehicule) as sieges_total
                           FROM vehicule v
                           JOIN affectation a ON v.id_vehicule = a.id_vehicule
                           WHERE a.id_trajet = ?
                           GROUP BY v.id_vehicule");
    $stmt->execute([$trip_id]);
    $vehicle = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($vehicle) {
        // Get available seats for this specific schedule date
        $stmt = $conn->prepare("SELECT ps.id_siege, ps.numero_siege 
                               FROM poste_siege ps
                               WHERE ps.id_vehicule = ? 
                               AND ps.statut = 'libre'
                               AND ps.id_siege NOT IN (
                                   SELECT r.id_siege 
                                   FROM reservation r 
                                   JOIN horaire h ON r.id_trajet = h.id_trajet
                                   WHERE r.id_trajet = ? 
                                   AND h.date = ?
                               )
                               ORDER BY ps.numero_siege");
        $stmt->execute([$vehicle['id_vehicule'], $trip_id, $schedule['date']]);
        $seats = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // If no seats found with date filtering, fallback to general availability
        if (empty($seats)) {
            $stmt = $conn->prepare("SELECT id_siege, numero_siege FROM poste_siege WHERE id_vehicule = ? AND statut = 'libre' ORDER BY numero_siege");
            $stmt->execute([$vehicle['id_vehicule']]);
            $seats = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    }
} catch (Exception $e) {
    $error_message = "Erreur lors de la récupération des informations : " . $e->getMessage();
}

// Handle reservation submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_reservation'])) {
    $selected_seat = intval($_POST['seat_id'] ?? 0);
    
    if (empty($selected_seat)) {
        $error_message = "Veuillez sélectionner un siège.";
    } elseif (!is_numeric($_POST['seat_id']) || $selected_seat != $_POST['seat_id']) {
        $error_message = "Siège invalide.";
    } else {
        try {
            // Verify the seat is still available
            $stmt = $conn->prepare("SELECT statut FROM poste_siege WHERE id_siege = ?");
            $stmt->execute([$selected_seat]);
            $seat = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$seat || $seat['statut'] !== 'libre') {
                $error_message = "Ce siège n'est plus disponible. Veuillez en choisir un autre.";
            } else {
                // Begin transaction
                $conn->beginTransaction();
                
                try {
                    // Create the reservation
                    $stmt = $conn->prepare("INSERT INTO reservation (id_utilisateur, id_trajet, id_siege) VALUES (?, ?, ?)");
                    $stmt->execute([$_SESSION['user_id'], $trip_id, $selected_seat]);
                    $reservation_id = $conn->lastInsertId();
                    
                    // Update seat status
                    $stmt = $conn->prepare("UPDATE poste_siege SET statut = 'réservé' WHERE id_siege = ?");
                    $stmt->execute([$selected_seat]);
                    
                    // Commit transaction
                    $conn->commit();
                    
                    // Redirect to payment page
                    header("Location: payment.php?reservation_id=$reservation_id");
                    exit;
                } catch (Exception $e) {
                    // Rollback transaction
                    $conn->rollback();
                    throw $e;
                }
            }
        } catch (Exception $e) {
            $error_message = "Erreur lors de la réservation : " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Réserver un Trajet - <?php echo $nom; ?> - TransInter</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f5f5f5;
            padding-top: 20px;
        }
        
        .alert {
            padding: 15px;
            margin: 20px 0;
            border-radius: 4px;
            border: 1px solid transparent;
        }
        
        .alert-warning {
            color: #856404;
            background-color: #fff3cd;
            border-color: #ffeaa7;
        }
        
        .alert-danger {
            color: #721c24;
            background-color: #f8d7da;
            border-color: #f5c6cb;
        }
        
        .alert-error {
            color: #721c24;
            background-color: #f8d7da;
            border-color: #f5c6cb;
            padding: 20px;
            border-radius: 8px;
            text-align: center;
        }
        
        .seat-info {
            background-color: #e9f7ef;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            border-left: 4px solid #28a745;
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
        .form-container {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        .form-group {
            margin-bottom: 15px;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
            color: #333;
        }
        .form-group input, .form-group select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            box-sizing: border-box;
        }
        .form-actions {
            display: flex;
            gap: 10px;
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
        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .logout-link {
            color: #d32f2f;
            text-decoration: none;
            font-weight: bold;
        }
        .logout-link:hover {
            text-decoration: underline;
        }
        .trip-details {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        .detail-row {
            display: flex;
            margin-bottom: 10px;
        }
        .detail-label {
            font-weight: bold;
            width: 150px;
        }
        .seat-grid {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 10px;
            margin-top: 10px;
        }
        .seat-option {
            padding: 10px;
            text-align: center;
            border: 1px solid #ddd;
            border-radius: 4px;
            cursor: pointer;
        }
        .seat-option:hover {
            background-color: #f0f0f0;
        }
        .seat-option.selected {
            background-color: #003366;
            color: white;
        }
        .seat-option.occupied {
            background-color: #dc3545;
            color: white;
            cursor: not-allowed;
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
                <li><a href="make_reservation.php" class="active">Réserver un Voyage</a></li>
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
            <div class="page-header">
                <h1>Réserver un Trajet</h1>
            </div>

        <?php if (isset($error_message)): ?>
            <div class="alert alert-error">
                <?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>

        <div class="trip-details">
            <h2>Détails du Trajet</h2>
            <div class="detail-row">
                <div class="detail-label">Trajet :</div>
                <div><?php echo htmlspecialchars($trip['ville_depart'] . ' ↔ ' . $trip['ville_arrivee']); ?></div>
            </div>
            <div class="detail-row">
                <div class="detail-label">Compagnie :</div>
                <div><?php echo htmlspecialchars($trip['compagnie_nom']); ?></div>
            </div>
            <div class="detail-row">
                <div class="detail-label">Départ :</div>
                <div><?php echo htmlspecialchars($schedule['heure_depart']); ?></div>
            </div>
            <div class="detail-row">
                <div class="detail-label">Arrivée :</div>
                <div><?php echo htmlspecialchars($schedule['heure_arrivee']); ?></div>
            </div>
            <div class="detail-row">
                <div class="detail-label">Date :</div>
                <div><?php echo htmlspecialchars($schedule['date']); ?></div>
            </div>
            <div class="detail-row">
                <div class="detail-label">Prix :</div>
                <div><?php echo number_format($trip['prix'], 2); ?> HTG</div>
            </div>
            <?php if ($vehicle): ?>
                <div class="detail-row">
                    <div class="detail-label">Bus :</div>
                    <div><?php echo htmlspecialchars($vehicle['type'] . ' - ' . $vehicle['immatriculation']); ?></div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Places dispo :</div>
                    <div>
                        <?php echo htmlspecialchars($vehicle['sieges_disponibles']); ?> / <?php echo htmlspecialchars($vehicle['sieges_total']); ?> places
                        <?php if ($vehicle['sieges_disponibles'] == 0): ?>
                            <span style="color: red; font-weight: bold;">(COMPLET)</span>
                        <?php elseif ($vehicle['sieges_disponibles'] <= 5): ?>
                            <span style="color: orange; font-weight: bold;">(Bientôt complet)</span>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <?php if ($vehicle && count($seats) > 0): ?>
            <div class="form-container">
                <h2>Sélectionnez un Siège</h2>
                <div class="seat-info">
                    <p><strong>Places disponibles:</strong> <?php echo count($seats); ?> sur <?php echo $vehicle['sieges_total']; ?> places</p>
                    <?php if (count($seats) <= 5): ?>
                        <p style="color: orange; font-weight: bold;">⚠️ Plus que <?php echo count($seats); ?> places disponibles!</p>
                    <?php endif; ?>
                </div>
                <form method="POST">
                    <input type="hidden" name="confirm_reservation" value="1">
                    <div class="form-group">
                        <label for="seat_id">Sièges disponibles :</label>
                        <select id="seat_id" name="seat_id" required>
                            <option value="">Sélectionnez un siège</option>
                            <?php foreach ($seats as $seat): ?>
                                <option value="<?php echo $seat['id_siege']; ?>">Siège <?php echo htmlspecialchars($seat['numero_siege']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-success">Confirmer la Réservation</button>
                        <a href="search_trips.php" class="btn">Annuler</a>
                    </div>
                </form>
            </div>
        <?php elseif ($vehicle): ?>
            <div class="alert alert-error">
                <p>Tous les sièges pour ce trajet sont réservés.</p>
                <p><a href="search_trips.php">Rechercher un autre trajet</a></p>
            </div>
        <?php else: ?>
            <div class="alert alert-error">
                <p>Aucun véhicule n'est assigné à ce trajet.</p>
                <p><a href="search_trips.php">Rechercher un autre trajet</a></p>
            </div>
        <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
