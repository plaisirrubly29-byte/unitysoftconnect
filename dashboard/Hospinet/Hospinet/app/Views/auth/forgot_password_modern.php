<div class="auth-container">
    <!-- Colonne gauche: Informations -->
    <div class="auth-left">
        <h2><i class="fas fa-key"></i> Récupération de Mot de Passe</h2>
        <p>Nous vous aiderons à récupérer l'accès à votre compte HospiNet en quelques étapes simples.</p>
        
        <ul class="auth-features">
            <li>
                <i class="fas fa-envelope"></i>
                <span>Lien de réinitialisation par email</span>
            </li>
            <li>
                <i class="fas fa-clock"></i>
                <span>Lien valide pendant 24 heures</span>
            </li>
            <li>
                <i class="fas fa-shield-alt"></i>
                <span>Processus sécurisé et chiffré</span>
            </li>
            <li>
                <i class="fas fa-check-circle"></i>
                <span>Confirmation instantanée</span>
            </li>
        </ul>

        <div style="margin-top: 40px; padding-top: 30px; border-top: 1px solid rgba(255,255,255,0.2);">
            <p style="font-size: 14px; opacity: 0.85; margin-bottom: 10px;">
                <strong>Vous vous souvenez de votre mot de passe ?</strong>
            </p>
            <a href="<?= htmlspecialchars(($basePath ?? '/') . '/login') ?>" style="display: inline-flex; align-items: center; gap: 8px; color: white; text-decoration: none; font-weight: 600; opacity: 0.95; transition: opacity 0.3s;">
                <i class="fas fa-sign-in-alt"></i> Se connecter
            </a>
        </div>
    </div>

    <!-- Colonne droite: Formulaire -->
    <div class="auth-right">
        <h3>Mot de Passe Oublié</h3>
        <p class="auth-subtitle">Nous vous enverrons un lien de réinitialisation</p>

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

        <div class="alert alert-info" style="border-left: 4px solid var(--primary-light);">
            <i class="fas fa-info-circle"></i> 
            <small>Entrez votre adresse email ou nom d'utilisateur associé à votre compte.</small>
        </div>

        <form method="POST" action="<?= htmlspecialchars(($basePath ?? '/') . '/forgot-password') ?>" novalidate>
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token ?? '') ?>">

            <div class="form-group">
                <label for="identifier" class="form-label">
                    <i class="fas fa-envelope"></i> Email ou Nom d'utilisateur
                </label>
                <input 
                    type="text" 
                    class="form-control" 
                    id="identifier" 
                    name="identifier" 
                    placeholder="exemple@email.com ou nomutilisateur"
                    required
                >
            </div>

            <button type="submit" class="btn-login">
                <i class="fas fa-paper-plane"></i> Envoyer le lien de réinitialisation
            </button>

            <div style="background-color: #f8f9fa; padding: 16px; border-radius: 8px; margin-top: 20px; border-left: 4px solid var(--primary-light);">
                <p style="font-size: 14px; color: #666; margin: 0;">
                    <strong><i class="fas fa-lightbulb"></i> Conseil :</strong> Vérifiez votre dossier spam ou courrier indésirable si vous ne recevez pas l'email dans les 5 minutes.
                </p>
            </div>

            <div style="text-align: center; margin-top: 25px; padding-top: 20px; border-top: 1px solid #e0e0e0;">
                <p style="color: #999; font-size: 14px; margin-bottom: 10px;">
                    Besoin d'aide ?
                </p>
                <a href="#" class="btn-link-auth" style="margin-right: 15px;">
                    <i class="fas fa-comment"></i> Contacter le support
                </a>
                <a href="<?= htmlspecialchars(($basePath ?? '/') . '/login') ?>" class="btn-link-auth">
                    <i class="fas fa-arrow-left"></i> Retour
                </a>
            </div>
        </form>
    </div>
</div>
