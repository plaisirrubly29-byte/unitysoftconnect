<?php
session_start();

// Allow both logged-in users and guests to browse trips
$isLoggedIn = isset($_SESSION['user_id']);

require_once __DIR__ . '/../../app/config/Database.php';

// Initialiser la connexion à la base de données
$conn = getPDO();

// Check if a specific company is requested
$requestedCompany = isset($_GET['company']) ? trim($_GET['company']) : null;

// Fetch companies with their trips
$companiesWithTrips = [];

try {
    if ($requestedCompany) {
        // Get only the requested company
        $stmt = $conn->prepare("SELECT id_compagnie, nom FROM compagnie WHERE statut = 1 AND nom = ?");
        $stmt->execute([$requestedCompany]);
        $company = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($company) {
            // Get trips for this specific company
            $stmt = $conn->prepare("
                SELECT t.*, h.heure_depart, h.heure_arrivee, h.date, v.type as bus_type,
                       COUNT(ps.id_siege) as sieges_disponibles
                FROM trajet t
                JOIN horaire h ON t.id_trajet = h.id_trajet
                JOIN affectation a ON t.id_trajet = a.id_trajet
                JOIN vehicule v ON a.id_vehicule = v.id_vehicule
                LEFT JOIN poste_siege ps ON v.id_vehicule = ps.id_vehicule AND ps.statut = 'libre'
                WHERE t.id_compagnie = ? AND h.date >= CURDATE()
                GROUP BY t.id_trajet, h.id_horaire
                ORDER BY h.date, h.heure_depart
            ");
            $stmt->execute([$company['id_compagnie']]);
            $trips = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if (!empty($trips)) {
                $companiesWithTrips[] = [
                    'company' => $company,
                    'trips' => $trips
                ];
            }
        }
    } else {
        // Get all active companies
        $stmt = $conn->prepare("SELECT id_compagnie, nom FROM compagnie WHERE statut = 1 ORDER BY nom");
        $stmt->execute();
        $companies = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // For each company, get their trips with schedules
        foreach ($companies as $company) {
            $stmt = $conn->prepare("
                SELECT t.*, h.heure_depart, h.heure_arrivee, h.date, v.type as bus_type,
                       COUNT(ps.id_siege) as sieges_disponibles
                FROM trajet t
                JOIN horaire h ON t.id_trajet = h.id_trajet
                JOIN affectation a ON t.id_trajet = a.id_trajet
                JOIN vehicule v ON a.id_vehicule = v.id_vehicule
                LEFT JOIN poste_siege ps ON v.id_vehicule = ps.id_vehicule AND ps.statut = 'libre'
                WHERE t.id_compagnie = ? AND h.date >= CURDATE()
                GROUP BY t.id_trajet, h.id_horaire
                ORDER BY h.date, h.heure_depart
                LIMIT 10
            ");
            $stmt->execute([$company['id_compagnie']]);
            $trips = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if (!empty($trips)) {
                $companiesWithTrips[] = [
                    'company' => $company,
                    'trips' => $trips
                ];
            }
        }
    }
} catch (Exception $e) {
    $error_message = "Erreur lors de la récupération des trajets : " . $e->getMessage();
}

$pageTitle = $isLoggedIn ? htmlspecialchars($_SESSION['user_nom'] ?? 'Utilisateur') : 'Visiteur';
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="theme-color" content="#2c3e50">
    <title>Parcourir les Trajets - TransInter</title>
    <link rel="stylesheet" href="/Projet_Transport_Interrubain/public/assets/css/responsive.css">
    <link rel="stylesheet" href="/Projet_Transport_Interrubain/public/assets/css/high-dpi.css">
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f5f5f5;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        .page-header {
            text-align: center;
            margin-bottom: 30px;
            padding: 20px 0;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .page-header h1 {
            color: #003366;
            margin: 0 0 10px 0;
        }
        .page-header p {
            color: #666;
            margin: 0;
            font-size: 1.1em;
        }
        .cta-section {
            background: #003366;
            color: white;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 30px;
            text-align: center;
        }
        .cta-section h2 {
            margin-top: 0;
        }
        .btn {
            display: inline-block;
            background: #FF6B00;
            color: white;
            padding: 12px 25px;
            text-decoration: none;
            border-radius: 4px;
            border: none;
            cursor: pointer;
            font-size: 16px;
            font-weight: bold;
            margin: 10px;
        }
        .btn:hover {
            background: #E65100;
        }
        .btn-secondary {
            background: #6c757d;
        }
        .btn-secondary:hover {
            background: #5a6268;
        }
        .company-section {
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 30px;
            overflow: hidden;
        }
        .company-header {
            background: #003366;
            color: white;
            padding: 15px 20px;
            margin: 0;
        }
        .trips-container {
            padding: 20px;
        }
        .trip-card {
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
            background: #fafafa;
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
        .trip-details {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            flex-wrap: wrap;
        }
        .trip-info {
            flex: 1;
            min-width: 200px;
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
        .trip-actions {
            text-align: right;
        }
        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin: 30px 0;
        }
        .feature-card {
            background: white;
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            text-align: center;
        }
        .feature-card h3 {
            color: #003366;
            margin-top: 0;
        }
        .feature-icon {
            font-size: 2.5em;
            color: #FF6B00;
            margin-bottom: 15px;
        }
        @media (max-width: 768px) {
            .container {
                padding: 10px;
            }
            .trip-details {
                flex-direction: column;
            }
            .trip-actions {
                text-align: center;
                margin-top: 15px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="page-header">
            <h1><?php echo $requestedCompany ? 'Trajets de ' . htmlspecialchars($requestedCompany) : 'Parcourir les Trajets Disponibles'; ?></h1>
            <p><?php echo $requestedCompany ? 'Découvrez tous les trajets proposés par ' . htmlspecialchars($requestedCompany) : 'Découvrez tous les trajets proposés par nos compagnies partenaires'; ?></p>
            <?php if ($requestedCompany): ?>
                <div style="margin-top: 15px;">
                    <a href="browse_trips.php" class="btn btn-secondary">&larr; Voir toutes les compagnies</a>
                </div>
            <?php endif; ?>
        </div>
        
        <?php if (!$isLoggedIn): ?>
        <div class="cta-section">
            <h2>Réservez facilement vos voyages</h2>
            <p>Créez un compte pour accéder à toutes les fonctionnalités de réservation</p>
            <a href="/Projet_Transport_Interrubain/register.php" class="btn">Créer un compte</a>
            <a href="/Projet_Transport_Interrubain/" class="btn btn-secondary">Se connecter</a>
        </div>
        <?php endif; ?>
        
        <div class="features-grid">
            <div class="feature-card">
                <div class="feature-icon">📱</div>
                <h3>Réserver un voyage facilement</h3>
                <p>Planifiez et réservez vos voyages en quelques clics depuis votre smartphone. Accédez à des centaines de destinations.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">💺</div>
                <h3>Choisir son siège</h3>
                <p>Sélectionnez votre siège préféré lors de la réservation pour un confort optimal pendant votre voyage.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">📊</div>
                <h3>Suivre l'évolution du voyage</h3>
                <p>Restez informé en temps réel de l'état de votre voyage, y compris les retards et les changements d'itinéraire.</p>
            </div>
        </div>
        
        <?php if (isset($error_message)): ?>
            <div style="background: #f8d7da; color: #721c24; padding: 15px; border-radius: 4px; margin-bottom: 20px;">
                <?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>
        
        <?php if (empty($companiesWithTrips)): ?>
            <div style="background: white; padding: 30px; text-align: center; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                <h2>Aucun trajet disponible pour le moment</h2>
                <p>Nos compagnies partenaires mettront bientôt à disposition de nouveaux trajets.</p>
            </div>
        <?php else: ?>
            <?php foreach ($companiesWithTrips as $companyData): ?>
                <div class="company-section">
                    <h2 class="company-header"><?php echo htmlspecialchars($companyData['company']['nom']); ?></h2>
                    <div class="trips-container">
                        <?php foreach ($companyData['trips'] as $trip): ?>
                            <div class="trip-card">
                                <div class="trip-header">
                                    <div class="trip-route">
                                        <?php echo htmlspecialchars($trip['ville_depart'] . ' → ' . $trip['ville_arrivee']); ?>
                                    </div>
                                </div>
                                <div class="trip-details">
                                    <div class="trip-info">
                                        <p><strong>Date:</strong> <?php echo htmlspecialchars($trip['date']); ?></p>
                                        <p><strong>Horaire:</strong> <?php echo htmlspecialchars($trip['heure_depart'] . ' - ' . $trip['heure_arrivee']); ?></p>
                                        <p><strong>Véhicule:</strong> <?php echo htmlspecialchars($trip['bus_type']); ?></p>
                                    </div>
                                    <div class="trip-price">
                                        À partir de <?php echo number_format($trip['prix'], 2); ?> HTG
                                    </div>
                                </div>
                                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap;">
                                    <div>
                                        Places dispo: <span class="<?php echo ($trip['sieges_disponibles'] > 0) ? 'seats-available' : 'no-seats'; ?>">
                                            <?php echo htmlspecialchars($trip['sieges_disponibles']); ?>
                                        </span>
                                    </div>
                                    <div class="trip-actions">
                                        <?php if ($isLoggedIn): ?>
                                            <?php if ($trip['sieges_disponibles'] > 0): ?>
                                                <a href="make_reservation.php?trip_id=<?php echo $trip['id_trajet']; ?>&schedule_id=<?php echo $trip['id_horaire']; ?>" class="btn">Réserver</a>
                                            <?php else: ?>
                                                <button class="btn" disabled>Plus de places</button>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <a href="/Projet_Transport_Interrubain/register.php" class="btn">Créer un compte pour réserver</a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</body>
</html>
