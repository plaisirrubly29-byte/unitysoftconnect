<?php
session_start();

// Vérifier si l'utilisateur est connecté en tant que compagnie
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'compagnie') {
    header('Location: ../login_compagnie.php');
    exit;
}

require_once __DIR__ . '/../../app/config/Database.php';

$conn = getPDO();

$message = '';
$message_type = '';

// Get company ID
$company_id = $_SESSION['company_id'] ?? null;
if (!$company_id) {
    header('Location: dashboard.php');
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
                // Vérifier que le véhicule existe
                $stmt = $conn->prepare("SELECT COUNT(*) as count FROM vehicule WHERE id_vehicule = ?");
                $stmt->execute([$id_vehicule]);
                $result = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($result['count'] == 0) {
                    $message = 'Bus non trouvé.';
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

// Récupération des trajets de la compagnie
$routes = [];
try {
    $stmt = $conn->prepare("SELECT id_trajet, ville_depart, ville_arrivee, prix FROM trajet WHERE id_compagnie = ? ORDER BY ville_depart, ville_arrivee");
    $stmt->execute([$company_id]);
    $routes = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $message = 'Erreur lors de la récupération des trajets.';
    $message_type = 'error';
}

// Récupération des bus
$buses = [];
try {
    $stmt = $conn->prepare("SELECT id_vehicule, type, immatriculation, capacite FROM vehicule ORDER BY immatriculation");
    $stmt->execute();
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

$nom = htmlspecialchars($_SESSION['user_nom'] ?? 'Compagnie');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Affectation Bus-Trajet - <?php echo $nom; ?> - TransInter</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f5f5f5;
        }
        .top-bar {
            background-color: #003366;
            color: white;
            height: 80px;
            padding: 0 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .logo img {
            height: 60px;
        }
        .welcome {
            color: white;
            font-weight: bold;
        }
        .container {
            max-width: 1200px;
            margin: 30px auto;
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
        .btn-danger {
            background: #dc3545;
        }
        .btn-danger:hover {
            background: #c82333;
        }
        .btn-warning {
            background: #ffc107;
            color: #212529;
        }
        .btn-warning:hover {
            background: #e0a800;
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
        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .alert-error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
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
        .actions {
            display: flex;
            gap: 5px;
        }
        .nav-link {
            color: white;
            text-decoration: none;
            padding: 10px 15px;
            margin: 0 5px;
            border-radius: 4px;
        }
        .nav-link:hover {
            background-color: rgba(255, 255, 255, 0.1);
        }
        .nav-link.active {
            background-color: #FF6B00;
        }
        .logout-link {
            color: #d32f2f;
            text-decoration: none;
            font-weight: bold;
        }
        .logout-link:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="top-bar">
        <div class="logo">
            <img src="../app/core/Images/logo1.png" alt="TransInter">
        </div>
        <div class="welcome">
            Bienvenue, <?php echo $nom; ?>!
        </div>
        <div>
            <a href="dashboard.php" class="nav-link">Tableau de bord</a>
            <a href="routes.php" class="nav-link">Trajets</a>
            <a href="buses.php" class="nav-link">Bus</a>
            <a href="../logout.php" class="logout-link">Déconnexion</a>
        </div>
    </div>

    <div class="container">
        <div class="page-header">
            <h1>Affectation des Bus aux Trajets</h1>
            <a href="dashboard.php" class="btn">← Retour au tableau de bord</a>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-<?php echo $message_type; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <div class="form-container">
            <h2>Affecter un Bus à un Trajet</h2>
            <form method="POST">
                <input type="hidden" name="assign_bus" value="1">
                
                <div class="form-group">
                    <label for="id_trajet">Trajet :</label>
                    <select id="id_trajet" name="id_trajet" required>
                        <option value="">Sélectionnez un trajet</option>
                        <?php foreach ($routes as $route): ?>
                            <option value="<?php echo $route['id_trajet']; ?>">
                                <?php echo htmlspecialchars($route['ville_depart'] . ' → ' . $route['ville_arrivee'] . ' (' . number_format($route['prix'], 2) . ' HTG)'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="id_vehicule">Bus :</label>
                    <select id="id_vehicule" name="id_vehicule" required>
                        <option value="">Sélectionnez un bus</option>
                        <?php foreach ($buses as $bus): ?>
                            <option value="<?php echo $bus['id_vehicule']; ?>">
                                <?php echo htmlspecialchars($bus['immatriculation'] . ' (' . $bus['type'] . ' - ' . $bus['capacite'] . ' places)'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-success">Affecter le Bus</button>
                </div>
            </form>
        </div>

        <div class="table-container">
            <h2>Affectations Actuelles</h2>
            <?php if (count($assignments) > 0): ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Trajet</th>
                            <th>Bus</th>
                            <th>Date d'Affectation</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($assignments as $assignment): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($assignment['ville_depart'] . ' → ' . $assignment['ville_arrivee']); ?></td>
                                <td><?php echo htmlspecialchars($assignment['immatriculation'] . ' (' . $assignment['type'] . ')'); ?></td>
                                <td><?php echo htmlspecialchars($assignment['date_affectation']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>Aucune affectation actuelle.</p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
