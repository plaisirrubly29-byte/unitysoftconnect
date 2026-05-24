<?php
function getPDO(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        // First check if config.php has been loaded and constants are defined
        if (!defined('DB_HOST') || !defined('DB_NAME') || !defined('DB_USER')) {
            // Load config if not already loaded
            require_once __DIR__ . '/config.php';
        }
        
        // Use the constants from config.php - these should be the primary source
        if (defined('DB_HOST') && defined('DB_NAME') && defined('DB_USER')) {
            $host = DB_HOST;
            $name = DB_NAME;
            $user = DB_USER;
            $pass = defined('DB_PASS') ? DB_PASS : '';
        } else {
            // Fallback to environment variables or defaults - CORRIGÉ
            $host = getenv('DB_HOST') ?: ($_ENV['DB_HOST'] ?? '127.0.0.1');
            $name = getenv('DB_NAME') ?: ($_ENV['DB_NAME'] ?? 'u169849183_transinter');
            $user = getenv('DB_USER') ?: ($_ENV['DB_USER'] ?? 'u169849183_u169849183_roo');  // CORRIGÉ
            $pass = getenv('DB_PASS') ?: ($_ENV['DB_PASS'] ?? 'Rupla@2001');
        }
        $port = getenv('DB_PORT') ?: ($_ENV['DB_PORT'] ?? '3306');
        $charset = getenv('DB_CHARSET') ?: ($_ENV['DB_CHARSET'] ?? 'utf8mb4');
        $dsn = "mysql:host={$host};port={$port};dbname={$name};charset={$charset}";
        $options = [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES=>false];
        try {
            $pdo = new PDO($dsn, $user, $pass, $options);
        } catch (\PDOException $e) {
            // Log the error details for technicians
            $logMessage = "Database Connection Error: " . $e->getMessage();
            $logContext = "Host: {$host}, DB: {$name}, User: {$user}";
            
            // Use the existing ErrorLogger if available
            if (class_exists('ErrorLogger')) {
                \ErrorLogger::log($logMessage, 'DATABASE_ERROR', $logContext);
            } else {
                // Fallback logging to file
                $logFile = __DIR__ . '/../logs/database_errors.log';
                if (!file_exists(dirname($logFile))) {
                    mkdir(dirname($logFile), 0755, true);
                }
                error_log(date('Y-m-d H:i:s') . " - {$logMessage} - Context: {$logContext}" . PHP_EOL, 3, $logFile);
            }
            
            // Determine if we should show detailed error to user (for development) or generic message (for production)
            $isCLI = PHP_SAPI === 'cli';
            $httpHost = $_SERVER['HTTP_HOST'] ?? '';
            $isDevelopment = (defined('ENVIRONMENT') && constant('ENVIRONMENT') === 'development') || (!defined('ENVIRONMENT') && (strpos($httpHost, 'localhost') !== false || strpos($httpHost, '127.0.0.1') !== false));
            $isAdmin = isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
            
            if ($isCLI) {
                // In CLI mode, always show detailed error
                throw $e;
            } elseif ($isDevelopment || $isAdmin) {
                // In development or for admin users, show detailed error
                ini_set('display_errors', 1);
                ini_set('display_startup_errors', 1);
                error_reporting(E_ALL);
                
                echo '<div style="background-color: #f8d7da; color: #721c24; padding: 20px; border: 1px solid #f5c6cb; border-radius: 5px; font-family: sans-serif; margin: 20px;">';
                echo '<h3>Erreur de connexion à la base de données</h3>';
                echo '<p>Message : ' . htmlspecialchars($e->getMessage()) . '</p>';
                echo '<p>Hôte : ' . htmlspecialchars($host) . '</p>';
                echo '<p>Base : ' . htmlspecialchars($name) . '</p>';
                echo '<p>Utilisateur : ' . htmlspecialchars($user) . '</p>';
                echo '<p><strong>Solutions possibles :</strong><br/>- Vérifiez les identifiants dans app/config/config.php<br/>- Assurez-vous que l\'utilisateur MySQL existe<br/>- Vérifiez les paramètres Hostinger</p>';
                echo '</div>';
            } else {
                // In production for regular users, show generic message
                ini_set('display_errors', 0);
                error_reporting(E_ALL);
                
                // Redirect to error page
                http_response_code(500);
                header('Location: /Projet_Transport_Interrubain/app/views/errors/error.php?code=500');
                exit;
            }
        }
    }
    
    // Ensure we always return a PDO object or throw an exception
    if ($pdo === null) {
        throw new Exception('Failed to establish database connection');
    }
    
    return $pdo;
}