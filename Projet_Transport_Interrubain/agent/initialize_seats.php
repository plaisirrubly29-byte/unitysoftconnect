<?php
session_start();

// Vérifier si l'utilisateur est connecté en tant qu'agent (pas secrétaire)
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'agent') {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

require_once __DIR__ . '/../../app/config/Database.php';

// Initialiser la connexion à la base de données
$conn = getPDO();

// Récupérer l'ID de la compagnie de l'agent
$agentCompany = null;
try {
    $stmt = $conn->prepare("SELECT u.*, c.id_compagnie FROM utilisateur u LEFT JOIN compagnie c ON u.id_compagnie = c.id_compagnie WHERE u.id_utilisateur = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $agentCompany = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$agentCompany || empty($agentCompany['id_compagnie'])) {
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Company not found']);
        exit;
    }
    
    $company_id = $agentCompany['id_compagnie'];
} catch (Exception $e) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Database error']);
    exit;
}

// Initialiser les sièges pour un véhicule
if (isset($_POST['initialize_seats']) && isset($_POST['vehicle_id'])) {
    $vehicle_id = intval($_POST['vehicle_id']);
    $seats_count = intval($_POST['seats_count']);
    
    if ($seats_count <= 0 || $seats_count > 100) {
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Invalid seat count']);
        exit;
    }
    
    try {
        // Vérifier que le véhicule appartient à la compagnie de l'agent
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM vehicule v 
                               JOIN affectation a ON v.id_vehicule = a.id_vehicule 
                               JOIN trajet t ON a.id_trajet = t.id_trajet 
                               WHERE v.id_vehicule = ? AND t.id_compagnie = ?");
        $stmt->execute([$vehicle_id, $company_id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result['count'] == 0) {
            header('Content-Type: application/json');
            echo json_encode(['error' => 'Vehicle not found or not authorized']);
            exit;
        }
        
        // Vérifier si les sièges existent déjà
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM poste_siege WHERE id_vehicule = ?");
        $stmt->execute([$vehicle_id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result['count'] > 0) {
            header('Content-Type: application/json');
            echo json_encode(['error' => 'Seats already initialized for this vehicle']);
            exit;
        }
        
        // Insérer les sièges
        $stmt = $conn->prepare("INSERT INTO poste_siege (id_vehicule, numero_siege, statut) VALUES (?, ?, 'libre')");
        
        for ($i = 1; $i <= $seats_count; $i++) {
            $stmt->execute([$vehicle_id, $i]);
        }
        
        header('Content-Type: application/json');
        echo json_encode(['success' => 'Seats initialized successfully']);
        exit;
    } catch (Exception $e) {
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
        exit;
    }
}

header('Content-Type: application/json');
echo json_encode(['error' => 'Invalid request']);
exit;
?>
