<?php
require_once '../includes/db.php';
session_start();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$post_id = $input['post_id'] ?? null;
$user_id = $_SESSION['user_id'] ?? null;

if (!$post_id) {
    echo json_encode(['success' => false, 'message' => 'ID article manquant']);
    exit;
}

// Vérifier si l'utilisateur a déjà liké (si connecté) ou via IP
$ip_address = $_SERVER['REMOTE_ADDR'];
$already_liked = false;

try {
    if ($user_id) {
        $stmt = $pdo->prepare("SELECT id FROM blog_likes WHERE post_id = ? AND user_id = ?");
        $stmt->execute([$post_id, $user_id]);
    } else {
        $stmt = $pdo->prepare("SELECT id FROM blog_likes WHERE post_id = ? AND ip_address = ? AND user_id IS NULL");
        $stmt->execute([$post_id, $ip_address]);
    }

    if ($stmt->fetch()) {
        // Déjà liké -> on enlève le like (toggle)
        if ($user_id) {
            $pdo->prepare("DELETE FROM blog_likes WHERE post_id = ? AND user_id = ?")->execute([$post_id, $user_id]);
        } else {
            $pdo->prepare("DELETE FROM blog_likes WHERE post_id = ? AND ip_address = ? AND user_id IS NULL")->execute([$post_id, $ip_address]);
        }
        $action = 'unliked';
    } else {
        // Pas encore liké -> on ajoute
        if ($user_id) {
            $pdo->prepare("INSERT INTO blog_likes (post_id, user_id) VALUES (?, ?)")->execute([$post_id, $user_id]);
        } else {
            $pdo->prepare("INSERT INTO blog_likes (post_id, ip_address) VALUES (?, ?)")->execute([$post_id, $ip_address]);
        }
        $action = 'liked';
    }

    // Récupérer le nouveau nombre de likes
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM blog_likes WHERE post_id = ?");
    $countStmt->execute([$post_id]);
    $new_count = $countStmt->fetchColumn();

    echo json_encode(['success' => true, 'action' => $action, 'count' => $new_count]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Erreur base de données']);
}
