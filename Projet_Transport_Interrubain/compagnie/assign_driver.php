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
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assign_driver'])) {
    $id_vehicule = $_POST['id_vehicule'];
    $id_chauffeur = $_POST['id_chauffeur'];
    
    if (empty($id_vehicule) || empty($id_chauffeur)) {
        $message = 'Veuillez sélectionner un bus et un chauffeur.';
        $message_type = 'error';
    } else {
        try {
            // Vérifier que le véhicule appartient à la compagnie
            $stmt = $conn->prepare("SELECT COUNT(*) as count FROM vehicule v 
                                   JOIN affectation a ON v.id_vehicule = a.id_vehicule 
                                   JOIN trajet t ON a.id_trajet = t.id_trajet 
                                   WHERE v.id_vehicule = ? AND t.id_compagnie = ?");
            $stmt->execute([$id_vehicule, $company_id]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($result['count'] == 0) {
                $message = 'Bus non autorisé.';
                $message_type = 'error';
            } else {
                // Vérifier que le chauffeur appartient à la compagnie
                $stmt = $conn->prepare("SELECT COUNT(*) as count FROM utilisateur WHERE id_utilisateur = ? AND id_compagnie = ? AND rôle = 'chauffeur'");
                $stmt->execute([$id_chauffeur, $company_id]);
                $result = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($result['count'] == 0) {
                    $message = 'Chauffeur non autorisé.';
                    $message_type = 'error';
                } else {
                    // Vérifier si l'affectation existe déjà
                    $stmt = $conn->prepare("SELECT id_affectation_chauffeur FROM affectation_chauffeur WHERE id_vehicule = ? AND id_chauffeur = ? AND statut = 'actif'");
                    $stmt->execute([$id_vehicule, $id_chauffeur]);
                    if ($stmt->fetch()) {
                        $message = 'Ce chauffeur est déjà affecté à ce bus.';
                        $message_type = 'error';
                    } else {
                        // Créer l'affectation
                        $stmt = $conn->prepare("INSERT INTO affectation_chauffeur (id_vehicule, id_chauffeur) VALUES (?, ?)");
                        $stmt->execute([$id_vehicule, $id_chauffeur]);
                        $message = 'Chauffeur affecté au bus avec succès.';
                        $message_type = 'success';
                    }
                }
            }
        } catch (Exception $e) {
            $message = 'Erreur lors de l\'affectation du chauffeur : ' . $e->getMessage();
            $message_type = 'error';
        }
    }
}

// Récupération des bus de la compagnie
$buses = [];
try {
    $stmt = $conn->prepare("SELECT v.*, COUNT(a.id_affectation) as trajet_count 
                           FROM vehicule v 
                           LEFT JOIN affectation a ON v.id_vehicule = a.id_vehicule 
                           LEFT JOIN trajet t ON a.id_trajet = t.id_trajet 
                           WHERE t.id_compagnie = ? 
                           GROUP BY v.id_vehicule 
                           ORDER BY v.id_vehicule DESC");
    $stmt->execute([$company_id]);
    $buses = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $message = 'Erreur lors de la récupération des bus.';
    $message_type = 'error';
}

// Récupération des chauffeurs de la compagnie
$drivers = [];
try {
    $stmt = $conn->prepare("SELECT id_utilisateur, nom, email FROM utilisateur WHERE id_compagnie = ? AND rôle = 'chauffeur' ORDER BY nom");
    $stmt->execute([$company_id]);
    $drivers = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $message = 'Erreur lors de la récupération des chauffeurs.';
    $message_type = 'error';
}

// Récupération des affectations actives
$assignments = [];
try {
    $stmt = $conn->prepare("SELECT ac.*, v.immatriculation, v.type, u.nom as chauffeur_nom 
                           FROM affectation_chauffeur ac
                           JOIN vehicule v ON ac.id_vehicule = v.id_vehicule
                           JOIN utilisateur u ON ac.id_chauffeur = u.id_utilisateur
                           JOIN affectation a ON v.id_vehicule = a.id_vehicule
                           JOIN trajet t ON a.id_trajet = t.id_trajet
                           WHERE t.id_compagnie = ? AND ac.statut = 'actif'
                           ORDER BY ac.date_affectation DESC");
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
    <title>Affectation Chauffeurs - <?php echo $nom; ?> - TransInter</title>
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
            <a href="../logout.php" class="logout-link">Déconnexion</a>
        </div>
    </div>

    <div class="container">
        <div class="page-header">
            <h1>Affectation des Chauffeurs</h1>
            <a href="dashboard.php" class="btn">← Retour au tableau de bord</a>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-<?php echo $message_type; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <div class="form-container">
            <h2>Affecter un Chauffeur à un Bus</h2>
            <form method="POST">
                <input type="hidden" name="assign_driver" value="1">
                
                <div class="form-group">
                    <label for="id_vehicule">Bus :</label>
                    <select id="id_vehicule" name="id_vehicule" required>
                        <option value="">Sélectionnez un bus</option>
                        <?php foreach ($buses as $bus): ?>
                            <option value="<?php echo $bus['id_vehicule']; ?>">
                                <?php echo htmlspecialchars($bus['immatriculation'] . ' (' . $bus['type'] . ')'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="id_chauffeur">Chauffeur :</label>
                    <select id="id_chauffeur" name="id_chauffeur" required>
                        <option value="">Sélectionnez un chauffeur</option>
                        <?php foreach ($drivers as $driver): ?>
                            <option value="<?php echo $driver['id_utilisateur']; ?>">
                                <?php echo htmlspecialchars($driver['nom'] . ' (' . $driver['email'] . ')'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-success">Affecter le Chauffeur</button>
                </div>
            </form>
        </div>

        <div class="table-container">
            <h2>Affectations Actuelles</h2>
            <?php if (count($assignments) > 0): ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Bus</th>
                            <th>Chauffeur</th>
                            <th>Date d'Affectation</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($assignments as $assignment): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($assignment['immatriculation'] . ' (' . $assignment['type'] . ')'); ?></td>
                                <td><?php echo htmlspecialchars($assignment['chauffeur_nom']); ?></td>
                                <td><?php echo htmlspecialchars($assignment['date_affectation']); ?></td>
                                <td>
                                    <form method="POST" style="display: inline;" onsubmit="return confirm('Êtes-vous sûr de vouloir retirer ce chauffeur du bus ?');">
                                        <input type="hidden" name="remove_assignment" value="<?php echo $assignment['id_affectation_chauffeur']; ?>">
                                        <button type="submit" class="btn btn-danger">Retirer</button>
                                    </form>
                                </td>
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
