<?php
session_start();

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Debug Session</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; }
        .container { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); max-width: 800px; margin: 0 auto; }
        h1 { color: #2c3e50; border-bottom: 3px solid #3498db; padding-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #3498db; color: white; font-weight: bold; }
        tr:hover { background: #f5f5f5; }
        .null { color: #e74c3c; font-weight: bold; }
        .success { color: #27ae60; font-weight: bold; }
        .warning { background: #fff3cd; padding: 15px; border-left: 4px solid #ffc107; margin: 20px 0; }
        .info { background: #d1ecf1; padding: 15px; border-left: 4px solid #0dcaf0; margin: 20px 0; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 Debug Session - HospiNet</h1>
        
        <?php if (isset($_SESSION['user'])): ?>
            <div class="info">
                ✅ Session active pour l'utilisateur connecté
            </div>
            
            <h2>Données de session $_SESSION['user'] :</h2>
            <table>
                <thead>
                    <tr>
                        <th>Clé</th>
                        <th>Valeur</th>
                        <th>Type</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($_SESSION['user'] as $key => $value): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($key) ?></strong></td>
                            <td>
                                <?php if ($value === null): ?>
                                    <span class="null">NULL</span>
                                <?php elseif ($key === 'id_etablissement' && $value): ?>
                                    <span class="success"><?= htmlspecialchars($value) ?></span>
                                <?php else: ?>
                                    <?= htmlspecialchars($value) ?>
                                <?php endif; ?>
                            </td>
                            <td><em><?= gettype($value) ?></em></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            
            <div class="warning" style="margin-top: 30px;">
                <h3>🎯 Analyse :</h3>
                <?php if (isset($_SESSION['user']['id_etablissement']) && $_SESSION['user']['id_etablissement']): ?>
                    <p><strong>✅ Administrateur LOCAL détecté</strong></p>
                    <p>ID Établissement : <strong><?= $_SESSION['user']['id_etablissement'] ?></strong></p>
                    <p>👉 Cet utilisateur devrait voir UNIQUEMENT les données de son établissement.</p>
                <?php else: ?>
                    <p><strong>ℹ️ Administrateur CENTRAL détecté</strong></p>
                    <p>ID Établissement : <span class="null">NULL ou 0</span></p>
                    <p>👉 Cet utilisateur peut voir TOUTES les données du système.</p>
                <?php endif; ?>
            </div>
            
        <?php else: ?>
            <div class="warning">
                ❌ Aucune session active. Veuillez vous connecter d'abord.
            </div>
            <p><a href="/dashboard/Hospinet/login" style="color: #3498db; text-decoration: none; font-weight: bold;">→ Se connecter</a></p>
        <?php endif; ?>
        
        <hr style="margin: 30px 0;">
        <p style="text-align: center; color: #7f8c8d;">
            <a href="/dashboard/Hospinet/dashboard" style="color: #3498db; text-decoration: none;">← Retour au dashboard</a>
        </p>
    </div>
</body>
</html>
