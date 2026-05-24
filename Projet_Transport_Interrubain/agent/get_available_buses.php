<?php
// Endpoint to fetch available buses for a specific route, date, and time range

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

if (!isset($_GET['trajet_id']) || !isset($_GET['date']) || !isset($_GET['heure_depart']) || !isset($_GET['heure_arrivee'])) {
    echo json_encode(['error' => 'Missing required parameters']);
    exit;
}

$trajet_id = intval($_GET['trajet_id']);
$date = $_GET['date'];
$heure_depart = $_GET['heure_depart'];
$heure_arrivee = $_GET['heure_arrivee'];

// Validate inputs
if ($trajet_id <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || 
    !preg_match('/^([0-1][0-9]|2[0-3]):[0-5][0-9]$/', $heure_depart) || 
    !preg_match('/^([0-1][0-9]|2[0-3]):[0-5][0-9]$/', $heure_arrivee)) {
    echo json_encode(['error' => 'Invalid parameters']);
    exit;
}

try {
    $conn = getPDO();
    
    // Get the company ID of the logged-in user (agent or secretary)
    $stmt = $conn->prepare("SELECT u.id_compagnie FROM utilisateur u WHERE u.id_utilisateur = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user || empty($user['id_compagnie'])) {
        echo json_encode(['error' => 'User does not belong to a company']);
        exit;
    }
    
    $company_id = $user['id_compagnie'];
    
    // Get all buses that belong to the company and are not already assigned to a conflicting schedule
    $stmt = $conn->prepare("SELECT v.id_vehicule, v.immatriculation, v.type, v.capacite
                           FROM vehicule v
                           WHERE v.id_compagnie = ?
                           AND v.id_vehicule NOT IN (
                               SELECT a.id_vehicule
                               FROM horaire h
                               JOIN affectation a ON h.id_trajet = a.id_trajet
                               WHERE h.date = ?
                               AND (
                                   (? BETWEEN h.heure_depart AND h.heure_arrivee) OR
                                   (? BETWEEN h.heure_depart AND h.heure_arrivee) OR
                                   (h.heure_depart BETWEEN ? AND ?) OR
                                   (h.heure_arrivee BETWEEN ? AND ?)
                               )
                           )
                           ORDER BY v.immatriculation");
    $stmt->execute([$company_id, $date, $heure_depart, $heure_arrivee, $heure_depart, $heure_arrivee, $heure_depart, $heure_arrivee]);
    $buses = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['buses' => $buses]);
} catch (Exception $e) {
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}