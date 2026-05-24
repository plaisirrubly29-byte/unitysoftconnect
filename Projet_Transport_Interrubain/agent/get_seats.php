<?php
// Endpoint to fetch available seats for a specific schedule

header('Content-Type: application/json');

// Start session
session_start();

// Check if user is logged in as agent or secretary
if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] !== 'agent' && $_SESSION['user_role'] !== 'secretaire' && $_SESSION['user_role'] !== 'secrétaire')) {
    echo json_encode(['error' => 'Unauthorized access']);
    exit;
}

require_once __DIR__ . '/../../app/config/Database.php';

if (!isset($_GET['horaire_id'])) {
    echo json_encode(['error' => 'Missing horaire_id parameter']);
    exit;
}

$horaire_id = intval($_GET['horaire_id']);

// Validate horaire_id
if ($horaire_id <= 0) {
    echo json_encode(['error' => 'Invalid horaire_id parameter']);
    exit;
}

// Additional security check - ensure horaire_id is numeric
if (!is_numeric($_GET['horaire_id']) || $horaire_id != $_GET['horaire_id']) {
    echo json_encode(['error' => 'Invalid horaire_id parameter']);
    exit;
}

try {
    $conn = getPDO();
    
    // First, get the schedule details to verify it belongs to the company
    $stmt = $conn->prepare("SELECT h.id_horaire, h.id_trajet, t.id_compagnie
                           FROM horaire h
                           JOIN trajet t ON h.id_trajet = t.id_trajet
                           WHERE h.id_horaire = ?");
    $stmt->execute([$horaire_id]);
    $horaire = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$horaire) {
        // Schedule not found
        echo json_encode(['error' => 'Schedule not found']);
        exit;
    }
    
    // Verify that the schedule belongs to the secretary's company
    $stmt = $conn->prepare("SELECT u.id_compagnie FROM utilisateur u WHERE u.id_utilisateur = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user || $user['id_compagnie'] != $horaire['id_compagnie']) {
        echo json_encode(['error' => 'Unauthorized access to this schedule']);
        exit;
    }
    
    // Get the vehicle assigned to this route
    $stmt = $conn->prepare("SELECT a.id_vehicule FROM affectation a WHERE a.id_trajet = ? LIMIT 1");
    $stmt->execute([$horaire['id_trajet']]);
    $affectation = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$affectation) {
        // No vehicle assigned to this route
        echo json_encode(['seats' => []]);
        exit;
    }
    
    $vehicule_id = $affectation['id_vehicule'];
    
    // Get available seats for the vehicle assigned to this route
    // Get the schedule date to check for conflicts
    $stmt = $conn->prepare("SELECT date FROM horaire WHERE id_horaire = ?");
    $stmt->execute([$horaire_id]);
    $schedule_date = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($schedule_date) {
        // Exclude seats that are already reserved for this specific date and route
        $stmt = $conn->prepare("SELECT ps.id_siege, ps.numero_siege, ps.statut
                               FROM poste_siege ps
                               WHERE ps.id_vehicule = ? 
                               AND ps.statut = 'libre'
                               AND ps.id_siege NOT IN (
                                   SELECT r.id_siege 
                                   FROM reservation r 
                                   JOIN horaire h ON r.id_trajet = h.id_trajet
                                   WHERE r.id_trajet = ? 
                                   AND h.date = ?
                               )
                               ORDER BY ps.numero_siege");
        $stmt->execute([$vehicule_id, $horaire['id_trajet'], $schedule_date['date']]);
    } else {
        // Fallback: get all free seats for the vehicle
        $stmt = $conn->prepare("SELECT ps.id_siege, ps.numero_siege, ps.statut
                               FROM poste_siege ps
                               WHERE ps.id_vehicule = ? 
                               AND ps.statut = 'libre'
                               ORDER BY ps.numero_siege");
        $stmt->execute([$vehicule_id]);
    }
    
    $seats = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['seats' => $seats]);
} catch (Exception $e) {
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
