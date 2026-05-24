<?php
session_start();
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['user'])) {
    die('Veuillez vous connecter d\'abord : <a href="/dashboard/Hospinet/login">Se connecter</a>');
}

$pdo = getPDO();
$userId = $_SESSION['user']['id'];

// Récupérer les infos comme le DashboardController
$query = "SELECT l.*, u.nom, u.prenom, u.email as user_email, COALESCE(r.nom, l.role) as role_name, e.nom as etablissement_nom
         FROM login l
         LEFT JOIN utilisateur u ON l.id_utilisateur = u.id_utilisateur
         LEFT JOIN role r ON l.id_role = r.id_role
         LEFT JOIN etablissement e ON l.id_etablissement = e.id_etablissement
         WHERE l.id_login = :user_id";

$stmt = $pdo->prepare($query);
$stmt->execute([':user_id' => $userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

$role = $user['role_name'];
$establishmentId = $user['id_etablissement'];

?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Debug Dashboard Logic</title>
    <style>
        body { font-family: monospace; padding: 20px; background: #1e1e1e; color: #d4d4d4; }
        .container { background: #2d2d2d; padding: 20px; border-radius: 8px; max-width: 1000px; margin: 0 auto; }
        h1 { color: #4ec9b0; border-bottom: 2px solid #4ec9b0; padding-bottom: 10px; }
        h2 { color: #dcdcaa; margin-top: 30px; }
        .code { background: #1e1e1e; padding: 15px; border-left: 4px solid #569cd6; margin: 10px 0; }
        .value { color: #ce9178; font-weight: bold; }
        .key { color: #9cdcfe; }
        .true { color: #4ec9b0; font-weight: bold; }
        .false { color: #f48771; font-weight: bold; }
        .null { color: #808080; font-weight: bold; }
        .warning { background: #3c2c00; border-left: 4px solid #ffc107; padding: 15px; margin: 20px 0; }
        .success { background: #1a3a1a; border-left: 4px solid #4caf50; padding: 15px; margin: 20px 0; }
        .error { background: #3a1a1a; border-left: 4px solid #f44336; padding: 15px; margin: 20px 0; }
        table { width: 100%; border-collapse: collapse; margin: 10px 0; }
        th, td { padding: 10px; text-align: left; border-bottom: 1px solid #404040; }
        th { background: #3c3c3c; color: #4ec9b0; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 Debug Dashboard Logic - DashboardController Simulation</h1>
        
        <h2>📋 Étape 1 : Données récupérées de la base</h2>
        <div class="code">
            <strong class="key">$user['role_name']</strong> = <span class="value">"<?= $role ?>"</span><br>
            <strong class="key">$user['id_etablissement']</strong> = <span class="value"><?= var_export($establishmentId, true) ?></span> 
            <em style="color: #808080;">(type: <?= gettype($establishmentId) ?>)</em><br>
            <strong class="key">$user['etablissement_nom']</strong> = <span class="value">"<?= $user['etablissement_nom'] ?? 'NULL' ?>"</span>
        </div>
        
        <h2>🧮 Étape 2 : Assignation dans getDashboardData()</h2>
        <div class="code">
            <strong class="key">$role</strong> = <span class="value">"<?= $role ?>"</span><br>
            <strong class="key">$establishmentId</strong> = <span class="value"><?= var_export($establishmentId, true) ?></span>
        </div>
        
        <h2>🔀 Étape 3 : Test de la condition (ligne 162)</h2>
        <div class="code">
            <strong>if ($establishmentId)</strong> évalue à : 
            <span class="<?= $establishmentId ? 'true' : 'false' ?>">
                <?= $establishmentId ? 'TRUE' : 'FALSE' ?>
            </span>
        </div>
        
        <h2>🎯 Étape 4 : Décision prise par le switch</h2>
        <?php if ($role === 'Admin'): ?>
            <?php if ($establishmentId): ?>
                <div class="success">
                    ✅ <strong>Admin LOCAL détecté</strong><br><br>
                    Le code DEVRAIT appeler :<br>
                    - <span class="value">$this->getDirectorStats(<?= $establishmentId ?>)</span><br>
                    - <span class="value">$this->getDirectorShortcuts(<?= $establishmentId ?>)</span><br><br>
                    <strong>Résultat attendu :</strong> Afficher SEULEMENT les données de l'établissement <?= $establishmentId ?>
                </div>
            <?php else: ?>
                <div class="warning">
                    ⚠️ <strong>Admin CENTRAL détecté</strong><br><br>
                    Le code appelle :<br>
                    - <span class="value">$this->getAdminStats()</span> (TOUTES les données)<br>
                    - <span class="value">$this->getAdminShortcuts()</span><br><br>
                    <strong>Résultat :</strong> Afficher les données de TOUS les établissements
                </div>
            <?php endif; ?>
        <?php endif; ?>
        
        <h2>🐛 Diagnostic</h2>
        <?php if ($role === 'Admin' && $establishmentId): ?>
            <div class="success">
                <strong>✅ TOUT EST CORRECT !</strong><br><br>
                Selon cette simulation, le dashboard DEVRAIT filtrer les données pour l'établissement <?= $establishmentId ?>.<br><br>
                Si vous voyez encore toutes les données du système, le problème est ailleurs (possiblement dans les méthodes getDirectorStats ou dans la vue).
            </div>
        <?php elseif ($role === 'Admin' && !$establishmentId): ?>
            <div class="error">
                <strong>❌ PROBLÈME DÉTECTÉ !</strong><br><br>
                Vous êtes administrateur d'un établissement mais <code>id_etablissement</code> est <?= var_export($establishmentId, true) ?>.<br><br>
                <strong>Cause possible :</strong>
                <ul>
                    <li>La requête SQL ne récupère pas correctement <code>l.id_etablissement</code></li>
                    <li>Il y a un conflit de nom de colonne (e.id_etablissement écrase l.id_etablissement)</li>
                </ul>
            </div>
        <?php endif; ?>
        
        <hr style="margin: 30px 0; border-color: #404040;">
        <p style="text-align: center;">
            <a href="/dashboard/Hospinet/dashboard" style="color: #569cd6;">← Retour au dashboard</a> |
            <a href="/dashboard/Hospinet/public/debug-session.php" style="color: #569cd6;">Debug Session</a>
        </p>
    </div>
</body>
</html>
