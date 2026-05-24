<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/certificate_helpers.php';

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Récupérer l'ID du cours depuis l'URL
$course_id = isset($_GET['course_id']) ? (int)$_GET['course_id'] : 0;

if ($course_id <= 0) {
    header('Location: user_dashboard.php');
    exit();
}

// Vérifier si l'utilisateur est inscrit à ce cours et a payé
try {
    $stmt = $pdo->prepare("
        SELECT c.*, ce.enrollment_date, ce.payment_status 
        FROM courses c 
        JOIN course_enrollments ce ON c.id = ce.course_id 
        WHERE c.id = ? AND ce.user_id = ? AND ce.payment_status = 'completed'
    ");
    $stmt->execute([$course_id, $user_id]);
    $course = $stmt->fetch();
    
    if (!$course) {
        die("Vous n'êtes pas autorisé à accéder à ce cours ou le paiement n'est pas confirmé.");
    }
} catch (Exception $e) {
    die("Erreur lors de la vérification de l'inscription : " . $e->getMessage());
}

// Vérifier si l'utilisateur a déjà un certificat pour ce cours
try {
    $stmt = $pdo->prepare("SELECT * FROM course_certificates WHERE user_id = ? AND course_id = ?");
    $stmt->execute([$user_id, $course_id]);
    $existingCertificate = $stmt->fetch();
    
    if ($existingCertificate) {
        // Rediriger vers la page d'affichage du certificat
        header("Location: view_certificate.php?certificate_id=" . $existingCertificate['id']);
        exit();
    }
} catch (Exception $e) {
    // Continuer si erreur de vérification
}

// Vérifier si l'utilisateur a terminé le cours
$isCompleted = isCourseCompleted($pdo, $user_id, $course_id);

if (!$isCompleted) {
    die("Vous n'avez pas encore terminé ce cours. Veuillez terminer tous les quiz requis.");
}

// Calculer le score moyen des quiz
$averageScore = calculateAverageQuizScore($pdo, $user_id, $course_id);

// Obtenir les informations des signatures
$instructorSignature = getSignatureInfo($pdo, 'instructor');
$ceoSignature = getSignatureInfo($pdo, 'ceo');

// Générer un code de certificat unique
$certificateCode = generateCertificateCode();

// Commencer une transaction
$pdo->beginTransaction();

try {
    // Insérer le certificat dans la base de données
    $stmt = $pdo->prepare("
        INSERT INTO course_certificates (user_id, course_id, quiz_score, certificate_code) 
        VALUES (?, ?, ?, ?)
    ");
    $stmt->execute([$user_id, $course_id, $averageScore, $certificateCode]);
    $certificate_id = $pdo->lastInsertId();
    
    // Mettre à jour le statut d'achèvement du cours
    $stmt = $pdo->prepare("
        INSERT OR REPLACE INTO course_completions (user_id, course_id, completion_status, completed_at) 
        VALUES (?, ?, 'completed', datetime('now'))
    ");
    $stmt->execute([$user_id, $course_id]);
    
    // Valider la transaction
    $pdo->commit();
    
    // Rediriger vers la page d'affichage du certificat
    header("Location: view_certificate.php?certificate_id=" . $certificate_id);
    exit();
    
} catch (Exception $e) {
    // Annuler la transaction en cas d'erreur
    $pdo->rollback();
    die("Erreur lors de la génération du certificat : " . $e->getMessage());
}
?>