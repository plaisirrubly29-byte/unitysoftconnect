<?php
// Agent Controller for TransInter Platform
require_once __DIR__ . '/../app/core/BaseController.php';

class AgentController extends BaseController {
    
    public function index() {
        // Check if user is authenticated and is agent or secretary
        if (!$this->isAuthenticated() || 
            ($this->getUserRole() !== 'agent' && $this->getUserRole() !== 'secretaire' && $this->getUserRole() !== 'secrétaire')) {
            $this->redirect('/login');
            return;
        }
        
        // Determine which dashboard to show based on role
        if ($this->getUserRole() === 'agent') {
            $this->renderView('agent/agent_dashboard', []);
        } else {
            $this->renderView('agent/secretary_dashboard', []);
        }
    }
    
    public function assignBus() {
        // Check if user is authenticated and is agent
        if (!$this->isAuthenticated() || $this->getUserRole() !== 'agent') {
            $this->redirect('/login');
            return;
        }
        
        // Render assign bus view
        $this->renderView('agent/assign_bus', []);
    }
    
    public function manageEmployees() {
        // Check if user is authenticated and is agent
        if (!$this->isAuthenticated() || $this->getUserRole() !== 'agent') {
            $this->redirect('/login');
            return;
        }
        
        // Render manage employees view
        $this->renderView('agent/manage_employees', []);
    }
    
    public function manageReservations() {
        // Check if user is authenticated and is agent
        if (!$this->isAuthenticated() || $this->getUserRole() !== 'agent') {
            $this->redirect('/login');
            return;
        }
        
        // Render manage reservations view
        $this->renderView('agent/manage_reservations', []);
    }
    
    public function searchTrips() {
        // Check if user is authenticated
        if (!$this->isAuthenticated()) {
            $this->redirect('/login');
            return;
        }
        
        // Render search trips view
        $this->renderView('agent/search_trips', []);
    }
    
    public function reports() {
        // Check if user is authenticated
        if (!$this->isAuthenticated()) {
            $this->redirect('/login');
            return;
        }
        
        // Render reports view
        $this->renderView('agent/reports', []);
    }
    
    public function myReports() {
        // Check if user is authenticated
        if (!$this->isAuthenticated()) {
            $this->redirect('/login');
            return;
        }
        
        // Render my reports view
        $this->renderView('agent/my_reports', []);
    }
    
    public function getSeats() {
        // Check if user is authenticated
        if (!$this->isAuthenticated()) {
            $this->jsonResponse(['success' => false, 'error' => 'Non authentifié']);
        }
        
        // Handle seat data
        $this->jsonResponse(['success' => true, 'data' => []]);
    }
    
    public function getSeatsForReservation() {
        // Check if user is authenticated
        if (!$this->isAuthenticated()) {
            $this->jsonResponse(['success' => false, 'error' => 'Non authentifié']);
        }
        
        // Handle reservation seat data
        $this->jsonResponse(['success' => true, 'data' => []]);
    }
    
    public function initializeSeats() {
        // Check if user is authenticated
        if (!$this->isAuthenticated()) {
            $this->jsonResponse(['success' => false, 'error' => 'Non authentifié']);
        }
        
        // Handle seat initialization
        $this->jsonResponse(['success' => true, 'message' => 'Places initialisées']);
    }
}
?>