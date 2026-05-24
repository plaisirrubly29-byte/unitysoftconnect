<?php
// Endpoint to fetch available seats for a specific route

header('Content-Type: application/json');

// Start session
session_start();

// Check if user is logged in as secretary only
if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] !== 'secretaire' && $_SESSION['user_role'] !== 'secrétaire')) {
    echo json_encode(['error' => 'Unauthorized access']);
    exit;
}

require_once __DIR__ . '/../../app/config/Database.php';

if (!isset($_GET['trajet_id'])) {
    echo json_encode(['error' => 'Missing trajet_id parameter']);
    exit;
}

$trajet_id = intval($_GET['trajet_id']);

// Validate trajet_id
if ($trajet_id <= 0) {
    echo json_encode(['error' => 'Invalid trajet_id parameter']);
    exit;
}

// Additional security check - ensure trajet_id is numeric
if (!is_numeric($_GET['trajet_id']) || $trajet_id != $_GET['trajet_id']) {
    echo json_encode(['error' => 'Invalid trajet_id parameter']);
    exit;
}

try {
    $conn = getPDO();
    
    // Get available seats for this route
    $stmt = $conn->prepare("SELECT ps.id_siege, ps.numero_siege 
                           FROM poste_siege ps
                           JOIN affectation a ON ps.id_vehicule = a.id_vehicule
                           WHERE a.id_trajet = ? AND ps.statut = 'libre'
                           ORDER BY ps.numero_siege");
    $stmt->execute([$trajet_id]);
    $seats = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['seats' => $seats]);
} catch (Exception $e) {
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
