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

// Récupérer les informations de la compagnie
try {
    $stmt = $conn->prepare("SELECT * FROM compagnie WHERE id_compagnie = ?");
    $stmt->execute([$_SESSION['company_id']]);
    $company = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$company) {
        header('Location: ../login_compagnie.php');
        exit;
    }
} catch (Exception $e) {
    $error_message = 'Erreur lors de la récupération des informations de la compagnie.';
}

// Variables pour les messages
$message = '';
$messageType = '';

// Validation d'un agent
if (isset($_GET['validate'])) {
    $agent_id = $_GET['validate'];
    try {
        // Vérifier si l'agent existe, est en attente et appartient à cette compagnie
        $stmt = $conn->prepare("SELECT u.*, av.token FROM utilisateur u 
                               LEFT JOIN agent_validation av ON u.id_utilisateur = av.id_agent
                               WHERE u.id_utilisateur = ? AND u.statut = 'en_attente' 
                               AND u.rôle = 'agent' AND u.id_compagnie = ?");
        $stmt->execute([$agent_id, $company['id_compagnie']]);
        $agent = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$agent) {
            $message = 'Agent non trouvé ou déjà traité.';
            $messageType = 'error';
        } else {
            // Activer l'agent
            $stmt = $conn->prepare("UPDATE utilisateur SET statut = 'actif' WHERE id_utilisateur = ?");
            $stmt->execute([$agent_id]);
            
            // Marquer la validation dans la table agent_validation
            if ($agent['token']) {
                $stmt = $conn->prepare("UPDATE agent_validation SET statut = 'valide' WHERE id_agent = ?");
                $stmt->execute([$agent_id]);
            }
            
            $message = "L'agent '{$agent['nom']}' a été activé avec succès.";
            $messageType = 'success';
        }
    } catch (Exception $e) {
        $message = 'Erreur lors de la validation de l\'agent : ' . $e->getMessage();
        $messageType = 'error';
    }
}

// Refus d'un agent
if (isset($_GET['refuse'])) {
    $agent_id = $_GET['refuse'];
    try {
        // Vérifier si l'agent existe, est en attente et appartient à cette compagnie
        $stmt = $conn->prepare("SELECT u.*, av.token FROM utilisateur u 
                               LEFT JOIN agent_validation av ON u.id_utilisateur = av.id_agent
                               WHERE u.id_utilisateur = ? AND u.statut = 'en_attente' 
                               AND u.rôle = 'agent' AND u.id_compagnie = ?");
        $stmt->execute([$agent_id, $company['id_compagnie']]);
        $agent = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$agent) {
            $message = 'Agent non trouvé ou déjà traité.';
            $messageType = 'error';
        } else {
            // Refuser l'agent
            $stmt = $conn->prepare("UPDATE utilisateur SET statut = 'refuse' WHERE id_utilisateur = ?");
            $stmt->execute([$agent_id]);
            
            // Marquer le refus dans la table agent_validation
            if ($agent['token']) {
                $stmt = $conn->prepare("UPDATE agent_validation SET statut = 'refuse' WHERE id_agent = ?");
                $stmt->execute([$agent_id]);
            }
            
            $message = "L'agent '{$agent['nom']}' a été refusé.";
            $messageType = 'success';
        }
    } catch (Exception $e) {
        $message = 'Erreur lors du refus de l\'agent : ' . $e->getMessage();
        $messageType = 'error';
    }
}

