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

// Get company ID from session
$company_id = $_SESSION['company_id'] ?? null;

$message = '';
$message_type = '';

// Traitement du formulaire d'ajout/modification
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['delete_id'])) {
        // Suppression d'un véhicule
        try {
            if ($company_id && $_SESSION['user_role'] === 'compagnie') {
                // For company users, ensure they can only delete their own buses
                $stmt = $conn->prepare("DELETE FROM vehicule WHERE id_vehicule = ? AND id_compagnie = ?");
                $stmt->execute([$_POST['delete_id'], $company_id]);
            } else {
                // For admin users, allow deleting any bus
                $stmt = $conn->prepare("DELETE FROM vehicule WHERE id_vehicule = ?");
                $stmt->execute([$_POST['delete_id']]);
            }
            $message = 'Véhicule supprimé avec succès.';
            $message_type = 'success';
        } catch (Exception $e) {
            $message = 'Erreur lors de la suppression du véhicule.';
            $message_type = 'error';
        }
    } else {
        // Ajout ou modification d'un véhicule
        $type = trim($_POST['type']);
        $capacite = trim($_POST['capacite']);
        $immatriculation = trim($_POST['immatriculation']);
        $id_vehicule = !empty($_POST['id_vehicule']) ? $_POST['id_vehicule'] : null;
        
        if (empty($type) || empty($capacite) || empty($immatriculation)) {
            $message = 'Veuillez renseigner tous les champs requis.';
            $message_type = 'error';
        } else {
            try {
                if ($id_vehicule) {
                    // Modification
                    $stmt = $conn->prepare("UPDATE vehicule SET type = ?, capacite = ?, immatriculation = ? WHERE id_vehicule = ?");
                    $stmt->execute([$type, $capacite, $immatriculation, $id_vehicule]);
                    $message = 'Véhicule modifié avec succès.';
                } else {
                    // Ajout
                    // Check if company_id is available in session
                    $company_id = $_SESSION['company_id'] ?? null;
                    if ($company_id) {
                        $stmt = $conn->prepare("INSERT INTO vehicule (type, capacite, immatriculation, id_compagnie, id_agent) VALUES (?, ?, ?, ?, ?)");
                        $stmt->execute([$type, $capacite, $immatriculation, $company_id, $_SESSION['user_id']]);
                    } else {
                        $stmt = $conn->prepare("INSERT INTO vehicule (type, capacite, immatriculation) VALUES (?, ?, ?)");
                        $stmt->execute([$type, $capacite, $immatriculation]);
                    }
                    $message = 'Véhicule ajouté avec succès.';
                }
                $message_type = 'success';
            } catch (Exception $e) {
                $message = 'Erreur lors de l\'enregistrement du véhicule. Vérifiez que l\'immatriculation est unique.';
                $message_type = 'error';
            }
        }
    }
}

