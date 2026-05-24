<?php
session_start();
header('Content-Type: application/json');

require_once '../includes/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
    exit;
}

try {
    // Check if $pdo is available
    if (!isset($pdo)) {
        throw new Exception("Erreur de connexion à la base de données");
    }
    
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    // Validation basique
    if (empty($email) || empty($password)) {
        echo json_encode(['success' => false, 'message' => 'Veuillez remplir tous les champs']);
        exit;
    }
    
    // Prepare statement to fetch user
    $stmt = $pdo->prepare("SELECT id, first_name, last_name, email, password, avatar, is_admin FROM users WHERE email = ? LIMIT 1");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    
    $valid = false;
    if ($user) {
        $stored = (string)$user['password'];
        $hasHash = (strpos($stored, '$2y$') === 0) || (strpos($stored, '$2a$') === 0) || (strpos($stored, '$2b$') === 0) || (strpos($stored, '$argon2') === 0);
        if ($hasHash) {
            $valid = password_verify($password, $stored);
        } else {
            $valid = hash_equals($stored, $password);
            if ($valid) {
                $newHash = password_hash($password, PASSWORD_DEFAULT);
                $upd = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                $upd->execute([$newHash, $user['id']]);
                $user['password'] = $newHash;
            }
        }
    }
    
    if ($valid) {
        // Connexion réussie
        $_SESSION['user_id'] = $user['id'];
        // S'assurer que le nom d'utilisateur n'est pas vide
        $_SESSION['username'] = trim($user['first_name'] . ' ' . $user['last_name']) ?: 'Utilisateur';
        // Utiliser les 5 premières lettres du prénom + 3 chiffres aléatoires
        $short_first_name = substr(trim($user['first_name']), 0, 5);
        $_SESSION['first_name'] = $short_first_name . rand(100, 999);
        $_SESSION['email'] = $user['email'];
        $_SESSION['avatar'] = $user['avatar'];
        $_SESSION['is_admin'] = $user['is_admin'];
        
        // Déterminer le chemin de base
        $base_path = dirname(dirname($_SERVER['SCRIPT_NAME']));
        if ($base_path === '/') {
            $base_path = '';
        }
        
        // Vérifier s'il faut rediriger vers une page d'inscription au cours
        $redirect_url = $base_path . '/dashboard.php';
        
        // Si l'utilisateur est admin, rediriger vers le dashboard admin
        if ($user['is_admin'] == 1) {
            $redirect_url = $base_path . '/admin/dashboard.php';
        } else if (isset($_SESSION['redirect_course_id'])) {
            $redirect_course_id = $_SESSION['redirect_course_id'];
            unset($_SESSION['redirect_course_id']);
            $redirect_url = $base_path . '/pages/course_enrollment.php?course_id=' . $redirect_course_id;
        }
        
        echo json_encode(['success' => true, 'message' => 'Connexion réussie', 'redirect' => $redirect_url]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Email ou mot de passe incorrect']);
    }
    
} catch (Exception $e) {
    error_log("Erreur de connexion: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Une erreur est survenue. Veuillez réessayer.']);
}
?>