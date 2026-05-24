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
    
    // Récupérer les données du formulaire
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validation
    $errors = [];
    
    if (empty($full_name) || empty($email) || empty($password)) {
        $errors[] = "Veuillez remplir tous les champs obligatoires";
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Veuillez entrer un email valide";
    }
    
    if (strlen($password) < 8) {
        $errors[] = "Le mot de passe doit contenir au moins 8 caractères";
    }
    
    if ($password !== $confirm_password) {
        $errors[] = "Les mots de passe ne correspondent pas";
    }
    
    // Vérifier si l'email existe déjà
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        $errors[] = "Cet email est déjà utilisé";
    }
    
    if (!empty($errors)) {
        echo json_encode(['success' => false, 'message' => implode('. ', $errors)]);
        exit;
    }
    
    // Créer l'utilisateur
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    
    $stmt = $pdo->prepare("INSERT INTO users (first_name, last_name, email, password) VALUES (?, ?, ?, ?)");
    // Diviser le nom complet en prénom et nom
    $name_parts = explode(' ', $full_name, 2);
    $first_name = $name_parts[0];
    $last_name = isset($name_parts[1]) ? $name_parts[1] : '';
    if ($stmt->execute([$first_name, $last_name, $email, $hashed_password])) {
        $user_id = $pdo->lastInsertId();
        
        // Connexion automatique après inscription
        $_SESSION['user_id'] = $user_id;
        // S'assurer que le nom d'utilisateur n'est pas vide
        $_SESSION['username'] = trim($full_name) ?: 'Utilisateur';
        // Utiliser les 5 premières lettres du prénom + 3 chiffres aléatoires
        $short_first_name = substr(trim($name_parts[0]), 0, 5);
        $_SESSION['first_name'] = $short_first_name . rand(100, 999);
        $_SESSION['email'] = $email;
        $_SESSION['avatar'] = null;
        $_SESSION['is_admin'] = 0; // Par défaut, les nouveaux utilisateurs ne sont pas admins
        
        // Vérifier s'il faut rediriger vers une page d'inscription au cours
        $redirect_url = '/UnistySc_Website/dashboard.php';
        if (isset($_SESSION['redirect_course_id'])) {
            $redirect_course_id = $_SESSION['redirect_course_id'];
            unset($_SESSION['redirect_course_id']);
            $redirect_url = '/UnistySc_Website/pages/course_enrollment.php?course_id=' . $redirect_course_id;
        }
        
        echo json_encode(['success' => true, 'message' => 'Compte créé avec succès ! Bienvenue chez UnitySoftConnect.', 'redirect' => $redirect_url]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Erreur lors de la création du compte. Veuillez réessayer.']);
    }
    
} catch (Exception $e) {
    error_log("Erreur d'inscription: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Une erreur est survenue. Veuillez réessayer.']);
}
?>