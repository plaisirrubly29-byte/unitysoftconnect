<?php
session_start();
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
    exit;
}

if (!isset($_POST['course_id']) || !is_numeric($_POST['course_id'])) {
    echo json_encode(['success' => false, 'message' => 'ID de cours invalide']);
    exit;
}

$course_id = (int)$_POST['course_id'];

// Enregistrer le cours cible dans la session
$_SESSION['redirect_course_id'] = $course_id;

echo json_encode(['success' => true, 'message' => 'Cours cible enregistré']);
?>