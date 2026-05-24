<?php
session_start();

// Vérifier si l'utilisateur est connecté en tant que compagnie
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'compagnie') {
    header('Location: ../login_compagnie.php');
    exit;
}

require_once __DIR__ . '/../../app/config/Database.php';

// Initialiser la connexion à la base de données
$conn = getPDO();

// Récupérer les demandes d'inscription
try {
    $stmt = $conn->prepare("SELECT * FROM company_registration_requests WHERE status = 'pending' ORDER BY created_at DESC");
    $stmt->execute();
    $requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $error_message = 'Erreur lors de la récupération des demandes.';
}

$nom = htmlspecialchars($_SESSION['user_nom'] ?? 'Compagnie');
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="theme-color" content="#2c3e50">
    <title>Demandes d'Inscription - <?php echo $nom; ?> - TransInter</title>
    <link rel="stylesheet" href="/Projet_Transport_Interrubain/public/assets/css/responsive.css">
    <link rel="stylesheet" href="/Projet_Transport_Interrubain/public/assets/css/high-dpi.css">
    <link rel="stylesheet" href="/Projet_Transport_Interrubain/public/assets/css/overflow-fix.css">
    <style>
        .requests-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        
        .requests-table th, .requests-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        
        .requests-table th {
            background-color: #f2f2f2;
            font-weight: bold;
        }
        
        .requests-table tr:hover {
            background-color: #f5f5f5;
        }
        
        .status-pending {
            background-color: #fff3cd;
            padding: 5px 10px;
            border-radius: 4px;
            color: #856404;
        }
        
        .action-buttons {
            display: flex;
            gap: 10px;
        }
        
        .btn-approve {
            background-color: #28a745;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 4px;
            cursor: pointer;
        }
        
        .btn-reject {
            background-color: #dc3545;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 4px;
            cursor: pointer;
        }
        
        .btn-approve:hover {
            background-color: #218838;
        }
        
        .btn-reject:hover {
            background-color: #c82333;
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
            <a href="../logout.php" class="nav-link">Déconnexion</a>
        </div>
    </div>

    <div class="container">
        <div class="dashboard-header">
            <h1>Demandes d'Inscription pour Compagnies</h1>
            <p>Consultez et traitez les demandes d'inscription</p>
        </div>

        <?php if (isset($error_message)): ?>
            <div style="background: #f8d7da; color: #721c24; padding: 15px; border-radius: 4px; margin-bottom: 20px;">
                <?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>

        <?php if (empty($requests)): ?>
            <div style="background: #d1ecf1; color: #0c5460; padding: 15px; border-radius: 4px; margin-bottom: 20px; text-align: center;">
                Aucune demande d'inscription en attente.
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="requests-table">
                    <thead>
                        <tr>
                            <th>Nom de la Compagnie</th>
                            <th>Contact</th>
                            <th>Email</th>
                            <th>Téléphone</th>
                            <th>Date de Demande</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($requests as $request): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($request['company_name']); ?></td>
                                <td><?php echo htmlspecialchars($request['contact_person']); ?></td>
                                <td><?php echo htmlspecialchars($request['email']); ?></td>
                                <td><?php echo htmlspecialchars($request['phone']); ?></td>
                                <td><?php echo date('d/m/Y H:i', strtotime($request['created_at'])); ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="btn-approve" onclick="processRequest(<?php echo $request['id']; ?>, 'approve')">Approuver</button>
                                        <button class="btn-reject" onclick="processRequest(<?php echo $request['id']; ?>, 'reject')">Rejeter</button>
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td colspan="6">
                                    <strong>Adresse:</strong> <?php echo htmlspecialchars($request['address']); ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
    
    <div class="section-indicator">
        <div class="indicator-content">
            Demandes d'Inscription - <?php echo $nom; ?>
        </div>
    </div>
    
    <script>
        function processRequest(requestId, action) {
            if (confirm('Êtes-vous sûr de vouloir ' + (action === 'approve' ? 'approuver' : 'rejeter') + ' cette demande ?')) {
                // Send AJAX request to process the request
                var xhr = new XMLHttpRequest();
                xhr.open('POST', 'process_company_request.php', true);
                xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
                
                xhr.onreadystatechange = function() {
                    if (xhr.readyState === 4) {
                        if (xhr.status === 200) {
                            try {
                                var response = JSON.parse(xhr.responseText);
                                alert(response.message);
                                if (response.success) {
                                    // Reload the page to reflect changes
                                    location.reload();
                                }
                            } catch (e) {
                                alert('Erreur de traitement de la réponse.');
                            }
                        } else {
                            alert('Erreur de communication avec le serveur.');
                        }
                    }
                };
                
                xhr.send('request_id=' + requestId + '&action=' + action);
            }
        }
    </script>
</body>
</html>
