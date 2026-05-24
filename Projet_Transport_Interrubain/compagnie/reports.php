<?php
session_start();

// Vérifier si l'utilisateur est connecté en tant que compagnie
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'compagnie') {
    header('Location: ../login_compagnie.php');
    exit;
}

require_once __DIR__ . '/../../app/config/Database.php';

$conn = getPDO();

// Get company ID
$company_id = $_SESSION['company_id'] ?? null;
if (!$company_id) {
    header('Location: dashboard.php');
    exit;
}

// Récupérer les statistiques de réservations
$reservation_stats = [];
try {
    // Total des réservations
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM reservation r 
                           JOIN trajet t ON r.id_trajet = t.id_trajet 
                           WHERE t.id_compagnie = ?");
    $stmt->execute([$company_id]);
    $reservation_stats['total'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Réservations par secrétaire
    $stmt = $conn->prepare("SELECT u.nom as secretaire, COUNT(r.id_reservation) as reservations
                           FROM reservation r
                           JOIN trajet t ON r.id_trajet = t.id_trajet
                           LEFT JOIN utilisateur u ON r.id_secretaire = u.id_utilisateur
                           WHERE t.id_compagnie = ?
                           GROUP BY r.id_secretaire, u.nom
                           ORDER BY reservations DESC");
    $stmt->execute([$company_id]);
    $reservation_stats['by_secretary'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Réservations par trajet
    $stmt = $conn->prepare("SELECT CONCAT(t.ville_depart, ' → ', t.ville_arrivee) as trajet, COUNT(r.id_reservation) as reservations
                           FROM reservation r
                           JOIN trajet t ON r.id_trajet = t.id_trajet
                           WHERE t.id_compagnie = ?
                           GROUP BY t.id_trajet, t.ville_depart, t.ville_arrivee
                           ORDER BY reservations DESC");
    $stmt->execute([$company_id]);
    $reservation_stats['by_route'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Réservations par date (30 derniers jours)
    $stmt = $conn->prepare("SELECT DATE(r.date_reservation) as date, COUNT(r.id_reservation) as reservations
                           FROM reservation r
                           JOIN trajet t ON r.id_trajet = t.id_trajet
                           WHERE t.id_compagnie = ? AND r.date_reservation >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
                           GROUP BY DATE(r.date_reservation)
                           ORDER BY r.date_reservation DESC");
    $stmt->execute([$company_id]);
    $reservation_stats['by_date'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (Exception $e) {
    $error_message = 'Erreur lors de la récupération des statistiques.';
}

$nom = htmlspecialchars($_SESSION['user_nom'] ?? 'Compagnie');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rapports - <?php echo $nom; ?> - TransInter</title>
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
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .stat-number {
            font-size: 2em;
            font-weight: bold;
            color: #FF6B00;
        }
        .stat-label {
            color: #666;
            margin-top: 10px;
        }
        .table-container {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 30px;
            overflow-x: auto;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        th {
            background-color: #003366;
            color: white;
        }
        tr:hover {
            background-color: #f5f5f5;
        }
        .chart-container {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        .chart-title {
            color: #003366;
            margin-top: 0;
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
        .alert-error {
            background-color: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
            border: 1px solid #f5c6cb;
        }
    </style>
</head>
<body>
    <div class="top-bar">
        <div class="logo">
            <img src="../app/core/Images/logo1.png" alt="TransInter">
        </div>
        <div class="welcome">
            Rapports - <?php echo $nom; ?>
        </div>
        <div>
            <a href="dashboard.php" class="nav-link">Tableau de bord</a>
            <a href="../logout.php" class="logout-link">Déconnexion</a>
        </div>
    </div>

    <div class="container">
        <div class="page-header">
            <h1>Rapports et Statistiques</h1>
            <a href="dashboard.php" class="btn">← Retour au tableau de bord</a>
        </div>

        <?php if (isset($error_message)): ?>
            <div class="alert-error">
                <?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?php echo $reservation_stats['total'] ?? 0; ?></div>
                <div class="stat-label">Total Réservations</div>
            </div>
        </div>

        <div class="table-container">
            <h2>Réservations par Secrétaire</h2>
            <?php if (!empty($reservation_stats['by_secretary'])): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Secrétaire</th>
                            <th>Nombre de Réservations</th>
                            <th>Pourcentage</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $total_reservations = $reservation_stats['total'] ?? 0;
                        foreach ($reservation_stats['by_secretary'] as $stat): 
                            $percentage = $total_reservations > 0 ? round(($stat['reservations'] / $total_reservations) * 100, 1) : 0;
                        ?>
                            <tr>
                                <td><?php echo htmlspecialchars($stat['secretaire'] ?? 'Non spécifié'); ?></td>
                                <td><?php echo htmlspecialchars($stat['reservations']); ?></td>
                                <td><?php echo $percentage; ?>%</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>Aucune réservation enregistrée.</p>
            <?php endif; ?>
        </div>

        <div class="table-container">
            <h2>Réservations par Trajet</h2>
            <?php if (!empty($reservation_stats['by_route'])): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Trajet</th>
                            <th>Nombre de Réservations</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($reservation_stats['by_route'] as $stat): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($stat['trajet']); ?></td>
                                <td><?php echo htmlspecialchars($stat['reservations']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>Aucune réservation enregistrée.</p>
            <?php endif; ?>
        </div>

        <div class="table-container">
            <h2>Réservations des 30 Derniers Jours</h2>
            <?php if (!empty($reservation_stats['by_date'])): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Nombre de Réservations</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($reservation_stats['by_date'] as $stat): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($stat['date']); ?></td>
                                <td><?php echo htmlspecialchars($stat['reservations']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>Aucune réservation enregistrée.</p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
