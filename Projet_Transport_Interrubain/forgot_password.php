<?php
require_once 'app/config/config.php';
require_once 'app/config/Database.php';
require_once 'app/core/EmailNotification.php';

// Include session configuration
require_once 'app/config/session_config.php';

// Handle form submission
$message = '';
$messageType = '';
$userEmail = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['forgot_password'])) {
    $email = trim($_POST['email']);
    
    if (empty($email)) {
        $message = 'Veuillez entrer votre adresse email.';
        $messageType = 'error';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = 'Veuillez entrer une adresse email valide.';
        $messageType = 'error';
    } else {
        try {
            // Get database connection
            $conn = getPDO();
            
            // Check if user exists
            $stmt = $conn->prepare("SELECT id_utilisateur, nom, email FROM utilisateur WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user) {
                // Generate a unique token for password reset
                $token = bin2hex(random_bytes(50));
                $expires = date('Y-m-d H:i:s', strtotime('+1 hour')); // Token expires in 1 hour
                
                // Store the token in the database
                $stmt = $conn->prepare("INSERT INTO password_resets (email, token, expires_at) VALUES (?, ?, ?) 
                                       ON DUPLICATE KEY UPDATE token = VALUES(token), expires_at = VALUES(expires_at)");
                $stmt->execute([$email, $token, $expires]);
                
                // Create reset link
                $resetLink = SITE_URL . '/reset_password.php?token=' . $token;
                
                // Send email with reset link
                $emailSubject = 'Réinitialisation de mot de passe - ' . SITE_NAME;
                $emailBody = "
                <html>
                <head>
                    <title>Réinitialisation de mot de passe</title>
                </head>
                <body>
                    <h2>Réinitialisation de mot de passe</h2>
                    <p>Bonjour {$user['nom']},</p>
                    <p>Vous avez demandé la réinitialisation de votre mot de passe. Cliquez sur le lien ci-dessous pour réinitialiser votre mot de passe :</p>
                    <p><a href='{$resetLink}'>Réinitialiser mon mot de passe</a></p>
                    <p>Ce lien expirera dans 1 heure.</p>
                    <p>Si vous n'avez pas demandé cette réinitialisation, ignorez simplement cet email.</p>
                    <p>Cordialement,<br>L'équipe de " . SITE_NAME . "</p>
                </body>
                </html>
                ";
                
                // Send the email
                $emailSent = EmailNotification::sendEmail($email, $emailSubject, $emailBody);
                
                if ($emailSent) {
                    $message = 'Un email de réinitialisation de mot de passe a été envoyé à votre adresse email.';
                    $messageType = 'success';
                    $userEmail = $email;
                } else {
                    $message = 'Erreur lors de l\'envoi de l\'email. Veuillez réessayer plus tard.';
                    $messageType = 'error';
                }
            } else {
                // Pour des raisons de sécurité, on ne dit pas si l'email existe ou non
                $message = 'Si un compte est associé à cette adresse email, un email de réinitialisation vous a été envoyé.';
                $messageType = 'success';
                $userEmail = $email;
            }
        } catch (Exception $e) {
            error_log("Forgot password error: " . $e->getMessage());
            $message = 'Une erreur est survenue. Veuillez réessayer plus tard.';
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
    <title>Mot de passe oublié - <?php echo SITE_NAME; ?></title>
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
                <li><a href="/Projet_Transport_Interrubain/" class="nav-link">Accueil</a></li>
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
                            <h2><i class="fas fa-key text-primary"></i> Mot de passe oublié</h2>
                            <p class="text-muted">Entrez votre adresse email pour réinitialiser votre mot de passe</p>
                        </div>
                        
                        <?php if ($message): ?>
                            <div class="alert alert-<?php echo $messageType; ?>">
                                <?php echo htmlspecialchars($message); ?>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST">
                            <div class="form-group mb-3">
                                <label for="email" class="form-label"><i class="fas fa-envelope"></i> Adresse email</label>
                                <input type="email" id="email" name="email" class="form-control" 
                                       placeholder="Entrez votre adresse email" 
                                       value="<?php echo htmlspecialchars($userEmail); ?>" required>
                            </div>
                            
                            <input type="hidden" name="forgot_password" value="1">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-paper-plane"></i> Envoyer le lien de réinitialisation
                            </button>
                        </form>
                        
                        <div class="text-center mt-3">
                            <a href="/Projet_Transport_Interrubain/"><i class="fas fa-home"></i> Retour à l'accueil</a>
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

        // Add event listener for menu toggle
        document.addEventListener('DOMContentLoaded', function() {
            const menuToggler = document.getElementById('navbarToggler');
            if (menuToggler) {
                menuToggler.addEventListener('click', toggleMobileMenu);
            }
            
            // Add event listener for closing menu when clicking outside
            document.addEventListener('click', closeMobileMenu);
        });
    </script>
</body>
</html>