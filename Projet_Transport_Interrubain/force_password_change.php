<?php
session_start();
require_once __DIR__ . '/app/config/config.php';
require_once __DIR__ . '/app/config/Database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: /Projet_Transport_Interrubain/');
    exit();
}

// Check if user actually needs to change password
try {
    $conn = getPDO();
    $stmt = $conn->prepare("SELECT first_login_required, nom, email FROM utilisateur WHERE id_utilisateur = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user || !$user['first_login_required']) {
        // User doesn't need to change password, redirect to dashboard
        $redirectPage = match($_SESSION['user_role']) {
            'admin' => '/Projet_Transport_Interrubain/admin/',
            'agent' => '/Projet_Transport_Interrubain/agent/',
            'compagnie' => '/Projet_Transport_Interrubain/compagnie/',
            default => '/Projet_Transport_Interrubain/user/'
        };
        header("Location: $redirectPage");
        exit();
    }
} catch (Exception $e) {
    error_log("Force password change check error: " . $e->getMessage());
    // Continue anyway since user is logged in
}

$message = '';
$messageType = '';

// Handle password change form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    
    // Validation
    if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
        $message = 'Tous les champs sont obligatoires.';
        $messageType = 'error';
    } elseif ($newPassword !== $confirmPassword) {
        $message = 'Les nouveaux mots de passe ne correspondent pas.';
        $messageType = 'error';
    } elseif (strlen($newPassword) < 6) {
        $message = 'Le nouveau mot de passe doit contenir au moins 6 caractères.';
        $messageType = 'error';
    } else {
        try {
            // Verify current password
            $stmt = $conn->prepare("SELECT mot_de_passe FROM utilisateur WHERE id_utilisateur = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $userData = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($userData && password_verify($currentPassword, $userData['mot_de_passe'])) {
                // Update password
                $hashedNewPassword = password_hash($newPassword, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("UPDATE utilisateur SET mot_de_passe = ?, first_login_required = FALSE, last_password_change = NOW() WHERE id_utilisateur = ?");
                $stmt->execute([$hashedNewPassword, $_SESSION['user_id']]);
                
                $message = 'Mot de passe modifié avec succès ! Vous allez être redirigé vers votre tableau de bord.';
                $messageType = 'success';
                
                // Auto-redirect after 3 seconds
                echo '<meta http-equiv="refresh" content="3;url=' . match($_SESSION['user_role']) {
                    'admin' => '/Projet_Transport_Interrubain/admin/',
                    'agent' => '/Projet_Transport_Interrubain/agent/',
                    'compagnie' => '/Projet_Transport_Interrubain/compagnie/',
                    default => '/Projet_Transport_Interrubain/user/'
                } . '">';
                
            } else {
                $message = 'Mot de passe actuel incorrect.';
                $messageType = 'error';
            }
        } catch (Exception $e) {
            error_log("Password change error: " . $e->getMessage());
            $message = 'Erreur lors de la modification du mot de passe. Veuillez réessayer.';
            $messageType = 'error';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Changement de mot de passe obligatoire - TransInter</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            width: 100%;
            max-width: 500px;
            padding: 40px;
            text-align: center;
        }
        
        .logo {
            margin-bottom: 30px;
        }
        
        .logo h1 {
            color: #667eea;
            font-size: 2.5rem;
            font-weight: 700;
        }
        
        .warning-icon {
            font-size: 4rem;
            color: #ff9800;
            margin-bottom: 20px;
        }
        
        h2 {
            color: #333;
            margin-bottom: 15px;
            font-size: 1.8rem;
        }
        
        .subtitle {
            color: #666;
            margin-bottom: 30px;
            font-size: 1.1rem;
            line-height: 1.6;
        }
        
        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 25px;
            font-weight: 500;
        }
        
        .alert.error {
            background-color: #ffebee;
            color: #c62828;
            border: 1px solid #ffcdd2;
        }
        
        .alert.success {
            background-color: #e8f5e8;
            color: #2e7d32;
            border: 1px solid #c8e6c9;
        }
        
        .form-group {
            margin-bottom: 20px;
            text-align: left;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            color: #555;
            font-weight: 500;
        }
        
        input[type="password"] {
            width: 100%;
            padding: 14px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 16px;
            transition: border-color 0.3s;
        }
        
        input[type="password"]:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 15px 30px;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            width: 100%;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
        }
        
        .requirements {
            background: #f5f5f5;
            border-radius: 8px;
            padding: 20px;
            margin-top: 25px;
            text-align: left;
        }
        
        .requirements h3 {
            color: #333;
            margin-bottom: 15px;
            font-size: 1.2rem;
        }
        
        .requirements ul {
            list-style-type: none;
            padding-left: 0;
        }
        
        .requirements li {
            padding: 5px 0;
            color: #666;
            display: flex;
            align-items: center;
        }
        
        .requirements li:before {
            content: "•";
            color: #667eea;
            font-weight: bold;
            margin-right: 10px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="logo">
            <h1>TransInter</h1>
        </div>
        
        <div class="warning-icon">
            <i class="fas fa-key"></i>
        </div>
        
        <h2>Changement de mot de passe obligatoire</h2>
        
        <p class="subtitle">
            Pour des raisons de sécurité, vous devez changer votre mot de passe provisoire 
            avant de pouvoir accéder à votre tableau de bord.
        </p>
        
        <?php if ($message): ?>
            <div class="alert <?php echo $messageType; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <label for="current_password">Mot de passe actuel (provisoire)</label>
                <input type="password" id="current_password" name="current_password" required>
            </div>
            
            <div class="form-group">
                <label for="new_password">Nouveau mot de passe</label>
                <input type="password" id="new_password" name="new_password" minlength="6" required>
            </div>
            
            <div class="form-group">
                <label for="confirm_password">Confirmer le nouveau mot de passe</label>
                <input type="password" id="confirm_password" name="confirm_password" minlength="6" required>
            </div>
            
            <button type="submit" name="change_password" class="btn">
                <i class="fas fa-save"></i> Changer le mot de passe
            </button>
        </form>
        
        <div class="requirements">
            <h3>Exigences du mot de passe :</h3>
            <ul>
                <li>Au moins 6 caractères</li>
                <li>Différent de votre mot de passe provisoire</li>
                <li>Ne doit pas contenir votre nom ou email</li>
            </ul>
        </div>
    </div>
</body>
</html>