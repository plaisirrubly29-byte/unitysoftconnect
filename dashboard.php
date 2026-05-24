<?php
session_start();
$path_prefix = '';
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

// Rediriger vers le bon dashboard en fonction du rôle
if (isset($_SESSION['is_admin']) && $_SESSION['is_admin'] == 1) {
    header('Location: admin/dashboard.php');
    exit;
} else {
    header('Location: dashboard/user_dashboard.php');
    exit;
}

$username = isset($_SESSION['username']) ? $_SESSION['username'] : 'Utilisateur';
$avatar = isset($_SESSION['avatar']) ? $_SESSION['avatar'] : '';

