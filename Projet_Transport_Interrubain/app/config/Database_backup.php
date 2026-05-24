<?php
function getPDO(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        // Utiliser les constantes définies dans config.php
        $host = defined('DB_HOST') ? DB_HOST : (getenv('DB_HOST') ?: ($_ENV['DB_HOST'] ?? '127.0.0.1'));
        $name = defined('DB_NAME') ? DB_NAME : (getenv('DB_NAME') ?: ($_ENV['DB_NAME'] ?? 'u169849183_transinter'));
        $user = defined('DB_USER') ? DB_USER : (getenv('DB_USER') ?: ($_ENV['DB_USER'] ?? 'u169849183_u169849183_roo'));  // CORRIGÉ
        $pass = defined('DB_PASS') ? DB_PASS : (getenv('DB_PASS') ?: ($_ENV['DB_PASS'] ?? 'Rupla@2001'));
        $port = getenv('DB_PORT') ?: ($_ENV['DB_PORT'] ?? '3306');
        $charset = getenv('DB_CHARSET') ?: ($_ENV['DB_CHARSET'] ?? 'utf8mb4');
        $dsn = "mysql:host={$host};port={$port};dbname={$name};charset={$charset}";
        $options = [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES=>false];
        try {
            $pdo = new PDO($dsn, $user, $pass, $options);
        } catch (\PDOException $e) {
            // Afficher les erreurs PHP pour être sûr de voir le message
            ini_set('display_errors', 1);
            ini_set('display_startup_errors', 1);
            error_reporting(E_ALL);
            
            // Ne pas envoyer de code 500 tout de suite pour éviter la page d'erreur générique du navigateur
            // http_response_code(500); 
            
            echo '<div style="background-color: #f8d7da; color: #721c24; padding: 20px; border: 1px solid #f5c6cb; border-radius: 5px; font-family: sans-serif; margin: 20px;">';
            echo '<h3>Erreur de connexion à la base de données</h3>';
            echo '<p>Message : ' . htmlspecialchars($e->getMessage()) . '</p>';
            echo '<p>Hôte : ' . htmlspecialchars($host) . '</p>';
            echo '<p>Base : ' . htmlspecialchars($name) . '</p>';
            echo '<p>Utilisateur : ' . htmlspecialchars($user) . '</p>';
            echo '</div>';
            exit;
        }
    }
    return $pdo;
}