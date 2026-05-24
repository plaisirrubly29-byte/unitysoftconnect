<?php
require_once 'app/config/config.php';
require_once 'app/config/Database.php';

// Include session configuration
require_once 'app/config/session_config.php';

$message = '';
$messageType = '';
$token = isset($_GET['token']) ? $_GET['token'] : '';

// Handle form submission for password reset
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_password'])) {
    $token = trim($_POST['token']);
    $password = $_POST['password'];
    $confirmPassword = $_POST['confirm_password'];
    
    // Enhanced validation
    if (empty($password) || empty($confirmPassword)) {
        $message = 'Veuillez remplir tous les champs.';
        $messageType = 'error';
    } elseif (strlen($password) < 8) {
        $message = 'Le mot de passe doit contenir au moins 8 caractères.';
        $messageType = 'error';
    } elseif (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)/', $password)) {
        $message = 'Le mot de passe doit contenir au moins une majuscule, une minuscule et un chiffre.';
        $messageType = 'error';
    } elseif ($password !== $confirmPassword) {
        $message = 'Les mots de passe ne correspondent pas.';
        $messageType = 'error';
    } else {
        try {
            $conn = getPDO();
            
            // Check if token exists and is not expired
            $stmt = $conn->prepare("SELECT * FROM password_resets WHERE token = ? AND expires_at > NOW()");
            $stmt->execute([$token]);
            $reset = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($reset) {
                // Hash the new password
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                
                // Update user's password and mark first_login_required as false
                $stmt = $conn->prepare("UPDATE utilisateur SET mot_de_passe = ?, first_login_required = 0 WHERE email = ?");
                $updateResult = $stmt->execute([$hashedPassword, $reset['email']]);
                
                // Log the exact values being set
                error_log("Password reset: Setting first_login_required=0 for email: " . $reset['email'] . " at " . date('Y-m-d H:i:s'));
                
                if ($updateResult) {
                    // Delete the used token
                    $stmt = $conn->prepare("DELETE FROM password_resets WHERE token = ?");
                    $stmt->execute([$token]);
                    
                    $message = 'Votre mot de passe a été réinitialisé avec succès. Vous pouvez maintenant vous connecter.';
                    $messageType = 'success';
                    
                    // Force the message to be displayed by ensuring it's not cleared
                    $_SESSION['reset_success_message'] = $message;
                } else {
                    error_log("Failed to update password for email: " . $reset['email']);
                    $message = 'Une erreur est survenue lors de la mise à jour du mot de passe. Veuillez réessayer.';
                    $messageType = 'error';
                }
            } else {
                $message = 'Le lien de réinitialisation est invalide ou a expiré. Veuillez demander un nouveau lien.';
                $messageType = 'error';
            }
        } catch (Exception $e) {
            error_log("Reset password error: " . $e->getMessage());
            $message = 'Une erreur est survenue. Veuillez réessayer plus tard.';
            $messageType = 'error';
        }
    }
} else {
    // Check if token is valid when just accessing the page
    if (!empty($token)) {
        try {
            $conn = getPDO();
            
            // Check if token exists and is not expired
            $stmt = $conn->prepare("SELECT * FROM password_resets WHERE token = ? AND expires_at > NOW()");
            $stmt->execute([$token]);
            $reset = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$reset) {
                $message = 'Le lien de réinitialisation est invalide ou a expiré. Veuillez demander un nouveau lien.';
                $messageType = 'error';
            }
        } catch (Exception $e) {
            error_log("Token validation error: " . $e->getMessage());
            $message = 'Une erreur est survenue. Veuillez réessayer plus tard.';
            $messageType = 'error';
        }
    } else {
        // No token provided
        header('Location: /Projet_Transport_Interrubain/forgot_password.php');
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Réinitialiser le mot de passe - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="/Projet_Transport_Interrubain/public/assets/css/main.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="/Projet_Transport_Interrubain/public/assets/css/home.css?v=<?php echo time(); ?>">
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar">
        <div class="container navbar-container">
            <a href="/" class="navbar-brand">
                <img src="/Projet_Transport_Interrubain/app/core/Images/logo1.png" alt="<?php echo SITE_NAME; ?> Logo" class="logo-img" />
            </a>
            
            <ul class="navbar-nav" id="navbarNav">
                <li><a href="/" class="nav-link">Accueil</a></li>
                <li><a href="/Projet_Transport_Interrubain/register.php" class="nav-link btn btn-primary">
                    <i class="fas fa-user-plus"></i> Inscription
                </a></li>
            </ul>
            
            <button class="navbar-toggler" id="navbarToggler">
                <i class="fas fa-bars"></i>
            </button>
        </div>
    </nav>

    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <div class="card">
                    <div class="card-body">
                        <div class="text-center mb-4">
                            <h2><i class="fas fa-key text-primary"></i> Réinitialiser le mot de passe</h2>
                            <p class="text-muted">Entrez un nouveau mot de passe pour votre compte</p>
                        </div>
                        
                        <?php 
                        // Check for success message from session as backup
                        if (isset($_SESSION['reset_success_message'])) {
                            $message = $_SESSION['reset_success_message'];
                            $messageType = 'success';
                            unset($_SESSION['reset_success_message']); // Clear it after display
                        }
                        ?>
                        <?php if ($message): ?>
                            <div class="alert alert-<?php echo $messageType; ?>">
                                <?php echo htmlspecialchars($message); ?>
                            </div>
                            
                            <?php if ($messageType === 'success'): ?>
                            <div class="text-center mt-3">
                                <a href="/Projet_Transport_Interrubain/index.php" class="btn btn-success">
                                    <i class="fas fa-sign-in-alt"></i> Se connecter
                                </a>
                            </div>
                            <?php endif; ?>
                        <?php endif; ?>
                        
                        <?php if ($messageType !== 'error' || strpos($message, 'invalide ou a expiré') === false): ?>
                        <form method="POST">
                            <div class="form-group mb-3">
                                <label for="password" class="form-label"><i class="fas fa-lock"></i> Nouveau mot de passe</label>
                                <input type="password" id="password" name="password" class="form-control" 
                                       placeholder="Entrez votre nouveau mot de passe" required>
                            </div>
                            
                            <div class="form-group mb-3">
                                <label for="confirm_password" class="form-label"><i class="fas fa-lock"></i> Confirmer le mot de passe</label>
                                <input type="password" id="confirm_password" name="confirm_password" class="form-control" 
                                       placeholder="Confirmez votre nouveau mot de passe" required>
                            </div>
                            
                            <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
                            <input type="hidden" name="reset_password" value="1">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-sync-alt"></i> Réinitialiser le mot de passe
                            </button>
                        </form>
                        <?php endif; ?>
                        
                        <div class="text-center mt-3">
                            <a href="/Projet_Transport_Interrubain/index.php" class="btn btn-outline-primary">
                                <i class="fas fa-arrow-left"></i> Retour à la connexion
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Toggle mobile menu
        function toggleMobileMenu() {
            const nav = document.getElementById('navbarNav');
            nav.classList.toggle('active');
        }

        // Close mobile menu when clicking outside
        function closeMobileMenu(event) {
            const nav = document.getElementById('navbarNav');
            const toggler = document.getElementById('navbarToggler');
            if (nav.classList.contains('active') && 
                !nav.contains(event.target) && 
                !toggler.contains(event.target)) {
                nav.classList.remove('active');
            }
        }

        // Password confirmation validation
        document.addEventListener('DOMContentLoaded', function() {
            const menuToggler = document.getElementById('navbarToggler');
            if (menuToggler) {
                menuToggler.addEventListener('click', toggleMobileMenu);
            }
            
            // Add event listener for closing menu when clicking outside
            document.addEventListener('click', closeMobileMenu);
            
            // Add password confirmation validation
            const password = document.getElementById('password');
            const confirmPassword = document.getElementById('confirm_password');
            const form = document.querySelector('form');
            
            if (form && password && confirmPassword) {
                form.addEventListener('submit', function(e) {
                    if (password.value !== confirmPassword.value) {
                        e.preventDefault();
                        alert('Les mots de passe ne correspondent pas.');
                        confirmPassword.focus();
                        return false;
                    }
                    
                    if (password.value.length < 8) {
                        e.preventDefault();
                        alert('Le mot de passe doit contenir au moins 8 caractères.');
                        password.focus();
                        return false;
                    }
                });
            }
        });
    </script>
</body>
</html>