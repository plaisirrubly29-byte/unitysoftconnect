<?php
// Endpoint to fetch available schedules for a specific route
// This includes bus information for each schedule

header('Content-Type: application/json');

// Start session
session_start();

// Check if user is logged in as agent or secretary
if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] !== 'agent' && $_SESSION['user_role'] !== 'secretaire' && $_SESSION['user_role'] !== 'secrétaire')) {
    echo json_encode(['error' => 'Unauthorized access']);
    exit;
}

require_once __DIR__ . '/../app/config/config.php';
require_once __DIR__ . '/../app/config/Database.php';

// Validate trajet_id properly
if (!isset($_GET['trajet_id']) || !ctype_digit($_GET['trajet_id'])) {
    echo json_encode(['error' => 'Invalid trajet_id parameter']);
    exit;
}

$trajet_id = (int) $_GET['trajet_id'];

try {
    $conn = getPDO();
    
    // Get the route information
    $stmt = $conn->prepare("SELECT t.id_compagnie, t.ville_depart, t.ville_arrivee FROM trajet t WHERE t.id_trajet = ?");
    $stmt->execute([$trajet_id]);
    $route = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$route) {
        echo json_encode(['error' => 'Route not found']);
        exit;
    }
    
    // Get the company ID of the logged-in user
    $stmt = $conn->prepare("SELECT u.id_compagnie FROM utilisateur u WHERE u.id_utilisateur = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user || empty($user['id_compagnie'])) {
        echo json_encode(['error' => 'User does not belong to a company']);
        exit;
    }
    
    $company_id = $user['id_compagnie'];
    
    // Verify that the route belongs to the user's company
    if ($route['id_compagnie'] != $company_id) {
        echo json_encode(['error' => 'Unauthorized access to this route']);
        exit;
    }
    
    // Get available schedules for this route with bus information
    // Filter by user role - secretaries only see future dates
    $today = date('Y-m-d');
    
    if ($_SESSION['user_role'] === 'secretaire' || $_SESSION['user_role'] === 'secrétaire') {
        // For secretaries: only show schedules from today onwards
        $stmt = $conn->prepare("SELECT 
                               h.id_horaire,
                               h.date,
                               h.heure_depart,
                               h.heure_arrivee,
                               COALESCE(v.immatriculation, 'Non affecté') AS immatriculation,
                               COALESCE(v.type, '---') AS type_vehicule,
                               COALESCE(v.capacite, 0) AS nombre_places
                               FROM horaire h
                               LEFT JOIN affectation a ON h.id_trajet = a.id_trajet AND h.date = a.date_affectation
                               LEFT JOIN vehicule v ON a.id_vehicule = v.id_vehicule
                               WHERE h.id_trajet = ? 
                               AND h.date >= ?
                               ORDER BY h.date ASC, h.heure_depart ASC");
        $stmt->execute([$trajet_id, $today]);
    } else {
        // For agents: show all schedules (past and future)
        $stmt = $conn->prepare("SELECT 
                               h.id_horaire,
                               h.date,
                               h.heure_depart,
                               h.heure_arrivee,
                               COALESCE(v.immatriculation, 'Non affecté') AS immatriculation,
                               COALESCE(v.type, '---') AS type_vehicule,
                               COALESCE(v.capacite, 0) AS nombre_places
                               FROM horaire h
                               LEFT JOIN affectation a ON h.id_trajet = a.id_trajet AND h.date = a.date_affectation
                               LEFT JOIN vehicule v ON a.id_vehicule = v.id_vehicule
                               WHERE h.id_trajet = ? 
                               ORDER BY h.date ASC, h.heure_depart ASC");
        $stmt->execute([$trajet_id]);
    }
    
    $horaires = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['horaires' => $horaires]);
} catch (Exception $e) {
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}