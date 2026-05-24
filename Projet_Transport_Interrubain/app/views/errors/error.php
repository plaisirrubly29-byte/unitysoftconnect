<?php
// Define a flag to indicate this is an error page being accessed properly
if (!defined('ERROR_PAGE_ACCESS')) {
    define('ERROR_PAGE_ACCESS', true);
}

// Safe configuration loading with fallback
$configLoaded = false;
$siteName = 'TransInter';
$siteUrl = '/Projet_Transport_Interrubain';

try {
    // Try to load configuration
    $configPath = __DIR__ . '/../../../app/config/config.php';
    if (file_exists($configPath)) {
        require_once $configPath;
        $configLoaded = true;
        
        // Set fallback values if constants are defined
        if (defined('SITE_NAME')) {
            $siteName = SITE_NAME;
        }
        if (defined('SITE_URL')) {
            $siteUrl = SITE_URL;
        }
    }
} catch (Exception $e) {
    // Configuration loading failed, use defaults
    error_log("Error loading config in error page: " . $e->getMessage());
}

// Récupérer le code d'erreur s'il est fourni
$errorCode = $_GET['code'] ?? 500;
$errorMessage = '';

switch ($errorCode) {
    case 404:
        $errorMessage = "Page non trouvée";
        break;
    case 403:
        $errorMessage = "Accès interdit";
        break;
    case 500:
    default:
        $errorCode = 500;
        $errorMessage = "Erreur interne du serveur";
        break;
}

// Check if session is started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $errorCode; ?> - <?php echo $errorMessage; ?> - <?php echo htmlspecialchars($siteName); ?></title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f8f9fa;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
        }
        
        .error-container {
            text-align: center;
            padding: 2rem;
            background: white;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            max-width: 500px;
        }
        
        .error-code {
            font-size: 4rem;
            color: #dc3545;
            margin: 0;
        }
        
        .error-message {
            font-size: 1.5rem;
            color: #6c757d;
            margin: 1rem 0;
        }
        
        .error-description {
            color: #495057;
            margin-bottom: 1.5rem;
        }
        
        .btn {
            display: inline-block;
            padding: 0.5rem 1rem;
            background-color: #007bff;
            color: white;
            text-decoration: none;
            border-radius: 4px;
            transition: background-color 0.3s;
        }
        
        .btn:hover {
            background-color: #0056b3;
        }
    </style>
</head>
<body>
    <div class="error-container">
        <h1 class="error-code"><?php echo $errorCode; ?></h1>
        <h2 class="error-message"><?php echo $errorMessage; ?></h2>
        <p class="error-description">
            <?php if ($errorCode == 404): ?>
                La page que vous recherchez n'existe pas ou a été déplacée.
            <?php elseif ($errorCode == 403): ?>
                Vous n'avez pas les autorisations nécessaires pour accéder à cette page.
            <?php else: ?>
                Une erreur est survenue lors du traitement de votre requête.
            <?php endif; ?>
        </p>
        <a href="<?php echo htmlspecialchars($siteUrl); ?>/" class="btn">Retour à l'accueil</a>
    </div>
</body>
</html>