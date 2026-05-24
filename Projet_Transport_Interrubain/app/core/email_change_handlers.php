<?php
/**
 * Email Change Handlers
 * Fonctions pour gérer les changements d'email avec invalidation de session
 */

require_once __DIR__ . '/EmailChangeSessionManager.php';

/**
 * Traite une mise à jour d'email avec invalidation de session
 */
function processEmailUpdateWithSessionInvalidation($userId, $newEmailData, $pdo = null) {
    return EmailChangeSessionManager::processEmailUpdate($userId, $newEmailData, $pdo);
}

/**
 * Vérifie l'unicité de l'email avant mise à jour
 */
function validateEmailUniqueness($email, $userId = null, $pdo = null) {
    return EmailChangeSessionManager::validateEmailUniqueness($email, $userId, $pdo);
}

/**
 * Middleware pour les formulaires de mise à jour d'email
 */
function handleEmailModificationRequest($postData, $pdo = null) {
    try {
        // Extraire les données nécessaires
        $userId = $postData['user_id'] ?? $_SESSION['user_id'] ?? null;
        $newEmail = $postData['email'] ?? null;
        
        if (!$userId || !$newEmail) {
            return [
                'success' => false,
                'message' => 'Données incomplètes pour la mise à jour de l\'email.'
            ];
        }
        
        // Vérifier l'unicité de l'email
        if (!validateEmailUniqueness($newEmail, $userId, $pdo)) {
            return [
                'success' => false,
                'message' => 'Cette adresse email est déjà utilisée par un autre utilisateur.'
            ];
        }
        
        // Traiter le changement d'email avec invalidation de session
        processEmailUpdateWithSessionInvalidation($userId, $newEmail, $pdo);
        
        // Si nous arrivons ici, c'est qu'il n'y a pas eu de changement d'email
        // ou que le traitement s'est bien passé
        return [
            'success' => true,
            'message' => 'Email mis à jour avec succès.'
        ];
        
    } catch (Exception $e) {
        return [
            'success' => false,
            'message' => $e->getMessage()
        ];
    }
}

/**
 * Génère un message d'avertissement pour le changement d'email
 */
function getEmailChangeWarning() {
    return "<div class='alert alert-info'>
        <i class='fas fa-info-circle'></i>
        <strong>Information importante :</strong> 
        Le changement d'adresse email invalidera votre session actuelle. 
        Vous devrez vous reconnecter avec votre nouvelle adresse email.
    </div>";
}

/**
 * Vérifie si un email a changé par rapport à la base de données
 */
function hasEmailChanged($userId, $newEmail, $pdo = null) {
    $manager = new EmailChangeSessionManager($pdo);
    $currentEmail = $manager->getCurrentUserEmail($userId);
    
    return $currentEmail !== null && 
           strtolower(trim($currentEmail)) !== strtolower(trim($newEmail));
}

/**
 * Wrapper pour la mise à jour d'email dans les contrôleurs
 */
function updateUserEmail($userId, $newEmail, $pdo = null) {
    try {
        $manager = new EmailChangeSessionManager($pdo);
        
        // Vérifier l'unicité
        if ($manager->isEmailAlreadyUsed($newEmail, $userId)) {
            throw new Exception('Cette adresse email est déjà utilisée.');
        }
        
        // Sauvegarder l'ancien email pour le log
        $oldEmail = $manager->getCurrentUserEmail($userId);
        
        // Mettre à jour l'email dans la base de données
        $stmt = $pdo->prepare("UPDATE utilisateur SET email = ? WHERE id_utilisateur = ?");
        $result = $stmt->execute([$newEmail, $userId]);
        
        if ($result) {
            // Gérer l'invalidation de session si l'email a changé
            $manager->handleEmailChange($userId, $newEmail, $oldEmail);
            return true;
        }
        
        return false;
        
    } catch (Exception $e) {
        error_log("Error updating user email: " . $e->getMessage());
        throw $e;
    }
}
?>