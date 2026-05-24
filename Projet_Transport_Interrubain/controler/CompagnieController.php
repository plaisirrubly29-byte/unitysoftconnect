<?php
// Compagnie Controller for TransInter Platform
require_once __DIR__ . '/../app/core/BaseController.php';

class CompagnieController extends BaseController {
    
    public function index() {
        // Check if user is authenticated and is compagnie
        if (!$this->isAuthenticated() || $this->getUserRole() !== 'compagnie') {
            $this->redirect('/login');
            return;
        }
        
        // Render compagnie dashboard view
        $this->renderView('compagnie/dashboard', []);
    }
    
    public function buses() {
        // Check if user is authenticated and is compagnie
        if (!$this->isAuthenticated() || $this->getUserRole() !== 'compagnie') {
            $this->redirect('/login');
            return;
        }
        
        // Render buses view
        $this->renderView('compagnie/buses', []);
    }
    
    public function routes() {
        // Check if user is authenticated and is compagnie
        if (!$this->isAuthenticated() || $this->getUserRole() !== 'compagnie') {
            $this->redirect('/login');
            return;
        }
        
        // Render routes view
        $this->renderView('compagnie/routes', []);
    }
    
    public function schedules() {
        // Check if user is authenticated and is compagnie
        if (!$this->isAuthenticated() || $this->getUserRole() !== 'compagnie') {
            $this->redirect('/login');
            return;
        }
        
        // Render schedules view
        $this->renderView('compagnie/schedules', []);
    }
    
    public function manageStaff() {
        // Check if user is authenticated and is compagnie
        if (!$this->isAuthenticated() || $this->getUserRole() !== 'compagnie') {
            $this->redirect('/login');
            return;
        }
        
        // Render manage staff view
        $this->renderView('compagnie/manage_staff', []);
    }
    
    public function reports() {
        // Check if user is authenticated and is compagnie
        if (!$this->isAuthenticated() || $this->getUserRole() !== 'compagnie') {
            $this->redirect('/login');
            return;
        }
        
        // Render reports view
        $this->renderView('compagnie/reports', []);
    }
    
    public function secretaryReports() {
        // Check if user is authenticated and is compagnie
        if (!$this->isAuthenticated() || $this->getUserRole() !== 'compagnie') {
            $this->redirect('/login');
            return;
        }
        
        // Render secretary reports view
        $this->renderView('compagnie/secretary_reports', []);
    }
    
    public function assignBus() {
        // Check if user is authenticated and is compagnie
        if (!$this->isAuthenticated() || $this->getUserRole() !== 'compagnie') {
            $this->redirect('/login');
            return;
        }
        
        // Render assign bus view
        $this->renderView('compagnie/assign_bus', []);
    }
    
    public function assignDriver() {
        // Check if user is authenticated and is compagnie
        if (!$this->isAuthenticated() || $this->getUserRole() !== 'compagnie') {
            $this->redirect('/login');
            return;
        }
        
        // Render assign driver view
        $this->renderView('compagnie/assign_driver', []);
    }
    
    public function validateAgents() {
        // Check if user is authenticated and is compagnie
        if (!$this->isAuthenticated() || $this->getUserRole() !== 'compagnie') {
            $this->redirect('/login');
            return;
        }
        
        // Render validate agents view
        $this->renderView('compagnie/validate_agents', []);
    }
    
    public function companyRegistrationRequests() {
        // Check if user is authenticated and is compagnie
        if (!$this->isAuthenticated() || $this->getUserRole() !== 'compagnie') {
            $this->redirect('/login');
            return;
        }
        
        // Render company registration requests view
        $this->renderView('compagnie/company_registration_requests', []);
    }
    
    public function processCompanyRequest() {
        // Check if user is authenticated and is compagnie
        if (!$this->isAuthenticated() || $this->getUserRole() !== 'compagnie') {
            $this->redirect('/login');
            return;
        }
        
        // Handle company request processing
        $this->jsonResponse(['success' => true, 'message' => 'Requête traitée']);
    }
}
?>