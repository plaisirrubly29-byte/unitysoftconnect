<div class="auth-container">
    <!-- Colonne gauche: Informations -->
    <div class="auth-left">
        <h2><i class="fas fa-lock"></i> Connexion Sécurisée</h2>
        <p>Accédez à votre compte HospiNet pour gérer vos informations médicales et administratives.</p>
        
        <ul class="auth-features">
            <li>
                <i class="fas fa-shield-alt"></i>
                <span>Plateforme sécurisée et chiffrée</span>
            </li>
            <li>
                <i class="fas fa-clock"></i>
                <span>Accès 24h/24, 7j/7</span>
            </li>
            <li>
                <i class="fas fa-mobile-alt"></i>
                <span>Compatible mobile et desktop</span>
            </li>
            <li>
                <i class="fas fa-headset"></i>
                <span>Support client disponible</span>
            </li>
        </ul>

        <div style="margin-top: 40px; padding-top: 30px; border-top: 1px solid rgba(255,255,255,0.2);">
            <p style="font-size: 14px; opacity: 0.85; margin-bottom: 10px;">
                <strong>Pas encore de compte ?</strong>
            </p>
            <a href="<?= htmlspecialchars(($basePath ?? '/') . '/register') ?>" style="display: inline-flex; align-items: center; gap: 8px; color: white; text-decoration: none; font-weight: 600; opacity: 0.95; transition: opacity 0.3s;">
                <i class="fas fa-arrow-right"></i> S'inscrire maintenant
            </a>
        </div>
    </div>

    <!-- Colonne droite: Formulaire -->
    <div class="auth-right">
        <h3>Bienvenue</h3>
        <p class="auth-subtitle">Connectez-vous à votre compte</p>

        <?php if (isset($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if (isset($success)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle"></i> <?= htmlspecialchars($success) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <!-- User Type Selector -->
        <div class="user-type-selector">
            <div class="user-type-option">
                <input type="radio" id="userType-employee" name="userType" value="employee" checked>
                <label for="userType-employee" class="user-type-label">
                    <i class="fas fa-user-tie"></i> Employé
                </label>
            </div>
            <div class="user-type-option">
                <input type="radio" id="userType-patient" name="userType" value="patient">
                <label for="userType-patient" class="user-type-label">
                    <i class="fas fa-heart"></i> Patient
                </label>
            </div>
        </div>

        <!-- Employee Form -->
        <form id="employeeForm" method="POST" action="<?= htmlspecialchars(($basePath ?? '/') . '/login') ?>">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token ?? '') ?>">
            <input type="hidden" name="user_type" value="employee">

            <div class="form-group">
                <label for="emp-username" class="form-label">
                    <i class="fas fa-user"></i> Nom d'utilisateur
                </label>
                <input 
                    type="text" 
                    class="form-control" 
                    id="emp-username" 
                    name="username" 
                    placeholder="Entrez votre nom d'utilisateur"
                />
            </div>

            <div class="form-group">
                <label for="emp-password" class="form-label">
                    <i class="fas fa-lock"></i> Mot de passe
                </label>
                <div class="password-wrapper">
                    <input 
                        type="password" 
                        class="form-control" 
                        id="emp-password" 
                        name="password" 
                        placeholder="Entrez votre mot de passe"
                    />
                    <button type="button" class="password-toggle" title="Afficher/masquer">
                        <i class="fas fa-eye-slash"></i>
                    </button>
                </div>
            </div>

            <div class="form-check">
                <input 
                    class="form-check-input" 
                    type="checkbox" 
                    id="emp-remember" 
                    name="remember_me"
                />
                <label class="form-check-label" for="emp-remember">
                    Se souvenir de moi
                </label>
            </div>

            <button type="submit" class="btn-login">
                <i class="fas fa-sign-in-alt"></i> Connexion
            </button>
        </form>

        <!-- Patient Form (hidden by default) -->
        <form id="patientForm" class="d-none" method="POST" action="<?= htmlspecialchars(($basePath ?? '/') . '/login') ?>">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token ?? '') ?>">
            <input type="hidden" name="user_type" value="patient">

            <div class="form-group">
                <label for="pat-email" class="form-label">
                    <i class="fas fa-envelope"></i> Adresse e-mail
                </label>
                <input 
                    type="email" 
                    class="form-control" 
                    id="pat-email" 
                    name="email" 
                    placeholder="Entrez votre adresse e-mail"
                />
            </div>

            <div class="form-group">
                <label for="pat-password" class="form-label">
                    <i class="fas fa-lock"></i> Mot de passe
                </label>
                <div class="password-wrapper">
                    <input 
                        type="password" 
                        class="form-control" 
                        id="pat-password" 
                        name="password" 
                        placeholder="Entrez votre mot de passe"
                    />
                    <button type="button" class="password-toggle" title="Afficher/masquer">
                        <i class="fas fa-eye-slash"></i>
                    </button>
                </div>
            </div>

            <div class="form-check">
                <input 
                    class="form-check-input" 
                    type="checkbox" 
                    id="pat-remember" 
                    name="remember_me"
                >
                <label class="form-check-label" for="pat-remember">
                    Se souvenir de moi
                </label>
            </div>

            <button type="submit" class="btn-login">
                <i class="fas fa-sign-in-alt"></i> Connexion
            </button>

            <div style="text-align: center; margin-top: 15px; padding-top: 15px; border-top: 1px solid #e0e0e0;">
                <p style="color: #999; font-size: 14px; margin-bottom: 10px;">
                    Pas encore inscrit ?
                </p>
                <a href="<?= htmlspecialchars(($basePath ?? '/') . '/register') ?>" class="btn-link-auth">
                    <i class="fas fa-arrow-right"></i> Créer un compte
                </a>
            </div>
        </form>

        <!-- Social Login -->
        <div class="social-login-container" style="margin-top: 25px; margin-bottom: 15px; text-align: center;">
            <div style="display: flex; align-items: center; justify-content: center; margin-bottom: 15px;">
                <div style="height: 1px; background: #e0e0e0; flex: 1;"></div>
                <span style="color: #999; font-size: 13px; padding: 0 10px;">OU</span>
                <div style="height: 1px; background: #e0e0e0; flex: 1;"></div>
            </div>
            
            <div style="display: flex; gap: 15px; justify-content: center;">
                <a href="<?= htmlspecialchars(($basePath ?? '/') . '/oauth/google') ?>" class="btn-social btn-google" style="display: flex; align-items: center; justify-content: center; gap: 10px; padding: 10px 20px; border: 1px solid #ddd; border-radius: 8px; text-decoration: none; color: #333; font-weight: 500; transition: all 0.3s; background: white; flex: 1; box-shadow: 0 2px 4px rgba(0,0,0,0.05);">
                    <img src="https://www.gstatic.com/firebasejs/ui/2.0.0/images/auth/google.svg" alt="Google" style="width: 18px; height: 18px;">
                    Google
                </a>
                <a href="<?= htmlspecialchars(($basePath ?? '/') . '/oauth/apple') ?>" class="btn-social btn-apple" style="display: flex; align-items: center; justify-content: center; gap: 10px; padding: 10px 20px; border: 1px solid #333; border-radius: 8px; text-decoration: none; color: white; font-weight: 500; transition: all 0.3s; background: black; flex: 1; box-shadow: 0 2px 4px rgba(0,0,0,0.2);">
                    <i class="fab fa-apple" style="font-size: 20px;"></i>
                    Apple
                </a>
            </div>
        </div>

        <!-- Links -->
        <div style="text-align: center; margin-top: 25px; padding-top: 20px; border-top: 1px solid #e0e0e0;">
            <p style="color: #999; font-size: 14px; margin-bottom: 10px;">
                Vous avez oublié votre mot de passe ?
            </p>
            <a href="<?= htmlspecialchars(($basePath ?? '/') . '/forgot-password') ?>" class="btn-link-auth">
                <i class="fas fa-redo"></i> Récupérer mon mot de passe
            </a>
        </div>
    </div>
</div>

<script>
    // User type switcher
    document.querySelectorAll('input[name="userType"]').forEach(radio => {
        radio.addEventListener('change', function() {
            const employeeForm = document.getElementById('employeeForm');
            const patientForm = document.getElementById('patientForm');
            
            if (this.value === 'employee') {
                employeeForm.classList.remove('d-none');
                patientForm.classList.add('d-none');
            } else {
                employeeForm.classList.add('d-none');
                patientForm.classList.remove('d-none');
            }
        });
    });
</script>
