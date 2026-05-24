<?php
// Endpoint to fetch available seats for a specific reservation
// This includes the current seat of the reservation plus other free seats

header('Content-Type: application/json');

// Start session
session_start();

// Check if user is logged in as agent or secretary
if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] !== 'agent' && $_SESSION['user_role'] !== 'secretaire' && $_SESSION['user_role'] !== 'secrétaire')) {
    echo json_encode(['error' => 'Unauthorized access']);
    exit;
}

require_once __DIR__ . '/../../app/config/Database.php';

if (!isset($_GET['reservation_id'])) {
    echo json_encode(['error' => 'Missing reservation_id parameter']);
    exit;
}

$reservation_id = intval($_GET['reservation_id']);

// Validate reservation_id
if ($reservation_id <= 0) {
    echo json_encode(['error' => 'Invalid reservation_id parameter']);
    exit;
}

// Additional security check - ensure reservation_id is numeric
if (!is_numeric($_GET['reservation_id']) || $reservation_id != $_GET['reservation_id']) {
    echo json_encode(['error' => 'Invalid reservation_id parameter']);
    exit;
}

try {
    $conn = getPDO();
    
    // Get the reservation details to find the trip and current seat
    $stmt = $conn->prepare("SELECT r.id_siege as current_seat_id, t.id_trajet
                           FROM reservation r
                           JOIN trajet t ON r.id_trajet = t.id_trajet
                           WHERE r.id_reservation = ?");
    $stmt->execute([$reservation_id]);
    $reservation = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$reservation) {
        echo json_encode(['error' => 'Reservation not found']);
        exit;
    }
    
    // First, get the vehicle assigned to this route
    $stmt = $conn->prepare("SELECT a.id_vehicule FROM affectation a WHERE a.id_trajet = ? LIMIT 1");
    $stmt->execute([$reservation['id_trajet']]);
    $affectation = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$affectation) {
        // No vehicle assigned to this route
        echo json_encode(['seats' => []]);
        exit;
    }
    
    $vehicule_id = $affectation['id_vehicule'];
    
    // Get all seats for this vehicle, including the current seat and free seats
    $stmt = $conn->prepare("SELECT ps.id_siege, ps.numero_siege, ps.statut
                           FROM poste_siege ps
                           WHERE ps.id_vehicule = ?
                           AND (ps.statut = 'libre' OR ps.id_siege = ?)
                           ORDER BY ps.numero_siege");
    $stmt->execute([$vehicule_id, $reservation['current_seat_id']]);
    $seats = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['seats' => $seats]);
} catch (Exception $e) {
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
