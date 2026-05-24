<?php
session_start();

// Enhanced error handling
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

try {
    // Vérifier si l'utilisateur est connecté en tant qu'agent ou secrétaire
    if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] !== 'agent' && $_SESSION['user_role'] !== 'secretaire' && $_SESSION['user_role'] !== 'secrétaire')) {
        header('Location: ../');
        exit;
    }

    // Charger la configuration de la base de données
    require_once __DIR__ . '/../app/config/config.php';
    require_once __DIR__ . '/../app/config/Database.php';
    
    // Initialiser la connexion à la base de données
    $conn = getPDO();
    
    // Vérifier si l'utilisateur est bloqué
    try {
        $stmt = $conn->prepare("SELECT statut FROM utilisateur WHERE id_utilisateur = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user && isset($user['statut']) && $user['statut'] == 0) {
            // User is blocked, destroy session and redirect to login
            session_destroy();
            header('Location: ../?error=blocked');
            exit;
        }
    } catch (Exception $e) {
        // If there's an error checking the status, allow access for now
        error_log("Error checking user status: " . $e->getMessage());
    }

    // Check if agent needs to change password first
    try {
        $stmt = $conn->prepare("SELECT force_password_change FROM utilisateur WHERE id_utilisateur = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user && $user['force_password_change']) {
            header('Location: force_password_change.php');
            exit;
        }
    } catch (Exception $e) {
        error_log("Error checking password change status: " . $e->getMessage());
    }

    // Récupérer l'ID de la compagnie de l'agent
    $agentCompany = null;
    try {
        $stmt = $conn->prepare("SELECT u.*, c.id_compagnie, c.nom as company_name FROM utilisateur u LEFT JOIN compagnie c ON u.id_compagnie = c.id_compagnie WHERE u.id_utilisateur = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $agentCompany = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$agentCompany || empty($agentCompany['id_compagnie'])) {
            // Show a message to the agent that they need to register their company
            $message = 'Vous n\'êtes pas encore affecté à une compagnie. Veuillez soumettre une demande de création de compagnie.';
            $messageType = 'info';
        }
        
        $company_id = $agentCompany['id_compagnie'] ?? null;
    } catch (Exception $e) {
        error_log("Error getting agent company: " . $e->getMessage());
        header('Location: dashboard.php');
        exit;
    }

    $nom = htmlspecialchars($_SESSION['user_nom'] ?? 'Agent');
    $companyName = htmlspecialchars($agentCompany['company_name'] ?? 'Compagnie');

    // Variables pour les messages
    $message = '';
    $messageType = '';

    // Gestion des onglets
    $tab = $_GET['tab'] ?? 'bus';

    echo "<!DOCTYPE html>
    <html lang='fr'>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <title>Gestion de la Compagnie - $nom - TransInter</title>
        <style>
            body { font-family: Arial, sans-serif; margin: 20px; }
            .header { background: #2c3e50; color: white; padding: 15px; border-radius: 5px; margin-bottom: 20px; }
            .tabs { display: flex; margin-bottom: 20px; }
            .tab-button { padding: 10px 20px; background: #eee; border: none; cursor: pointer; margin-right: 5px; }
            .tab-button.active { background: #2c3e50; color: white; }
            .content { padding: 20px; border: 1px solid #ddd; border-radius: 5px; }
            .alert { padding: 15px; margin-bottom: 20px; border-radius: 5px; }
            .alert-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
            .alert-error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
            .alert-info { background: #d1ecf1; color: #0c5460; border: 1px solid #bee5eb; }
        </style>
    </head>
    <body>
        <div class='header'>
            <h1><i class='fas fa-building'></i> Gestion de la Compagnie</h1>
            <p>Bienvenue, $nom - $companyName</p>
        </div>";

    if ($message) {
        $alertClass = 'alert-' . ($messageType ?: 'info');
        echo "<div class='alert $alertClass'>" . htmlspecialchars($message) . "</div>";
    }

    echo "<div class='tabs'>
            <button class='tab-button " . ($tab === 'bus' ? 'active' : '') . "' onclick=\"location.href='?tab=bus'\">Gestion des Bus</button>
            <button class='tab-button " . ($tab === 'route' ? 'active' : '') . "' onclick=\"location.href='?tab=route'\">Gestion des Trajets</button>
            <button class='tab-button " . ($tab === 'schedule' ? 'active' : '') . "' onclick=\"location.href='?tab=schedule'\">Gestion des Horaires</button>
          </div>
          
          <div class='content'>
            <h2>" . ucfirst($tab) . " Management</h2>
            <p>Contenu de l'onglet " . ucfirst($tab) . " - En construction</p>
            
            <h3>Informations système:</h3>
            <ul>
                <li>ID Utilisateur: " . $_SESSION['user_id'] . "</li>
                <li>Rôle: " . $_SESSION['user_role'] . "</li>
                <li>ID Compagnie: " . ($company_id ?: 'Non assigné') . "</li>
                <li>Connexion DB: ✅ Réussie</li>
            </ul>
          </div>
    </body>
    </html>";

} catch (Exception $e) {
    // Log the error
    error_log("Critical error in manage_company.php: " . $e->getMessage());
    
    // Display user-friendly error
    http_response_code(500);
    echo "<!DOCTYPE html>
    <html lang='fr'>
    <head>
        <meta charset='UTF-8'>
        <title>Erreur - TransInter</title>
        <style>
            body { font-family: Arial, sans-serif; margin: 50px; background: #f8f9fa; }
            .error-box { background: white; padding: 30px; border-radius: 10px; box-shadow: 0 0 20px rgba(0,0,0,0.1); text-align: center; }
            .error-icon { font-size: 60px; color: #dc3545; margin-bottom: 20px; }
            .error-title { color: #333; margin-bottom: 15px; }
            .error-message { color: #666; margin-bottom: 20px; }
            .back-button { background: #007bff; color: white; padding: 12px 25px; text-decoration: none; border-radius: 5px; }
        </style>
    </head>
    <body>
        <div class='error-box'>
            <div class='error-icon'>⚠️</div>
            <h1 class='error-title'>Service Temporairement Indisponible</h1>
            <p class='error-message'>Une erreur technique est survenue. Notre équipe technique a été notifiée et travaille à résoudre le problème.</p>
            <p class='error-message'>Veuillez réessayer dans quelques minutes.</p>
            <a href='../agent/agent_dashboard.php' class='back-button'>Retour au tableau de bord</a>
        </div>
    </body>
    </html>";
}
?>