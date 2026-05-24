<?php
session_start();

// Vérifier si l'utilisateur est connecté en tant que compagnie
// More permissive check for company users
if (!isset($_SESSION['user_id']) || 
    (!isset($_SESSION['user_role']) || 
     ($_SESSION['user_role'] !== 'compagnie' && 
      $_SESSION['user_role'] !== 'admin'))) {
    header('Location: ../login_compagnie.php');
    exit;
}

require_once __DIR__ . '/../../app/config/Database.php';

$conn = getPDO();

$message = '';
$message_type = '';

// Récupération des trajets de la compagnie pour le formulaire
$routes = [];
try {
    $stmt = $conn->prepare("SELECT id_trajet, ville_depart, ville_arrivee FROM trajet WHERE id_compagnie = ?");
    $stmt->execute([$_SESSION['company_id']]);
    $routes = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $message = 'Erreur lors de la récupération des trajets.';
    $message_type = 'error';
}

// Traitement du formulaire d'ajout/modification d'horaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['delete_id'])) {
        // Suppression d'un horaire
        try {
            $stmt = $conn->prepare("DELETE FROM horaire WHERE id_horaire = ?");
            $stmt->execute([$_POST['delete_id']]);
            $message = 'Horaire supprimé avec succès.';
            $message_type = 'success';
        } catch (Exception $e) {
            $message = 'Erreur lors de la suppression de l\'horaire.';
            $message_type = 'error';
        }
    } elseif (isset($_POST['add_schedule']) || isset($_POST['edit_schedule'])) {
        $id_trajet = trim($_POST['id_trajet']);
        $heure_depart = trim($_POST['heure_depart']);
        $heure_arrivee = trim($_POST['heure_arrivee']);
        $date = trim($_POST['date']);
        $id_horaire = !empty($_POST['id_horaire']) ? $_POST['id_horaire'] : null;
        
        if (empty($id_trajet) || empty($heure_depart) || empty($heure_arrivee) || empty($date)) {
            $message = 'Veuillez renseigner tous les champs requis.';
            $message_type = 'error';
        } else {
            try {
                if ($id_horaire) {
                    // Modification
                    $stmt = $conn->prepare("UPDATE horaire SET id_trajet = ?, heure_depart = ?, heure_arrivee = ?, date = ? WHERE id_horaire = ?");
                    $stmt->execute([$id_trajet, $heure_depart, $heure_arrivee, $date, $id_horaire]);
                    $message = 'Horaire modifié avec succès.';
                } else {
                    // Ajout
                    $stmt = $conn->prepare("INSERT INTO horaire (id_trajet, heure_depart, heure_arrivee, date) VALUES (?, ?, ?, ?)");
                    $stmt->execute([$id_trajet, $heure_depart, $heure_arrivee, $date]);
                    $message = 'Horaire ajouté avec succès.';
                }
                $message_type = 'success';
            } catch (Exception $e) {
                $message = 'Erreur lors de l\'enregistrement de l\'horaire.';
                $message_type = 'error';
            }
        }
    }
}

