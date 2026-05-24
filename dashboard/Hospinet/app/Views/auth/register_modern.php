<div class="auth-container">
    <!-- Colonne gauche: Informations -->
    <div class="auth-left">
        <h2><i class="fas fa-user-plus"></i> Créer un Compte</h2>
        <p>Inscrivez-vous dès maintenant et accédez à tous les services HospiNet.</p>
        
        <ul class="auth-features">
            <li>
                <i class="fas fa-check-circle"></i>
                <span>Inscription rapide et facile</span>
            </li>
            <li>
                <i class="fas fa-lock"></i>
                <span>Données personnelles sécurisées</span>
            </li>
            <li>
                <i class="fas fa-user-md"></i>
                <span>Suivi médical complet</span>
            </li>
            <li>
                <i class="fas fa-bell"></i>
                <span>Notifications en temps réel</span>
            </li>
        </ul>

        <div style="margin-top: 40px; padding-top: 30px; border-top: 1px solid rgba(255,255,255,0.2);">
            <p style="font-size: 14px; opacity: 0.85; margin-bottom: 10px;">
                <strong>Vous avez déjà un compte ?</strong>
            </p>
            <a href="<?= htmlspecialchars(($basePath ?? '/') . '/login') ?>" style="display: inline-flex; align-items: center; gap: 8px; color: white; text-decoration: none; font-weight: 600; opacity: 0.95; transition: opacity 0.3s;">
                <i class="fas fa-sign-in-alt"></i> Se connecter
            </a>
        </div>
    </div>

    <!-- Colonne droite: Formulaire -->
    <div class="auth-right">
        <h3>Inscription Patient</h3>
        <p class="auth-subtitle">Créez votre compte en quelques minutes</p>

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
        
        <?php if (isset($info) && $info): ?>
            <div class="alert alert-info alert-dismissible fade show" role="alert">
                <i class="fas fa-info-circle"></i> <?= htmlspecialchars($info) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <form method="POST" action="<?= htmlspecialchars(($basePath ?? '/') . '/register') ?>" novalidate>
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token ?? '') ?>">

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                <div class="form-group" style="margin-bottom: 12px;">
                    <label for="first_name" class="form-label">
                        <i class="fas fa-user"></i> Prénom
                    </label>
                    <input 
                        type="text" 
                        class="form-control" 
                        id="first_name" 
                        name="first_name" 
                        placeholder="Votre prénom"
                        value="<?= htmlspecialchars($prefill_first_name ?? '') ?>"
                        required
                    >
                </div>

                <div class="form-group" style="margin-bottom: 12px;">
                    <label for="last_name" class="form-label">
                        <i class="fas fa-user"></i> Nom
                    </label>
                    <input 
                        type="text" 
                        class="form-control" 
                        id="last_name" 
                        name="last_name" 
                        placeholder="Votre nom"
                        value="<?= htmlspecialchars($prefill_last_name ?? '') ?>"
                        required
                    >
                </div>
            </div>

            <div class="form-group">
                <label for="email" class="form-label">
                    <i class="fas fa-envelope"></i> Adresse e-mail
                </label>
                <input 
                    type="email" 
                    class="form-control" 
                    id="email" 
                    name="email" 
                    placeholder="exemple@email.com"
                    value="<?= htmlspecialchars($prefill_email ?? '') ?>"
                    required
                >
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                <div class="form-group" style="margin-bottom: 12px;">
                    <label for="phone" class="form-label">
                        <i class="fas fa-phone"></i> Téléphone
                    </label>
                    <input 
                        type="tel" 
                        class="form-control" 
                        id="phone" 
                        name="phone" 
                        placeholder="+33 6 XX XX XX XX"
                    >
                </div>

                <div class="form-group" style="margin-bottom: 12px;">
                    <label for="date_of_birth" class="form-label">
                        <i class="fas fa-calendar"></i> Date de naissance
                    </label>
                    <input 
                        type="date" 
                        class="form-control" 
                        id="date_of_birth" 
                        name="date_of_birth"
                    >
                </div>
            </div>

            <div class="form-group">
                <label for="password" class="form-label">
                    <i class="fas fa-lock"></i> Mot de passe
                </label>
                <div class="password-wrapper">
                    <input 
                        type="password" 
                        class="form-control" 
                        id="password" 
                        name="password" 
                        placeholder="Au moins 8 caractères"
                        required
                    >
                    <button type="button" class="password-toggle" title="Afficher/masquer">
                        <i class="fas fa-eye-slash"></i>
                    </button>
                </div>
                <small style="color: #999; display: block; margin-top: 6px;">
                    <i class="fas fa-info-circle"></i> Minimum 8 caractères avec majuscules, minuscules et chiffres
                </small>
            </div>

            <div class="form-group">
                <label for="password_confirm" class="form-label">
                    <i class="fas fa-lock"></i> Confirmer le mot de passe
                </label>
                <div class="password-wrapper">
                    <input 
                        type="password" 
                        class="form-control" 
                        id="password_confirm" 
                        name="password_confirm" 
                        placeholder="Confirmez votre mot de passe"
                        required
                    >
                    <button type="button" class="password-toggle" title="Afficher/masquer">
                        <i class="fas fa-eye-slash"></i>
                    </button>
                </div>
            </div>

            <div class="form-check">
                <input 
                    class="form-check-input" 
                    type="checkbox" 
                    id="terms" 
                    name="terms_accepted"
                    required
                >
                <label class="form-check-label" for="terms">
                    J'accepte les <a href="#" style="color: var(--primary); text-decoration: none;">conditions d'utilisation</a> et la <a href="#" style="color: var(--primary); text-decoration: none;">politique de confidentialité</a>
                </label>
            </div>

            <button type="submit" class="btn-login">
                <i class="fas fa-user-plus"></i> Créer mon compte
            </button>

            <div style="text-align: center; margin-top: 20px; padding-top: 20px; border-top: 1px solid #e0e0e0;">
                <p style="color: #999; font-size: 14px;">
                    Vous avez déjà un compte ?
                    <a href="<?= htmlspecialchars(($basePath ?? '/') . '/login') ?>" class="btn-link-auth">
                        Se connecter
                    </a>
                </p>
            </div>

            <!-- Social Login -->
            <div class="social-login-container" style="margin-top: 25px; margin-bottom: 15px; text-align: center;">
                <div style="display: flex; align-items: center; justify-content: center; margin-bottom: 15px;">
                    <div style="height: 1px; background: #e0e0e0; flex: 1;"></div>
                    <span style="color: #999; font-size: 13px; padding: 0 10px;">OU S'INSCRIRE AVEC</span>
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
        </form>
    </div>
</div>
