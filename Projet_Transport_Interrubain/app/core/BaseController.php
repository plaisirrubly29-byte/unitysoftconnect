<?php
// Base Controller for TransInter Platform
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/Database.php';

class BaseController {
    protected $db;
    
    public function __construct() {
        $this->initDatabase();
    }
    
    private function initDatabase() {
        try {
            $this->db = getPDO();
        } catch (PDOException $e) {
            error_log("Database connection failed: " . $e->getMessage());
            die("Erreur de connexion à la base de données.");
        }
    }
    
    protected function renderView($view, $data = []) {
        extract($data);
        include __DIR__ . "/../views/" . $view . ".php";
    }
    
    protected function redirect($url) {
        header("Location: " . SITE_URL . $url);
        exit();
    }
    
    protected function jsonResponse($data, $statusCode = 200) {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit();
    }
    
    protected function isAuthenticated() {
        return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
    }
    
    protected function getUserRole() {
        return isset($_SESSION['user_role']) ? $_SESSION['user_role'] : null;
    }
}
?>