// Récupération des horaires de la compagnie
$schedules = [];
try {
    $stmt = $conn->prepare("SELECT h.*, t.ville_depart, t.ville_arrivee 
                           FROM horaire h
                           JOIN trajet t ON h.id_trajet = t.id_trajet
                           WHERE t.id_compagnie = ?
                           ORDER BY h.date DESC, h.heure_depart ASC");
    $stmt->execute([$_SESSION['company_id']]);
    $schedules = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $message = 'Erreur lors de la récupération des horaires.';
    $message_type = 'error';
}

// Récupération d'un horaire pour modification
$scheduleToEdit = null;
if (isset($_GET['edit'])) {
    try {
        $stmt = $conn->prepare("SELECT h.* FROM horaire h JOIN trajet t ON h.id_trajet = t.id_trajet WHERE h.id_horaire = ? AND t.id_compagnie = ?");
        $stmt->execute([$_GET['edit'], $_SESSION['company_id']]);
        $scheduleToEdit = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        $message = 'Erreur lors de la récupération de l\'horaire.';
        $message_type = 'error';
    }
}

$nom = htmlspecialchars($_SESSION['user_nom'] ?? 'Compagnie');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Horaires - <?php echo $nom; ?> - TransInter</title>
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
        .form-group select, .form-group input {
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
        .table-container {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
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
        .message {
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
        }
        .message.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .message.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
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
        
        .section-indicator {
            background-color: #003366;
            color: white;
            text-align: center;
            padding: 10px 0;
            margin-top: 30px;
        }
        
        .indicator-content {
            max-width: 1200px;
            margin: 0 auto;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="top-bar">
        <div class="logo">
            <img src="../app/core/Images/logo1.png" alt="TransInter">
        </div>
        <div class="welcome">
            Gestion des Horaires - <?php echo $nom; ?>
        </div>
        <div>
            <a href="dashboard.php" class="nav-link">Tableau de bord</a>
            <a href="buses.php" class="nav-link">Bus</a>
            <a href="routes.php" class="nav-link">Trajets</a>
            <a href="../logout.php" class="nav-link">Déconnexion</a>
        </div>
    </div>

    <div class="container">
        <div class="page-header">
            <h1>Gestion des Horaires</h1>
            <a href="dashboard.php" class="btn">← Retour au tableau de bord</a>
        </div>

        <?php if ($message): ?>
            <div class="message <?php echo $message_type; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <div class="form-container">
            <h2><?php echo $scheduleToEdit ? 'Modifier un Horaire' : 'Ajouter un Horaire'; ?></h2>
            <form method="POST">
                <?php if ($scheduleToEdit): ?>
                    <input type="hidden" name="id_horaire" value="<?php echo htmlspecialchars($scheduleToEdit['id_horaire']); ?>">
                    <input type="hidden" name="edit_schedule" value="1">
                <?php else: ?>
                    <input type="hidden" name="add_schedule" value="1">
                <?php endif; ?>
                
                <div class="form-group">
                    <label for="id_trajet">Trajet :</label>
                    <select id="id_trajet" name="id_trajet" required>
                        <option value="">Sélectionnez un trajet</option>
                        <?php foreach ($routes as $route): ?>
                            <option value="<?php echo $route['id_trajet']; ?>" <?php echo ($scheduleToEdit && $scheduleToEdit['id_trajet'] == $route['id_trajet']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($route['ville_depart'] . ' → ' . $route['ville_arrivee']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="heure_depart">Heure de départ :</label>
                    <input type="time" id="heure_depart" name="heure_depart" required value="<?php echo $scheduleToEdit ? htmlspecialchars($scheduleToEdit['heure_depart']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="heure_arrivee">Heure d'arrivée :</label>
                    <input type="time" id="heure_arrivee" name="heure_arrivee" required value="<?php echo $scheduleToEdit ? htmlspecialchars($scheduleToEdit['heure_arrivee']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="date">Date :</label>
                    <input type="date" id="date" name="date" required value="<?php echo $scheduleToEdit ? htmlspecialchars($scheduleToEdit['date']) : ''; ?>">
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn <?php echo $scheduleToEdit ? 'btn-warning' : 'btn-success'; ?>">
                        <?php echo $scheduleToEdit ? 'Modifier l\'Horaire' : 'Ajouter l\'Horaire'; ?>
                    </button>
                    <?php if ($scheduleToEdit): ?>
                        <a href="schedules.php" class="btn">Annuler</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <div class="table-container">
            <h2>Liste des Horaires</h2>
            <?php if (count($schedules) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Trajet</th>
                            <th>Heure de départ</th>
                            <th>Heure d'arrivée</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($schedules as $schedule): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($schedule['id_horaire']); ?></td>
                                <td><?php echo htmlspecialchars($schedule['ville_depart'] . ' → ' . $schedule['ville_arrivee']); ?></td>
                                <td><?php echo htmlspecialchars($schedule['heure_depart']); ?></td>
                                <td><?php echo htmlspecialchars($schedule['heure_arrivee']); ?></td>
                                <td><?php echo htmlspecialchars($schedule['date']); ?></td>
                                <td>
                                    <a href="schedules.php?edit=<?php echo $schedule['id_horaire']; ?>" class="btn btn-warning">Modifier</a>
                                    <form method="POST" style="display: inline;" onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer cet horaire ?')">
                                        <input type="hidden" name="delete_id" value="<?php echo $schedule['id_horaire']; ?>">
                                        <button type="submit" class="btn btn-danger">Supprimer</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>Aucun horaire enregistré pour le moment.</p>
            <?php endif; ?>
        </div>
    </div>
    
    <div class="section-indicator">
        <div class="indicator-content">
            Interface Compagnie - <?php echo $nom; ?> - Gestion des Horaires
        </div>
    </div>
</body>
</html>
