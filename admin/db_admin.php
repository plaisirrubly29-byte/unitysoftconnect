<?php
require_once '../includes/db.php';

// Fonction pour obtenir tous les utilisateurs
function getAllUsers($pdo) {
    $stmt = $pdo->query("SELECT id, first_name, last_name, email, created_at, is_admin FROM users ORDER BY id");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Fonction pour obtenir tous les cours
function getAllCourses($pdo) {
    $stmt = $pdo->query("SELECT id, title, category, price_htg, level, created_at FROM courses ORDER BY id");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Fonction pour supprimer un utilisateur
function deleteUser($pdo, $userId) {
    // Ne pas permettre la suppression de l'administrateur principal
    $stmt = $pdo->prepare("SELECT is_admin FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    
    if ($user && $user['is_admin'] == 1) {
        // Vérifier s'il y a d'autres admins
        $stmt = $pdo->query("SELECT COUNT(*) as admin_count FROM users WHERE is_admin = 1");
        $result = $stmt->fetch();
        
        if ($result['admin_count'] <= 1) {
            return false; // Ne pas supprimer le dernier admin
        }
    }
    
    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
    return $stmt->execute([$userId]);
}

// Fonction pour supprimer un cours
function deleteCourse($pdo, $courseId) {
    $stmt = $pdo->prepare("DELETE FROM courses WHERE id = ?");
    return $stmt->execute([$courseId]);
}

// Fonction pour vérifier si un cours existe déjà
function courseExists($pdo, $title) {
    $stmt = $pdo->prepare("SELECT id FROM courses WHERE title = ?");
    $stmt->execute([$title]);
    return $stmt->fetch() !== false;
}

// Fonction pour promouvoir un utilisateur en admin
function promoteToAdmin($pdo, $userId) {
    $stmt = $pdo->prepare("UPDATE users SET is_admin = 1 WHERE id = ?");
    return $stmt->execute([$userId]);
}

// Fonction pour rétrograder un admin
function demoteAdmin($pdo, $userId) {
    // Vérifier s'il y a d'autres admins
    $stmt = $pdo->query("SELECT COUNT(*) as admin_count FROM users WHERE is_admin = 1 AND id != ?");
    $stmt->execute([$userId]);
    $result = $stmt->fetch();
    
    if ($result['admin_count'] < 1) {
        return false; // Ne pas rétrograder le dernier admin
    }
    
    $stmt = $pdo->prepare("UPDATE users SET is_admin = 0 WHERE id = ?");
    return $stmt->execute([$userId]);
}
?>