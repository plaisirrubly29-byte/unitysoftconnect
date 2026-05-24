<?php
require_once 'oauth_config.php';

session_start();

// Générer l'URL de connexion Google
$params = [
    'response_type' => 'code',
    'client_id' => GOOGLE_CLIENT_ID,
    'redirect_uri' => GOOGLE_REDIRECT_URL,
    'scope' => 'https://www.googleapis.com/auth/userinfo.email https://www.googleapis.com/auth/userinfo.profile',
    'access_type' => 'offline',
    'prompt' => 'consent'
];

$auth_url = 'https://accounts.google.com/o/oauth2/auth?' . http_build_query($params);

// Rediriger l'utilisateur vers Google
header('Location: ' . $auth_url);
exit;
