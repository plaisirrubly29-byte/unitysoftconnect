<?php
session_start();

// Vérifier si l'utilisateur est connecté en tant que compagnie
require_once __DIR__ . '/../app/core/EmailNotification.php';
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'compagnie') {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Accès non autorisé.']);
    exit;
}

require_once __DIR__ . '/../../app/config/Database.php';

// Vérifier que la requête est une requête POST AJAX
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée.']);
    exit;
}

// Récupérer les données POST
$request_id = $_POST['request_id'] ?? null;
$action = $_POST['action'] ?? null; // 'approve' or 'reject'

// Validation
if (!$request_id || !$action || !in_array($action, ['approve', 'reject'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Paramètres invalides.']);
    exit;
}

try {
    $conn = getPDO();
    
    // Vérifier si la demande existe et est en attente
    $stmt = $conn->prepare("SELECT * FROM company_registration_requests WHERE id = ? AND status = 'pending'");
    $stmt->execute([$request_id]);
    $request = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$request) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Demande introuvable ou déjà traitée.']);
        exit;
    }
    
    // Mettre à jour le statut de la demande
    $new_status = ($action === 'approve') ? 'approved' : 'rejected';
    $stmt = $conn->prepare("UPDATE company_registration_requests SET status = ? WHERE id = ?");
    $stmt->execute([$new_status, $request_id]);
    
    // Si l'action est 'approve', créer la compagnie dans la table compagnie
    if ($action === 'approve') {
        $stmt = $conn->prepare("INSERT INTO compagnie (nom, adresse, telephone, email) VALUES (?, ?, ?, ?)");
        $stmt->execute([
            $request['company_name'],
            $request['address'],
            $request['phone'],
            $request['email']
        ]);
                
        // Envoyer un email à la compagnie avec les détails de connexion
        EmailNotification::sendCompanyApprovedNotification([
            'company_name' => $request['company_name'],
            'email' => $request['email']
        ]);
    }
    
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'message' => 'Demande ' . ($action === 'approve' ? 'approuvée' : 'rejetée') . ' avec succès.'
    ]);
    
} catch (Exception $e) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Erreur lors du traitement de la demande.']);
}
