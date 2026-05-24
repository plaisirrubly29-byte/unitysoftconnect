<?php
// Admin Controller for TransInter Platform
require_once __DIR__ . '/../app/core/BaseController.php';

class AdminController extends BaseController {
    
    public function index() {
        // Check if user is authenticated and is admin
        if (!$this->isAuthenticated() || $this->getUserRole() !== 'admin') {
            $this->redirect('/login');
            return;
        }
        
        // Render admin dashboard view
        $this->renderView('admin/dashboard', []);
    }
    
    public function users() {
        // Check if user is authenticated and is admin
        if (!$this->isAuthenticated() || $this->getUserRole() !== 'admin') {
            $this->redirect('/login');
            return;
        }
        
        // Get users from database
        try {
            $stmt = $this->db->prepare("SELECT id_utilisateur, nom, email, rôle, statut FROM utilisateur ORDER BY nom");
            $stmt->execute();
            $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Error getting users: " . $e->getMessage());
            $users = [];
        }
        
        // Render users view with data
        $this->renderView('admin/users', ['users' => $users]);
    }
    
    public function companies() {
        // Check if user is authenticated and is admin
        if (!$this->isAuthenticated() || $this->getUserRole() !== 'admin') {
            $this->redirect('/login');
            return;
        }
        
        // Get companies from database
        try {
            $stmt = $this->db->prepare("SELECT id_compagnie, nom, adresse, telephone, email, statut FROM compagnie ORDER BY nom");
            $stmt->execute();
            $companies = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Error getting companies: " . $e->getMessage());
            $companies = [];
        }
        
        // Render companies view with data
        $this->renderView('admin/companies', ['companies' => $companies]);
    }
    
    public function settings() {
        // Check if user is authenticated and is admin
        if (!$this->isAuthenticated() || $this->getUserRole() !== 'admin') {
            $this->redirect('/login');
            return;
        }
        
        // Render settings view
        $this->renderView('admin/settings', []);
    }
    
    public function reports() {
        // Check if user is authenticated and is admin
        if (!$this->isAuthenticated() || $this->getUserRole() !== 'admin') {
            $this->redirect('/login');
            return;
        }
        
        // Render reports view
        $this->renderView('admin/reports', []);
    }
    
    public function viewErrors() {
        // Check if user is authenticated and is admin
        if (!$this->isAuthenticated() || $this->getUserRole() !== 'admin') {
            $this->redirect('/login');
            return;
        }
        
        // Get error logs
        $errorLogs = [];
        $logFile = __DIR__ . '/../../logs/error.log';
        if (file_exists($logFile)) {
            $errorLogs = file($logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            // Get last 50 lines
            $errorLogs = array_slice($errorLogs, -50);
        }
        
        // Render error logs view
        $this->renderView('admin/view_errors', ['errorLogs' => $errorLogs]);
    }
}
?>