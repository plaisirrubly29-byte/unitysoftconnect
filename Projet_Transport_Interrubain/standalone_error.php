<?php
// Standalone Error Page - No external dependencies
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

// Safe session handling
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $errorCode; ?> - <?php echo $errorMessage; ?> - TransInter</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
        }
        
        .error-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            padding: 40px;
            text-align: center;
            max-width: 500px;
            width: 100%;
        }
        
        .error-code {
            font-size: 5rem;
            font-weight: 800;
            color: #e74c3c;
            margin-bottom: 10px;
            text-shadow: 3px 3px 6px rgba(0, 0, 0, 0.1);
        }
        
        .error-message {
            font-size: 1.8rem;
            color: #2c3e50;
            margin-bottom: 20px;
            font-weight: 600;
        }
        
        .error-description {
            color: #7f8c8d;
            margin-bottom: 30px;
            font-size: 1.1rem;
            line-height: 1.6;
        }
        
        .btn {
            display: inline-block;
            padding: 15px 30px;
            background: linear-gradient(135deg, #3498db, #2980b9);
            color: white;
            text-decoration: none;
            border-radius: 50px;
            font-weight: 600;
            font-size: 1.1rem;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(52, 152, 219, 0.3);
        }
        
        .btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(52, 152, 219, 0.4);
            background: linear-gradient(135deg, #2980b9, #2573a7);
        }
        
        .home-icon {
            margin-right: 10px;
        }
        
        @media (max-width: 576px) {
            .error-code {
                font-size: 3.5rem;
            }
            
            .error-message {
                font-size: 1.4rem;
            }
            
            .error-container {
                padding: 30px 20px;
            }
        }
    </style>
</head>
<body>
    <div class="error-container">
        <div class="error-code"><?php echo $errorCode; ?></div>
        <div class="error-message"><?php echo $errorMessage; ?></div>
        
        <div class="error-description">
            <?php if ($errorCode == 404): ?>
                La page que vous recherchez n'existe pas ou a été déplacée.
            <?php elseif ($errorCode == 403): ?>
                Vous n'avez pas les autorisations nécessaires pour accéder à cette page.
            <?php else: ?>
                Une erreur est survenue lors du traitement de votre requête. Notre équipe technique a été notifiée.
            <?php endif; ?>
        </div>
        
        <a href="/Projet_Transport_Interrubain/" class="btn">
            <span class="home-icon">🏠</span>
            Retour à l'accueil
        </a>
    </div>
</body>
</html>