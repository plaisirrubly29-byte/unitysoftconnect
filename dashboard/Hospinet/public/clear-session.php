<?php
// Nettoyer complètement la session
session_start();
$_SESSION = [];
session_destroy();

// Supprimer tous les cookies
if (isset($_SERVER['HTTP_COOKIE'])) {
    $cookies = explode(';', $_SERVER['HTTP_COOKIE']);
    foreach($cookies as $cookie) {
        $parts = explode('=', $cookie);
        $name = trim($parts[0]);
        setcookie($name, '', time()-1000);
        setcookie($name, '', time()-1000, '/');
    }
}

echo "<!DOCTYPE html>";
echo "<html><head><title>Session nettoyée</title></head><body>";
echo "<h1>Session et cookies nettoyés !</h1>";
echo "<p>La session a été détruite et tous les cookies ont été supprimés.</p>";
echo "<p><a href='/hospinet/login'>Aller à la page de connexion</a></p>";
echo "<p><a href='/hospinet/'>Aller à l'accueil</a></p>";
echo "</body></html>";
?>
