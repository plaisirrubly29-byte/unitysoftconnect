<?php
session_start();
require_once 'includes/db.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
    exit;
}

// Récupérer et valider les données
$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$company = trim($_POST['company'] ?? '');
$position = trim($_POST['position'] ?? '');
$message = trim($_POST['message'] ?? '');
$rating = (int)($_POST['rating'] ?? 5);

// Validation
$errors = [];

if (empty($name)) {
    $errors[] = 'Le nom est requis';
}

if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Un email valide est requis';
}

if (empty($message)) {
    $errors[] = 'Le message est requis';
}

if (strlen($message) < 10) {
    $errors[] = 'Le message doit contenir au moins 10 caractères';
}

if ($rating < 1 || $rating > 5) {
    $errors[] = 'La note doit être entre 1 et 5';
}

if (!empty($errors)) {
    echo json_encode(['success' => false, 'message' => implode(', ', $errors)]);
    exit;
}

// Protection contre le spam (simple vérification de fréquence)
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM testimonials WHERE email = ? AND created_at > datetime('now', '-1 hour')");
    $stmt->execute([$email]);
    $recentCount = $stmt->fetch()['count'];
    
    if ($recentCount > 0) {
        echo json_encode(['success' => false, 'message' => 'Vous avez déjà soumis un témoignage récemment. Veuillez attendre avant de soumettre un nouveau témoignage.']);
        exit;
    }
} catch (Exception $e) {
    error_log("Erreur lors de la vérification anti-spam: " . $e->getMessage());
}

// Insérer le témoignage
try {
    $stmt = $pdo->prepare("INSERT INTO testimonials (name, email, company, position, message, rating, status) VALUES (?, ?, ?, ?, ?, ?, 'pending')");
    $stmt->execute([$name, $email, $company, $position, $message, $rating]);
    
    echo json_encode([
        'success' => true, 
        'message' => 'Merci pour votre témoignage ! Il sera publié après modération.'
    ]);
    
} catch (Exception $e) {
    error_log("Erreur lors de l'insertion du témoignage: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Une erreur est survenue. Veuillez réessayer.']);
}
?>