// Récupération des agents en attente pour cette compagnie
$pendingAgents = [];
try {
    $stmt = $conn->query("SELECT u.*, av.date_expiration FROM utilisateur u 
                         LEFT JOIN agent_validation av ON u.id_utilisateur = av.id_agent
                         WHERE u.statut = 'en_attente' AND u.rôle = 'agent' 
                         AND u.id_compagnie = {$company['id_compagnie']} 
                         ORDER BY u.nom");
    $pendingAgents = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $message = 'Erreur lors de la récupération des agents en attente : ' . $e->getMessage();
    $messageType = 'error';
}

$nom = htmlspecialchars($_SESSION['user_nom'] ?? 'Compagnie');
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="theme-color" content="#2c3e50">
    <title>Validation des Agents - <?php echo $nom; ?> - TransInter</title>
    <link rel="stylesheet" href="/Projet_Transport_Interrubain/public/assets/css/responsive.css">
    <link rel="stylesheet" href="/Projet_Transport_Interrubain/public/assets/css/high-dpi.css">
    <link rel="stylesheet" href="/Projet_Transport_Interrubain/public/assets/css/overflow-fix.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .pending-agents-section {
            background: white;
            border-radius: 8px;
            padding: 20px;
            margin-top: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .pending-agents-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        .pending-agents-header h2 {
            color: #003366;
            margin: 0;
        }
        .agent-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        .agent-table th, .agent-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }
        .agent-table th {
            background-color: #f8f9fa;
            font-weight: 600;
        }
        .status-badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: bold;
        }
        .status-pending {
            background-color: #fff3cd;
            color: #856404;
        }
        .action-buttons .btn-text {
            padding: 5px 10px;
            margin-right: 5px;
            text-decoration: none;
            border-radius: 4px;
            font-size: 14px;
        }
        .btn-validate {
            background-color: #28a745;
            color: white;
        }
        .btn-refuse {
            background-color: #dc3545;
            color: white;
        }
        .btn-validate:hover, .btn-refuse:hover {
            opacity: 0.8;
        }
        .no-agents {
            text-align: center;
            padding: 40px;
            color: #6c757d;
        }
        .expiration-info {
            font-size: 12px;
            color: #6c757d;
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
            <a href="validate_agents.php" class="nav-link">Validation Agents</a>
            <a href="../logout.php" class="nav-link">Déconnexion</a>
        </div>
    </div>

    <div class="container">
        <div class="dashboard-header">
            <h1>Validation des Agents</h1>
            <p>Gérez les agents en attente de validation pour votre compagnie</p>
        </div>

        <?php if (isset($message) && $message): ?>
            <div class="alert alert-<?php echo $messageType; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <div class="pending-agents-section">
            <div class="pending-agents-header">
                <h2><i class="fas fa-user-clock"></i> Agents en attente de validation</h2>
            </div>
            
            <?php if ($pendingAgents): ?>
                <div class="table-responsive">
                    <table class="agent-table">
                        <thead>
                            <tr>
                                <th>Nom</th>
                                <th>Email</th>
                                <th>Date d'expiration</th>
                                <th>Statut</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pendingAgents as $agent): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($agent['nom']); ?></td>
                                    <td><?php echo htmlspecialchars($agent['email']); ?></td>
                                    <td>
                                        <?php if ($agent['date_expiration']): ?>
                                            <span class="expiration-info">
                                                <?php echo date('d/m/Y H:i', strtotime($agent['date_expiration'])); ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="expiration-info">Non défini</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="status-badge status-pending">En attente</span>
                                    </td>
                                    <td class="action-buttons">
                                        <a href="?validate=<?php echo $agent['id_utilisateur']; ?>" 
                                           class="btn-text btn-validate" 
                                           onclick="return confirm('Êtes-vous sûr de vouloir valider cet agent ?')">
                                            <i class="fas fa-check"></i> Valider
                                        </a>
                                        <a href="?refuse=<?php echo $agent['id_utilisateur']; ?>" 
                                           class="btn-text btn-refuse" 
                                           onclick="return confirm('Êtes-vous sûr de vouloir refuser cet agent ?')">
                                            <i class="fas fa-times"></i> Refuser
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="no-agents">
                    <i class="fas fa-user-clock fa-3x" style="margin-bottom: 15px;"></i>
                    <h3>Aucun agent en attente de validation</h3>
                    <p>Il n'y a actuellement aucun agent en attente de validation pour votre compagnie.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <div class="section-indicator">
        <div class="indicator-content">
            Validation des Agents - <?php echo $nom; ?>
        </div>
    </div>
</body>
</html>
