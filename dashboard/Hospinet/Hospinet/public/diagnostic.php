<?php
session_start();

echo "<!DOCTYPE html>";
echo "<html><head><title>Diagnostic HospiNet</title>";
echo "<style>body{font-family:monospace;padding:20px;background:#f5f5f5;}";
echo "h1{color:#066a6a;}pre{background:white;padding:15px;border-radius:5px;overflow:auto;}";
echo ".section{margin:20px 0;background:white;padding:15px;border-radius:5px;}";
echo ".ok{color:green;}.error{color:red;}.warning{color:orange;}</style>";
echo "</head><body>";

echo "<h1>🔍 Diagnostic HospiNet</h1>";

// 1. Session
echo "<div class='section'>";
echo "<h2>📋 Session</h2>";
echo "<p>Status: " . (session_status() === PHP_SESSION_ACTIVE ? "<span class='ok'>✓ Active</span>" : "<span class='error'>✗ Inactive</span>") . "</p>";
echo "<p>Session ID: " . session_id() . "</p>";
echo "<h3>Données de session:</h3>";
echo "<pre>" . print_r($_SESSION, true) . "</pre>";
echo "</div>";

// 2. Authentification
echo "<div class='section'>";
echo "<h2>🔐 Authentification</h2>";
$isAuth = isset($_SESSION['user']) && !empty($_SESSION['user']['id']);
echo "<p>Utilisateur authentifié: " . ($isAuth ? "<span class='ok'>✓ Oui</span>" : "<span class='error'>✗ Non</span>") . "</p>";
if ($isAuth) {
    echo "<p>User ID: " . ($_SESSION['user']['id'] ?? 'N/A') . "</p>";
    echo "<p>Username: " . ($_SESSION['user']['username'] ?? 'N/A') . "</p>";
    echo "<p>Role: " . ($_SESSION['user']['role'] ?? 'N/A') . "</p>";
}
echo "</div>";

// 3. Chemins
echo "<div class='section'>";
echo "<h2>📁 Chemins</h2>";
echo "<p>REQUEST_URI: <code>" . ($_SERVER['REQUEST_URI'] ?? 'N/A') . "</code></p>";
echo "<p>SCRIPT_NAME: <code>" . ($_SERVER['SCRIPT_NAME'] ?? 'N/A') . "</code></p>";
echo "<p>DOCUMENT_ROOT: <code>" . ($_SERVER['DOCUMENT_ROOT'] ?? 'N/A') . "</code></p>";
echo "</div>";

// 4. Cookies
echo "<div class='section'>";
echo "<h2>🍪 Cookies</h2>";
echo "<pre>" . print_r($_COOKIE, true) . "</pre>";
echo "</div>";

// 5. Actions
echo "<div class='section'>";
echo "<h2>⚡ Actions</h2>";
echo "<p><a href='clear-session.php' style='color:#dc3545;font-weight:bold;'>🗑️ Nettoyer la session</a></p>";
echo "<p><a href='/hospinet/login'>🔑 Aller à la connexion</a></p>";
echo "<p><a href='/hospinet/dashboard.php'>📊 Aller au dashboard</a></p>";
echo "</div>";

echo "</body></html>";
?>
