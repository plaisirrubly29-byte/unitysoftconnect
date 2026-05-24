<?php
// Test des chemins CSS
$basePath = '/hospinet';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test CSS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= $basePath ?>/assets/css/style.css">
    <link rel="stylesheet" href="<?= $basePath ?>/assets/css/footer_header.css">
    <link rel="stylesheet" href="<?= $basePath ?>/assets/css/dashboard.css">
</head>
<body>
    <div class="container mt-5">
        <h1>Test des chemins CSS</h1>
        <p>Base Path: <code><?= $basePath ?></code></p>
        
        <h3>Fichiers CSS chargés :</h3>
        <ul>
            <li><?= $basePath ?>/assets/css/style.css</li>
            <li><?= $basePath ?>/assets/css/footer_header.css</li>
            <li><?= $basePath ?>/assets/css/dashboard.css</li>
        </ul>
        
        <h3>Test des styles :</h3>
        <div class="dashboard-card p-4 mb-3">
            <h4>Card avec style dashboard</h4>
            <p>Si cette carte a des styles (ombre, bordures arrondies), le CSS fonctionne.</p>
        </div>
        
        <div class="navbar">
            <div class="navbar-brand">
                <i class="fas fa-hospital"></i>
                <span>Test Navbar</span>
            </div>
        </div>
    </div>
</body>
</html>
