<?php
$path_prefix = '../';
$page_title = 'Mot de passe oublié | UnitySoftConnect';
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
        max-width: 400px;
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
            <h2>Récupération de mot de passe</h2>
            <p>Entrez votre adresse email pour recevoir un lien de réinitialisation de mot de passe.</p>
        </div>
        <div class="visual-features">
            <div class="feature">
                <i class="fas fa-shield-alt"></i>
                <span>Sécurisé</span>
            </div>
            <div class="feature">
                <i class="fas fa-envelope"></i>
                <span>Email instantané</span>
            </div>
            <div class="feature">
                <i class="fas fa-lock"></i>
                <span>Confidentialité</span>
            </div>
        </div>
    </div>

    <!-- Formulaire de récupération -->
    <div class="auth-form-section">
        <div class="form-container">
            <div class="form-header">
                <h3>Mot de passe oublié ?</h3>
                <p>Entrez votre email pour réinitialiser votre mot de passe</p>
            </div>

            <form id="forgotPasswordForm" class="auth-form">
                <div class="form-group">
                    <label for="email">Adresse email</label>
                    <div class="input-group">
                        <i class="fas fa-envelope"></i>
                        <input type="email" id="email" name="email" required placeholder="votre@email.com">
                    </div>
                </div>

                <button type="submit" class="btn-auth-primary">
                    <span>Envoyer le lien</span>
                    <i class="fas fa-paper-plane"></i>
                </button>

                <div class="form-footer mt-4">
                    <p><a href="login.php"><i class="fas fa-arrow-left me-2"></i>Retour à la connexion</a></p>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Alert Messages -->
<div id="alertContainer"></div>

<script src="auth-system.js"></script>

<script>
// Ajout de la gestion du formulaire de mot de passe oublié
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('forgotPasswordForm');
    if (form) {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const email = document.getElementById('email').value;
            
            // Afficher un message de succès (simulation)
            authSystem.showAlert('Si cet email existe dans notre base de données, un lien de réinitialisation vous sera envoyé.', 'success');
            
            // Réinitialiser le formulaire
            form.reset();
        });
    }
});
</script>

<?php include $path_prefix . 'includes/footer.php'; ?>