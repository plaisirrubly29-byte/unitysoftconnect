<?php
session_start();

// Vérifier si l'utilisateur est connecté en tant qu'agent uniquement
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'agent') {
    header('Location: ../');
    exit;
}

// Check if the agent has a company assigned
require_once __DIR__ . '/../../app/config/Database.php';

try {
    $conn = getPDO();
    $stmt = $conn->prepare("SELECT u.*, c.id_compagnie, c.nom as company_name FROM utilisateur u LEFT JOIN compagnie c ON u.id_compagnie = c.id_compagnie WHERE u.id_utilisateur = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $agentCompany = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$agentCompany || empty($agentCompany['id_compagnie'])) {
        // Agent doesn't have a company, show dashboard with message
        $hasCompany = false;
        $companyName = 'Aucune compagnie assignée';
    } else {
        // Agent has a company, store company info
        $hasCompany = true;
        $companyName = $agentCompany['company_name'] ?? 'Compagnie';
    }
} catch (Exception $e) {
    // If there's an error, show dashboard with error message
    $hasCompany = false;
    $companyName = 'Erreur de chargement';
}

// If we reach this point, it means the agent doesn't have a company, so we show the dashboard
$nom = htmlspecialchars($_SESSION['user_nom'] ?? 'Agent');

// Include the dashboard layout
require_once __DIR__ . '/../../agent/app/views/agent_dashboard_without_company.php';
exit;
?>