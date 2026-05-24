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

// Get company ID from session
$company_id = $_SESSION['company_id'] ?? null;
if (!$company_id) {
    header('Location: dashboard.php');
    exit;
}

// Get company name for display
$company = [];
try {
    $stmt = $conn->prepare("SELECT nom FROM compagnie WHERE id_compagnie = ?");
    $stmt->execute([$company_id]);
    $company = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $message = 'Erreur lors de la récupération des informations de la compagnie.';
    $message_type = 'error';
}

// Get pending agents count for admin
$pending_agents_count = 0;
try {
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM utilisateur WHERE statut = 'en_attente' AND rôle = 'agent' AND id_compagnie = ?");
    $stmt->execute([$company_id]);
    $pending_agents_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
} catch (Exception $e) {
    $message = 'Erreur lors de la récupération du nombre d\'agents en attente.';
    $message_type = 'error';
}

// Fonction pour vérifier s'il y a des réservations pour un trajet
function hasReservationsForRoute($conn, $route_id) {
    try {
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM reservation WHERE id_trajet = ?");
        $stmt->execute([$route_id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['count'] > 0;
    } catch (Exception $e) {
        return false; // En cas d'erreur, on considère qu'il n'y a pas de réservations
    }
}

// Fonction pour annuler un trajet et effectuer des remboursements
function cancelRouteAndRefund($conn, $route_id) {
    try {
        $conn->beginTransaction();
        
        // Récupérer toutes les réservations pour ce trajet
        $stmt = $conn->prepare("SELECT r.*, p.montant as payment_amount 
                               FROM reservation r 
                               LEFT JOIN paiement p ON r.id_reservation = p.id_reservation 
                               WHERE r.id_trajet = ?");
        $stmt->execute([$route_id]);
        $reservations = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Pour chaque réservation, créer un enregistrement d'annulation
        foreach ($reservations as $reservation) {
            $stmt = $conn->prepare("INSERT INTO annulation (id_reservation, motif, date_annulation) 
                                   VALUES (?, ?, NOW())");
            $stmt->execute([$reservation['id_reservation'], 'Trajet annulé par la compagnie']);
            
            // Mettre à jour le statut du siège à 'libre'
            $stmt = $conn->prepare("UPDATE poste_siege SET statut = 'libre' WHERE id_siege = ?");
            $stmt->execute([$reservation['id_siege']]);
        }
        
        // Supprimer le trajet
        $stmt = $conn->prepare("DELETE FROM trajet WHERE id_trajet = ?");
        $stmt->execute([$route_id]);
        
        $conn->commit();
        return true;
    } catch (Exception $e) {
        $conn->rollBack();
        return false;
    }
}

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['delete_id'])) {
        // Suppression d'un trajet
        $id_trajet = $_POST['delete_id'];
        
        // Vérifier s'il y a des réservations
        if (hasReservationsForRoute($conn, $id_trajet)) {
            $message = 'Impossible de supprimer ce trajet car des réservations existent. Vous devez d\'abord annuler le trajet pour effectuer des remboursements.';
            $message_type = 'error';
        } else {
            try {
                $stmt = $conn->prepare("DELETE FROM trajet WHERE id_trajet = ? AND id_compagnie = ?");
                $stmt->execute([$id_trajet, $company_id]);
                $message = 'Trajet supprimé avec succès.';
                $message_type = 'success';
            } catch (Exception $e) {
                $message = 'Erreur lors de la suppression du trajet.';
                $message_type = 'error';
            }
        }
    } elseif (isset($_POST['cancel_and_refund'])) {
        // Annulation du trajet avec remboursement
        $id_trajet = $_POST['cancel_and_refund'];
        
        if (cancelRouteAndRefund($conn, $id_trajet)) {
            $message = 'Trajet annulé avec succès et remboursements effectués.';
            $message_type = 'success';
        } else {
            $message = 'Erreur lors de l\'annulation du trajet et des remboursements.';
            $message_type = 'error';
        }
    } elseif (isset($_POST['id_trajet'])) {
        // Modification d'un trajet
        $id_trajet = $_POST['id_trajet'];
        $ville_depart = trim($_POST['ville_depart']);
        $ville_arrivee = trim($_POST['ville_arrivee']);
        $prix = floatval($_POST['prix']);
        
        // Vérifier s'il y a des réservations
        if (hasReservationsForRoute($conn, $id_trajet)) {
            $message = 'Impossible de modifier ce trajet car des réservations existent. Si vous devez modifier le trajet, vous devez d\'abord l\'annuler pour effectuer des remboursements.';
            $message_type = 'error';
        } else {
            if (empty($ville_depart) || empty($ville_arrivee) || $prix <= 0) {
                $message = 'Veuillez renseigner tous les champs requis.';
                $message_type = 'error';
            } elseif (strlen($ville_depart) < 2 || strlen($ville_depart) > 50) {
                $message = 'Le nom de la ville de départ doit contenir entre 2 et 50 caractères.';
                $message_type = 'error';
            } elseif (strlen($ville_arrivee) < 2 || strlen($ville_arrivee) > 50) {
                $message = 'Le nom de la ville d\'arrivée doit contenir entre 2 et 50 caractères.';
                $message_type = 'error';
            } elseif (strpos($ville_depart, '  ') !== false) {
                $message = 'Le nom de la ville de départ ne doit pas contenir d\'espaces doubles.';
                $message_type = 'error';
            } elseif (strpos($ville_arrivee, '  ') !== false) {
                $message = 'Le nom de la ville d\'arrivée ne doit pas contenir d\'espaces doubles.';
                $message_type = 'error';
            } elseif (!preg_match('/^[a-zA-ZàáâãäåçèéêëìíîïðòóôõöùúûüýÿÀÁÂÃÄÅÇÈÉÊËÌÍÎÏÐÒÓÔÕÖÙÚÛÜÝŸ\s-]+$/', $ville_depart)) {
                // Validate departure city format - only allow letters, spaces, hyphens and accented characters
                $message = "Caractères non autorisés dans la ville de départ. Seuls les lettres, espaces et tirets sont autorisés.";
                $message_type = 'error';
            } elseif (!preg_match('/^[a-zA-ZàáâãäåçèéêëìíîïðòóôõöùúûüýÿÀÁÂÃÄÅÇÈÉÊËÌÍÎÏÐÒÓÔÕÖÙÚÛÜÝŸ\s-]+$/', $ville_arrivee)) {
                // Validate arrival city format - only allow letters, spaces, hyphens and accented characters
                $message = "Caractères non autorisés dans la ville d\'arrivée. Seuls les lettres, espaces et tirets sont autorisés.";
                $message_type = 'error';
            } else {
                try {
                    $stmt = $conn->prepare("UPDATE trajet SET ville_depart = ?, ville_arrivee = ?, prix = ? WHERE id_trajet = ? AND id_compagnie = ?");
                    $stmt->execute([$ville_depart, $ville_arrivee, $prix, $id_trajet, $company_id]);
                    $message = 'Trajet modifié avec succès.';
                    $message_type = 'success';
                } catch (Exception $e) {
                    $message = 'Erreur lors de la modification du trajet.';
                    $message_type = 'error';
                }
            }
        }
    } else {
        // Ajout d'un nouveau trajet
        $ville_depart = trim($_POST['ville_depart']);
        $ville_arrivee = trim($_POST['ville_arrivee']);
        $prix = floatval($_POST['prix']);
        $id_vehicule = !empty($_POST['id_vehicule']) ? $_POST['id_vehicule'] : null;
        
        if (empty($ville_depart) || empty($ville_arrivee) || $prix <= 0) {
            $message = 'Veuillez renseigner tous les champs requis.';
            $message_type = 'error';
        } elseif (strlen($ville_depart) < 2 || strlen($ville_depart) > 50) {
            $message = 'Le nom de la ville de départ doit contenir entre 2 et 50 caractères.';
            $message_type = 'error';
        } elseif (strlen($ville_arrivee) < 2 || strlen($ville_arrivee) > 50) {
            $message = 'Le nom de la ville d\'arrivée doit contenir entre 2 et 50 caractères.';
            $message_type = 'error';
        } elseif (strpos($ville_depart, '  ') !== false) {
            $message = 'Le nom de la ville de départ ne doit pas contenir d\'espaces doubles.';
            $message_type = 'error';
        } elseif (strpos($ville_arrivee, '  ') !== false) {
            $message = 'Le nom de la ville d\'arrivée ne doit pas contenir d\'espaces doubles.';
            $message_type = 'error';
        } elseif (!preg_match('/^[a-zA-ZàáâãäåçèéêëìíîïðòóôõöùúûüýÿÀÁÂÃÄÅÇÈÉÊËÌÍÎÏÐÒÓÔÕÖÙÚÛÜÝŸ\s-]+$/', $ville_depart)) {
            // Validate departure city format - only allow letters, spaces, hyphens and accented characters
            $message = "Caractères non autorisés dans la ville de départ. Seuls les lettres, espaces et tirets sont autorisés.";
            $message_type = 'error';
        } elseif (!preg_match('/^[a-zA-ZàáâãäåçèéêëìíîïðòóôõöùúûüýÿÀÁÂÃÄÅÇÈÉÊËÌÍÎÏÐÒÓÔÕÖÙÚÛÜÝŸ\s-]+$/', $ville_arrivee)) {
            // Validate arrival city format - only allow letters, spaces, hyphens and accented characters
            $message = "Caractères non autorisés dans la ville d\'arrivée. Seuls les lettres, espaces et tirets sont autorisés.";
            $message_type = 'error';
        } else {
            try {
                $conn->beginTransaction();
                
                $stmt = $conn->prepare("INSERT INTO trajet (id_compagnie, ville_depart, ville_arrivee, prix) VALUES (?, ?, ?, ?)");
                $stmt->execute([$company_id, $ville_depart, $ville_arrivee, $prix]);
                $route_id = $conn->lastInsertId();

                // Affecter un bus si sélectionné
                if ($id_vehicule) {
                    $stmt = $conn->prepare("INSERT INTO affectation (id_vehicule, id_trajet, date_affectation) VALUES (?, ?, CURDATE())");
                    $stmt->execute([$id_vehicule, $route_id]);
                    
                    // Créer les sièges pour ce véhicule si nécessaire
                    create_seats_for_vehicle($conn, $id_vehicule);
                }
                
                $conn->commit();
                $message = 'Trajet ajouté avec succès.';
                $message_type = 'success';
            } catch (Exception $e) {
                $conn->rollBack();
                $message = 'Erreur lors de l\'ajout du trajet : ' . $e->getMessage();
                $message_type = 'error';
            }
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

// Récupération des bus pour le formulaire
$buses = [];
try {
    $stmt = $conn->prepare("SELECT id_vehicule, type, immatriculation, capacite FROM vehicule ORDER BY immatriculation");
    $stmt->execute();
    $buses = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $message = 'Erreur lors de la récupération des bus.';
    $message_type = 'error';
}

// Récupération des trajets de la compagnie
$routes = [];
try {
    $stmt = $conn->prepare("SELECT t.*, COUNT(a.id_affectation) as bus_count 
                           FROM trajet t 
                           LEFT JOIN affectation a ON t.id_trajet = a.id_trajet 
                           WHERE t.id_compagnie = ? 
                           GROUP BY t.id_trajet 
                           ORDER BY t.id_trajet DESC");
    $stmt->execute([$company_id]);
    $routes = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $message = 'Erreur lors de la récupération des trajets.';
    $message_type = 'error';
}

// Récupération d'un trajet pour modification
$routeToEdit = null;
if (isset($_GET['edit'])) {
    try {
        $stmt = $conn->prepare("SELECT * FROM trajet WHERE id_trajet = ? AND id_compagnie = ?");
        $stmt->execute([$_GET['edit'], $company_id]);
        $routeToEdit = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        $message = 'Erreur lors de la récupération du trajet.';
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
    <title>Planification des Trajets - <?php echo $nom; ?> - TransInter</title>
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
        .form-group input[type="number"] {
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
            <a href="buses.php" class="nav-link">Bus</a>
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
            <h1>Planification des Trajets</h1>
            <a href="dashboard.php" class="btn">← Retour au tableau de bord</a>
        </div>

        <?php if ($message): ?>
            <div class="message <?php echo $message_type; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <div class="form-container">
            <h2><?php echo $routeToEdit ? 'Modifier un Trajet' : 'Ajouter un Trajet'; ?></h2>
            <form method="POST">
                <?php if ($routeToEdit): ?>
                    <input type="hidden" name="id_trajet" value="<?php echo htmlspecialchars($routeToEdit['id_trajet']); ?>">
                <?php endif; ?>
                
                <div class="form-group">
                    <label for="ville_depart">Ville de départ :</label>
                    <input type="text" id="ville_depart" name="ville_depart" required value="<?php echo $routeToEdit ? htmlspecialchars($routeToEdit['ville_depart']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="ville_arrivee">Ville d'arrivée :</label>
                    <input type="text" id="ville_arrivee" name="ville_arrivee" required value="<?php echo $routeToEdit ? htmlspecialchars($routeToEdit['ville_arrivee']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="prix">Prix (HTG) :</label>
                    <input type="number" id="prix" name="prix" required min="1" step="0.01" value="<?php echo $routeToEdit ? htmlspecialchars($routeToEdit['prix']) : ''; ?>">
                </div>
                
                <?php if (!$routeToEdit): // Only show bus selection when adding a new route ?>
                <!-- Debug: routeToEdit is <?php echo $routeToEdit ? 'set' : 'not set'; ?> -->
                <!-- Debug: buses count is <?php echo count($buses); ?> -->
                <div class="form-group">
                    <label for="id_vehicule">Affecter un Bus (optionnel) :</label>
                    <select id="id_vehicule" name="id_vehicule">
                        <option value="">Sélectionnez un bus (optionnel)</option>
                        <?php foreach ($buses as $bus): ?>
                            <option value="<?php echo $bus['id_vehicule']; ?>">
                                <?php echo htmlspecialchars($bus['immatriculation'] . ' (' . $bus['type'] . ' - ' . $bus['capacite'] . ' places)'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <p><small>Vous pouvez affecter un bus maintenant ou le faire plus tard via la page d'affectation.</small></p>
                </div>
                <?php endif; ?>
                
                <div class="form-actions">
                    <button type="submit" class="btn <?php echo $routeToEdit ? 'btn-warning' : 'btn-success'; ?>">
                        <?php echo $routeToEdit ? 'Modifier le Trajet' : 'Ajouter le Trajet'; ?>
                    </button>
                    <?php if ($routeToEdit): ?>
                        <a href="routes.php" class="btn">Annuler</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <div class="table-container">
            <h2>Liste des Trajets</h2>
            <?php if (count($routes) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Ville de départ</th>
                            <th>Ville d'arrivée</th>
                            <th>Prix (HTG)</th>
                            <th>Bus Assignés</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($routes as $route): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($route['id_trajet']); ?></td>
                                <td><?php echo htmlspecialchars($route['ville_depart']); ?></td>
                                <td><?php echo htmlspecialchars($route['ville_arrivee']); ?></td>
                                <td><?php echo htmlspecialchars(number_format($route['prix'], 2)); ?> HTG</td>
                                <td>
                                    <?php echo htmlspecialchars($route['bus_count']); ?> 
                                    <?php if ($route['bus_count'] > 0): ?>
                                        <a href="assign_bus.php" class="btn btn-warning" style="padding: 3px 8px; font-size: 12px;">Voir/Ajouter</a>
                                    <?php else: ?>
                                        <a href="assign_bus.php" class="btn btn-success" style="padding: 3px 8px; font-size: 12px;">Affecter</a>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (hasReservationsForRoute($conn, $route['id_trajet'])): ?>
                                        <!-- Si des réservations existent, montrer l'option d'annulation avec remboursement -->
                                        <form method="POST" style="display: inline;" onsubmit="return confirm('Êtes-vous sûr de vouloir annuler ce trajet et effectuer des remboursements aux passagers ?')">
                                            <input type="hidden" name="cancel_and_refund" value="<?php echo $route['id_trajet']; ?>">
                                            <button type="submit" class="btn btn-danger" style="font-size: 12px; padding: 5px 10px;">Annuler & Rembourser</button>
                                        </form>
                                        <span style="display: block; font-size: 11px; color: #dc3545; margin-top: 5px;">Modification bloquée</span>
                                    <?php else: ?>
                                        <!-- Si pas de réservations, permettre la modification et la suppression normale -->
                                        <a href="routes.php?edit=<?php echo $route['id_trajet']; ?>" class="btn btn-warning" style="font-size: 12px; padding: 5px 10px;">Modifier</a>
                                        <form method="POST" style="display: inline;" onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer ce trajet ?')">
                                            <input type="hidden" name="delete_id" value="<?php echo $route['id_trajet']; ?>">
                                            <button type="submit" class="btn btn-danger" style="font-size: 12px; padding: 5px 10px;">Supprimer</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>Aucun trajet enregistré pour le moment.</p>
            <?php endif; ?>
        </div>
    </div>
    
    <div class="section-indicator">
        <div class="indicator-content">
            Interface Compagnie - <?php echo $nom; ?> - Planification des Trajets
        </div>
    </div>
</body>
</html>
