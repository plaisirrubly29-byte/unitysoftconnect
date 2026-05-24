<?php
session_start();

// Vérifier si l'utilisateur est connecté et est admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: /Projet_Transport_Interrubain/');
    exit;
}

require_once __DIR__ . '/../app/core/ErrorLogger.php';

// Handle clearing logs
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['clear_logs'])) {
    ErrorLogger::clearLog();
    $message = 'Logs have been cleared successfully.';
}

// Get the last 100 lines from the log
$logLines = ErrorLogger::getLastLines(100);

$nom = htmlspecialchars($_SESSION['user_nom'] ?? 'Administrateur');
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Erreurs Système - Admin TransInter</title>
    <!-- Load admin CSS first, then responsive CSS to ensure admin styles take precedence -->
    <link rel="stylesheet" href="/Projet_Transport_Interrubain/public/assets/css/admin.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="/Projet_Transport_Interrubain/public/assets/css/responsive.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="/Projet_Transport_Interrubain/public/assets/css/high-dpi.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="/Projet_Transport_Interrubain/public/assets/css/overflow-fix.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .log-container {
            background-color: #f8f8f8;
            border: 1px solid #ddd;
            border-radius: 4px;
            padding: 15px;
            height: 500px;
            overflow-y: auto;
            font-family: 'Courier New', monospace;
            font-size: 14px;
            white-space: pre-wrap;
        }
        .error-line {
            color: #cc0000;
        }
        .warning-line {
            color: #ff9900;
        }
        .info-line {
            color: #0066cc;
        }
    </style>
</head>
<body>
    <div class="dashboard-wrapper">
        <?php include 'includes/navbar.php'; ?>
        
        <main class="dashboard-main">
        <div class="admin-container">
            <div class="admin-card">
                <div class="admin-card-header">
                    <h2><i class="fas fa-exclamation-triangle"></i> Erreurs Système</h2>
                </div>
                
                <?php if (isset($message)): ?>
                    <div class="alert alert-success">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>
                
                <div class="controls">
                    <form method="post" style="display: inline;">
                        <button type="submit" name="clear_logs" class="btn btn-danger" 
                                onclick="return confirm('Êtes-vous sûr de vouloir effacer tous les journaux ?')">Effacer les journaux</button>
                    </form>
                    <button class="btn btn-primary" onclick="location.reload()">Actualiser</button>
                </div>
                
                <div class="log-container" id="logContainer">
                    <?php if (empty($logLines)): ?>
                        Aucune erreur trouvée. Tout fonctionne correctement !
                    <?php else: ?>
                        <?php foreach (array_reverse($logLines) as $line): ?>
                            <?php
                            $line = htmlspecialchars($line);
                            if (strpos($line, 'ERROR:') !== false || strpos($line, 'DATABASE_ERROR:') !== false) {
                                $line = '<span class="error-line">' . $line . '</span>';
                            } elseif (strpos($line, 'WARNING:') !== false) {
                                $line = '<span class="warning-line">' . $line . '</span>';
                            } elseif (strpos($line, 'INFO:') !== false) {
                                $line = '<span class="info-line">' . $line . '</span>';
                            }
                            echo $line;
                            ?>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>
    </div>
    

</body>
</html>