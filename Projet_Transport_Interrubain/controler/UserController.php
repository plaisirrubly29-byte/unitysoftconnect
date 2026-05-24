<?php
// User Controller for TransInter Platform
require_once __DIR__ . '/../app/core/BaseController.php';

class UserController extends BaseController {
    
    public function index() {
        // Check if user is authenticated
        if (!$this->isAuthenticated()) {
            $this->redirect('/login');
            return;
        }
        
        // Render user dashboard view
        $this->renderView('user/dashboard', []);
    }
    
    public function browseTrips() {
        // Check if user is authenticated
        if (!$this->isAuthenticated()) {
            $this->redirect('/login');
            return;
        }
        
        // Render browse trips view
        $this->renderView('user/browse_trips', []);
    }
    
    public function searchTrips() {
        // Check if user is authenticated
        if (!$this->isAuthenticated()) {
            $this->redirect('/login');
            return;
        }
        
        // Render search trips view
        $this->renderView('user/search_trips', []);
    }
    
    public function makeReservation() {
        // Check if user is authenticated
        if (!$this->isAuthenticated()) {
            $this->redirect('/login');
            return;
        }
        
        // Render make reservation view
        $this->renderView('user/make_reservation', []);
    }
    
    public function myReservations() {
        // Check if user is authenticated
        if (!$this->isAuthenticated()) {
            $this->redirect('/login');
            return;
        }
        
        // Render my reservations view
        $this->renderView('user/my_reservations', []);
    }
    
    public function payment() {
        // Check if user is authenticated
        if (!$this->isAuthenticated()) {
            $this->redirect('/login');
            return;
        }
        
        // Render payment view
        $this->renderView('user/payment', []);
    }
}
?>