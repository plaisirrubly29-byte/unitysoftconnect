<?php
session_start();
require_once '../config/database.php';
require_once '../classes/User.php';

// Rediriger si déjà connecté
if(isset($_SESSION['user_id'])) {
    header("Location: ../dashboard.php");
    exit();
}

$path_prefix = '../';
$page_title = 'Inscription | UnitySoftConnect';
include $path_prefix . 'includes/header.php';
?>

<style>
    .auth-container {
        display: flex;
        min-height: calc(100vh - 100px);
        margin-top: 80px;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    }

    .auth-visual {
        flex: 1;
        background: linear-gradient(135deg, rgba(102, 126, 234, 0.1) 0%, rgba(118, 75, 162, 0.1) 100%);
        display: flex;
        flex-direction: column;
        justify-content: center;
        align-items: center;
        padding: 2rem;
        color: white;
        position: relative;
        overflow: hidden;
    }

    .logo-section {
        text-align: center;
        z-index: 2;
    }

    .logo {
        font-size: 2rem;
        font-weight: 700;
        margin-bottom: 1rem;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
    }

    .logo-icon {
        font-size: 2rem;
    }

    .logo-text {
        font-family: 'Space Grotesk', sans-serif;
        background: linear-gradient(135deg, #ffffff 0%, #a0aec0 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
    }

    .auth-form-section {
        flex: 1;
        background: white;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 2rem;
    }

    .form-container {
        width: 100%;
        max-width: 500px;
    }

    .form-header {
        text-align: center;
        margin-bottom: 2rem;
    }

    .form-header h3 {
        font-size: 1.5rem;
        font-weight: 700;
        margin-bottom: 0.5rem;
        color: #111827;
    }

    .form-header p {
        color: #6b7280;
        margin: 0;
    }

    .auth-form .form-group {
        margin-bottom: 1.5rem;
    }

    .auth-form .form-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1rem;
    }

    .auth-form label {
        display: block;
        margin-bottom: 0.5rem;
        font-weight: 500;
        color: #374151;
    }

    .input-group {
        position: relative;
        display: flex;
        align-items: center;
    }

    .input-group i {
        position: absolute;
        left: 1rem;
        color: #9ca3af;
        z-index: 2;
    }

    .input-group input {
        width: 100%;
        padding: 0.75rem 0.75rem 0.75rem 3rem;
        border: 2px solid #e5e7eb;
        border-radius: 0.5rem;
        font-size: 1rem;
        transition: all 0.3s ease;
    }

    .input-group input:focus {
        outline: none;
        border-color: #6366f1;
        box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
    }

    .password-toggle {
        position: absolute;
        right: 1rem;
        background: none;
        border: none;
        color: #9ca3af;
        cursor: pointer;
    }

    .password-strength {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        margin-top: 0.5rem;
    }

    .strength-bar {
        flex: 1;
        height: 4px;
        background: #e5e7eb;
        border-radius: 2px;
        overflow: hidden;
    }

    .strength-fill {
        height: 100%;
        width: 0%;
        background: #ef4444;
        border-radius: 2px;
        transition: all 0.3s ease;
    }

    .strength-fill.weak {
        background: #ef4444;
        width: 33%;
    }

    .strength-fill.medium {
        background: #f59e0b;
        width: 66%;
    }

    .strength-fill.strong {
        background: #10b981;
        width: 100%;
    }

    .strength-text {
        font-size: 0.8rem;
        font-weight: 500;
    }

    .checkbox-group {
        display: flex;
        flex-direction: column;
        gap: 0.75rem;
        margin: 1.5rem 0;
    }

    .checkbox-container {
        display: flex;
        align-items: flex-start;
        cursor: pointer;
        font-size: 0.9rem;
        color: #6b7280;
    }

    .checkbox-container input {
        margin-right: 0.75rem;
        margin-top: 0.25rem;
    }

    .checkbox-container a {
        color: #6366f1;
        text-decoration: none;
    }

    .checkbox-container a:hover {
        text-decoration: underline;
    }

    .btn-auth-primary {
        width: 100%;
        padding: 0.75rem;
        background: linear-gradient(135deg, #6366f1, #8b5cf6);
        color: white;
        border: none;
        border-radius: 0.5rem;
        font-weight: 600;
        font-size: 1rem;
        cursor: pointer;
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
    }

    .btn-auth-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 15px -3px rgba(99, 102, 241, 0.3);
    }

    .divider {
        text-align: center;
        margin: 2rem 0;
        position: relative;
    }

    .divider span {
        background: white;
        padding: 0 1rem;
        color: #9ca3af;
        font-size: 0.9rem;
    }

    .divider::before {
        content: '';
        position: absolute;
        top: 50%;
        left: 0;
        right: 0;
        height: 1px;
        background: #e5e7eb;
        z-index: -1;
    }

    .social-login {
        display: flex;
        flex-direction: column;
        gap: 1rem;
        margin-bottom: 1.5rem;
    }

    .btn-social {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.75rem;
        padding: 0.75rem;
        border: 2px solid #e5e7eb;
        border-radius: 0.5rem;
        background: white;
        cursor: pointer;
        transition: all 0.3s ease;
        font-weight: 500;
    }

    .btn-social:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
    }

    .btn-social.google:hover {
        border-color: #ea4335;
    }

    .btn-social.facebook:hover {
        border-color: #1877f2;
    }

    .form-footer {
        text-align: center;
        font-size: 0.9rem;
        color: #6b7280;
    }

    .form-footer a {
        color: #6366f1;
        text-decoration: none;
        font-weight: 500;
    }

    .form-footer a:hover {
        text-decoration: underline;
    }

    #alertContainer {
        position: fixed;
        top: 20px;
        right: 20px;
        z-index: 1000;
    }

    .alert {
        padding: 1rem;
        border-radius: 0.5rem;
        margin-bottom: 1rem;
        display: flex;
        align-items: center;
        gap: 0.75rem;
        box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
        animation: slideIn 0.3s ease;
    }

    @keyframes slideIn {
        from {
            transform: translateX(100%);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }

    .alert-success {
        background: #dcfce7;
        border: 1px solid #bbf7d0;
        color: #166534;
    }

    .alert-error {
        background: #fee2e2;
        border: 1px solid #fecaca;
        color: #991b1b;
    }

    .alert-info {
        background: #dbeafe;
        border: 1px solid #bfdbfe;
        color: #1e40af;
    }

    .alert-warning {
        background: #fef3c7;
        border: 1px solid #fde68a;
        color: #92400e;
    }

    @media (max-width: 992px) {
        .auth-container {
            flex-direction: column;
        }
        
        .auth-visual {
            padding: 1rem;
        }
        
        .auth-form-section {
            padding: 1rem;
        }
        
        .auth-form .form-row {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="auth-container">
    <!-- Section Visuelle -->
    <div class="auth-visual">
        <div class="logo-section">
            <div class="logo">
                <span class="logo-icon">⚡</span>
                <span class="logo-text">UnitySoftConnect</span>
            </div>
            <h2>Rejoignez-nous !</h2>
            <p>Créez votre compte et accédez à nos formations exclusives, projets personnalisés et communauté d'experts.</p>
        </div>
        <div class="visual-features">
            <div class="feature">
                <i class="fas fa-graduation-cap"></i>
                <span>Formations</span>
            </div>
            <div class="feature">
                <i class="fas fa-project-diagram"></i>
                <span>Projets</span>
            </div>
            <div class="feature">
                <i class="fas fa-headset"></i>
                <span>Support 24/7</span>
            </div>
        </div>
    </div>

    <!-- Formulaire d'Inscription -->
    <div class="auth-form-section">
        <div class="form-container">
            <div class="form-header">
                <h3>Créer un compte</h3>
                <p>Rejoignez la communauté UnitySoftConnect</p>
            </div>

            <form id="registerForm" class="auth-form">
                <div class="form-row">
                    <div class="form-group">
                        <label for="full_name">Nom complet</label>
                        <div class="input-group">
                            <i class="fas fa-user"></i>
                            <input type="text" id="full_name" name="full_name" required placeholder="Prénom et Nom">
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label for="email">Adresse email</label>
                    <div class="input-group">
                        <i class="fas fa-envelope"></i>
                        <input type="email" id="email" name="email" required placeholder="votre@email.com">
                    </div>
                </div>

                <div class="form-group">
                    <label for="password">Mot de passe</label>
                    <div class="input-group">
                        <i class="fas fa-lock"></i>
                        <input type="password" id="password" name="password" required placeholder="••••••••">
                        <button type="button" class="password-toggle" onclick="togglePassword('password')">
                            <i class="fas fa-eye" id="passwordIcon"></i>
                        </button>
                    </div>
                    <div class="password-strength">
                        <div class="strength-bar">
                            <div class="strength-fill" id="strengthFill"></div>
                        </div>
                        <span class="strength-text" id="strengthText">Faible</span>
                    </div>
                </div>

                <div class="form-group">
                    <label for="confirm_password">Confirmer le mot de passe</label>
                    <div class="input-group">
                        <i class="fas fa-lock"></i>
                        <input type="password" id="confirm_password" name="confirm_password" required placeholder="••••••••">
                        <button type="button" class="password-toggle" onclick="togglePassword('confirm_password')">
                            <i class="fas fa-eye" id="confirmPasswordIcon"></i>
                        </button>
                    </div>
                </div>

                <div class="checkbox-group">
                    <label class="checkbox-container">
                        <input type="checkbox" name="terms" required>
                        <span>J'accepte les <a href="#">Conditions d'utilisation</a> et la <a href="#">Politique de confidentialité</a></span>
                    </label>
                </div>

                <button type="submit" class="btn-auth-primary">
                    <span>Créer un compte</span>
                    <i class="fas fa-user-plus"></i>
                </button>

                <div class="divider">
                    <span>ou</span>
                </div>

                <div class="social-login">
                    <button type="button" class="btn-social google" data-provider="Google">
                        <i class="fab fa-google"></i>
                        <span>S'inscrire avec Google</span>
                    </button>
                    <button type="button" class="btn-social facebook" data-provider="Facebook">
                        <i class="fab fa-facebook-f"></i>
                        <span>S'inscrire avec Facebook</span>
                    </button>
                </div>

                <div class="form-footer">
                    <p>Déjà un compte ? <a href="login.php">Se connecter</a></p>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Alert Messages -->
<div id="alertContainer"></div>

<script src="auth-system.js"></script>

<?php include $path_prefix . 'includes/footer.php'; ?>