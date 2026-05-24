<?php
/**
 * Session Management Middleware
 * À inclure dans les pages nécessitant une gestion automatique de session
 */

require_once __DIR__ . '/AutoSessionManager.php';

// Vérifier et gérer la session automatiquement
$sessionValid = AutoSessionManager::checkAndManageSession();

// Si la session n'est pas valide et qu'on est sur une page protégée
if (!$sessionValid && strpos($_SERVER['REQUEST_URI'], '/admin/') !== false) {
    // Rediriger vers la page de connexion
    header('Location: /Projet_Transport_Interrubain/');
    exit;
}

// Pour les pages publiques, on continue normalement
?>