// Récupération des véhicules
$buses = [];
try {
    if ($company_id && $_SESSION['user_role'] === 'compagnie') {
        // For company users, now filter by company ID
        $stmt = $conn->prepare("SELECT v.*, COUNT(t.id_trajet) as trajet_count 
                               FROM vehicule v 
                               LEFT JOIN affectation a ON v.id_vehicule = a.id_vehicule 
                               LEFT JOIN trajet t ON a.id_trajet = t.id_trajet 
                               WHERE v.id_compagnie = ?
                               GROUP BY v.id_vehicule 
                               ORDER BY v.id_vehicule DESC");
        $stmt->execute([$company_id]);
        $buses = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        // For admin users, show all buses
        $stmt = $conn->prepare("SELECT v.*, COUNT(t.id_trajet) as trajet_count 
                               FROM vehicule v 
                               LEFT JOIN affectation a ON v.id_vehicule = a.id_vehicule 
                               LEFT JOIN trajet t ON a.id_trajet = t.id_trajet 
                               GROUP BY v.id_vehicule 
                               ORDER BY v.id_vehicule DESC");
        $stmt->execute();
        $buses = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (Exception $e) {
    $message = 'Erreur lors de la récupération des véhicules.';
    $message_type = 'error';
}

// Récupération d'un véhicule pour modification
$busToEdit = null;
if (isset($_GET['edit'])) {
    try {
        if ($company_id && $_SESSION['user_role'] === 'compagnie') {
            // For company users, ensure they can only edit their own buses
            $stmt = $conn->prepare("SELECT * FROM vehicule WHERE id_vehicule = ? AND id_compagnie = ?");
            $stmt->execute([$_GET['edit'], $company_id]);
        } else {
            // For admin users, allow editing any bus
            $stmt = $conn->prepare("SELECT * FROM vehicule WHERE id_vehicule = ?");
            $stmt->execute([$_GET['edit']]);
        }
        $busToEdit = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        $message = 'Erreur lors de la récupération du véhicule.';
        $message_type = 'error';
    }
}

$nom = htmlspecialchars($_SESSION['user_nom'] ?? 'Compagnie');

// Get company name for display
$company = [];
if ($company_id) {
    try {
        $stmt = $conn->prepare("SELECT nom FROM compagnie WHERE id_compagnie = ?");
        $stmt->execute([$company_id]);
        $company = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        $message = 'Erreur lors de la récupération des informations de la compagnie.';
        $message_type = 'error';
    }
}

// Get pending agents count for admin
$pending_agents_count = 0;
if ($_SESSION['user_role'] === 'admin') {
    try {
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM agent WHERE statut = 'en_attente'");
        $stmt->execute();
        $pending_agents_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    } catch (Exception $e) {
        $message = 'Erreur lors de la récupération du nombre d\'agents en attente.';
        $message_type = 'error';
    }
}

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Bus - <?php echo $nom; ?> - TransInter</title>
    <link rel="stylesheet" href="/Projet_Transport_Interrubain/public/assets/css/responsive.css">
    <link rel="stylesheet" href="/Projet_Transport_Interrubain/public/assets/css/high-dpi.css">
    <link rel="stylesheet" href="/Projet_Transport_Interrubain/public/assets/css/overflow-fix.css">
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
        .form-group input {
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
            <a href="dashboard.php" class="nav-link">Tableau de bord</a>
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
        <div class="page-header">
            <h1>Gestion des Bus</h1>
            <a href="dashboard.php" class="btn">← Retour au tableau de bord</a>
        </div>

        <?php if ($message): ?>
            <div class="message <?php echo $message_type; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <div class="form-container">
            <h2><?php echo $busToEdit ? 'Modifier un Bus' : 'Ajouter un Bus'; ?></h2>
            <form method="POST">
                <?php if ($busToEdit): ?>
                    <input type="hidden" name="id_vehicule" value="<?php echo htmlspecialchars($busToEdit['id_vehicule']); ?>">
                <?php endif; ?>
                
                <div class="form-group">
                    <label for="type">Type de véhicule :</label>
                    <input type="text" id="type" name="type" required value="<?php echo $busToEdit ? htmlspecialchars($busToEdit['type']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="capacite">Capacité (nombre de places) :</label>
                    <input type="number" id="capacite" name="capacite" required min="1" value="<?php echo $busToEdit ? htmlspecialchars($busToEdit['capacite']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="immatriculation">Immatriculation :</label>
                    <input type="text" id="immatriculation" name="immatriculation" required value="<?php echo $busToEdit ? htmlspecialchars($busToEdit['immatriculation']) : ''; ?>">
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn <?php echo $busToEdit ? 'btn-warning' : 'btn-success'; ?>">
                        <?php echo $busToEdit ? 'Modifier le Bus' : 'Ajouter le Bus'; ?>
                    </button>
                    <?php if ($busToEdit): ?>
                        <a href="buses.php" class="btn">Annuler</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <div class="table-container">
            <h2>Liste des Bus</h2>
            <?php if (count($buses) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Type</th>
                            <th>Capacité</th>
                            <th>Immatriculation</th>
                            <th>Trajets Assignés</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($buses as $bus): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($bus['id_vehicule']); ?></td>
                                <td><?php echo htmlspecialchars($bus['type']); ?></td>
                                <td><?php echo htmlspecialchars($bus['capacite']); ?> places</td>
                                <td><?php echo htmlspecialchars($bus['immatriculation']); ?></td>
                                <td><?php echo htmlspecialchars($bus['trajet_count']); ?></td>
                                <td>
                                    <a href="buses.php?edit=<?php echo $bus['id_vehicule']; ?>" class="btn btn-warning">Modifier</a>
                                    <form method="POST" style="display: inline;" onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer ce bus ?')">
                                        <input type="hidden" name="delete_id" value="<?php echo $bus['id_vehicule']; ?>">
                                        <button type="submit" class="btn btn-danger">Supprimer</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>Aucun bus enregistré pour le moment.</p>
            <?php endif; ?>
        </div>
    </div>
    
    <div class="section-indicator">
        <div class="indicator-content">
            Interface Compagnie - <?php echo $nom; ?> - Gestion des Bus
        </div>
    </div>
</body>
</html>
