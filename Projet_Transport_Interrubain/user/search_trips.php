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

// Fetch available cities for dropdowns
$available_cities = [];
try {
    $stmt = $conn->prepare("SELECT DISTINCT ville_depart FROM trajet UNION SELECT DISTINCT ville_arrivee FROM trajet ORDER BY ville_depart");
    $stmt->execute();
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
        // Search for available trips
        $sql = "SELECT t.*, c.nom as compagnie_nom, v.type as bus_type, v.immatriculation,
                   h.heure_depart, h.heure_arrivee, h.date,
                   COUNT(ps.id_siege) as sieges_disponibles
                FROM trajet t
                JOIN compagnie c ON t.id_compagnie = c.id_compagnie
                JOIN horaire h ON t.id_trajet = h.id_trajet
                JOIN affectation a ON t.id_trajet = a.id_trajet
                JOIN vehicule v ON a.id_vehicule = v.id_vehicule
                LEFT JOIN poste_siege ps ON v.id_vehicule = ps.id_vehicule AND ps.statut = 'libre'
                WHERE t.ville_depart LIKE ? AND t.ville_arrivee LIKE ?";
                    
        $params = ["%$departure_city%", "%$arrival_city%"];
        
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
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rechercher des Trajets - <?php echo $nom; ?> - TransInter</title>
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
            max-width: 1200px;
            margin-top: 30px;
            padding: 0 20px;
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
        .table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        .table th, .table td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        .table th {
            background-color: #003366;
            color: white;
            font-weight: bold;
        }
        .table tr:hover {
            background-color: #f5f5f5;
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
        .trip-card {
            background: white;
            padding: 15px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 15px;
        }
        .trip-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }
        .trip-route {
            font-size: 1.2em;
            font-weight: bold;
            color: #003366;
        }
        .trip-company {
            color: #666;
        }
        .trip-details {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
        }
        .trip-info {
            flex: 1;
        }
        .trip-price {
            font-size: 1.1em;
            font-weight: bold;
            color: #FF6B00;
        }
        .seats-available {
            color: #28a745;
            font-weight: bold;
        }
        .no-seats {
            color: #dc3545;
            font-weight: bold;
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
                <li><a href="search_trips.php" class="active">Rechercher un Trajet</a></li>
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
            <div class="page-header">
                <h1>Rechercher des Trajets</h1>
            </div>

        <?php if (isset($error_message)): ?>
            <div class="alert alert-error">
                <?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>

        <div class="form-container">
            <h2>Critères de Recherche</h2>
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
                    <button type="submit" name="search_trips" class="btn btn-success">Rechercher</button>
                    <a href="dashboard.php" class="btn">Annuler</a>
                </div>
            </form>
        </div>

        <?php if (isset($_POST['search_trips'])): ?>
            <h2>Résultats de la Recherche</h2>
            <?php if (count($search_results) > 0): ?>
                <?php foreach ($search_results as $trip): ?>
                    <div class="trip-card">
                        <div class="trip-header">
                            <div>
                                <div class="trip-route"><?php echo htmlspecialchars($trip['ville_depart'] . ' ↔ ' . $trip['ville_arrivee']); ?></div>
                                <div class="trip-company">Compagnie: <?php echo htmlspecialchars($trip['compagnie_nom']); ?></div>
                            </div>
                        </div>
                        <div class="trip-details">
                            <div class="trip-info">
                                <p><strong>Départ:</strong> <?php echo htmlspecialchars($trip['heure_depart']); ?> | <strong>Arrivée:</strong> <?php echo htmlspecialchars($trip['heure_arrivee']); ?></p>
                                <p><strong>Date:</strong> <?php echo htmlspecialchars($trip['date']); ?></p>
                            </div>
                            <div class="trip-price">À partir de <?php echo number_format($trip['prix'], 2); ?> HTG</div>
                        </div>
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <div>
                                Places dispo: <span class="<?php echo ($trip['sieges_disponibles'] > 0) ? 'seats-available' : 'no-seats'; ?>">
                                    <?php echo htmlspecialchars($trip['sieges_disponibles']); ?>
                                </span>
                            </div>
                            <div>
                                <?php if ($trip['sieges_disponibles'] > 0): ?>
                                    <a href="make_reservation.php?trip_id=<?php echo $trip['id_trajet']; ?>&schedule_id=<?php echo $trip['id_horaire']; ?>" class="btn btn-success">Réserver</a>
                                <?php else: ?>
                                    <button class="btn" disabled>Plus de places</button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p>Aucun trajet trouvé avec ces critères.</p>
            <?php endif; ?>
        <?php endif; ?>
    <?php } // Close the else block from validation ?>
            </div>
        </div>
    </div>
</body>
</html>
