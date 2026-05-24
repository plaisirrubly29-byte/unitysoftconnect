<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Changement de mot de passe obligatoire - HospiNet</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?= htmlspecialchars(($basePath ?? '') . '/assets/css/auth.css') ?>">
    <style>
        .password-requirements {
            font-size: 0.875rem;
            margin-top: 0.5rem;
        }
        .requirement {
            padding: 0.25rem 0;
        }
        .requirement.valid {
            color: #28a745;
        }
        .requirement.invalid {
            color: #dc3545;
        }
        .requirement i {
            width: 20px;
        }
        .alert-warning {
            border-left: 4px solid #ff9800;
        }
    </style>
</head>
<body class="auth-modern-body">
    <div class="auth-modern-container">
        <div class="auth-modern-card">
            <!-- Header -->
            <div class="auth-modern-header">
                <div class="auth-logo-container">
                    <i class="fas fa-hospital-alt auth-logo-icon"></i>
                    <h1 class="auth-logo-text">HospiNet</h1>
                </div>
                <h2 class="auth-title">Changement de mot de passe obligatoire</h2>
                <p class="auth-subtitle">
                    <i class="fas fa-shield-alt text-warning"></i>
                    Pour des raisons de sécurité, vous devez changer votre mot de passe temporaire
                </p>
            </div>

            <!-- Alert Warning -->
            <div class="alert alert-warning" role="alert">
                <i class="fas fa-exclamation-triangle me-2"></i>
                <strong>Première connexion détectée</strong><br>
                Le mot de passe actuel est temporaire. Veuillez créer un nouveau mot de passe sécurisé pour continuer.
            </div>

            <!-- Error Message -->
            <?php if (isset($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i>
                <?= htmlspecialchars($error) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <!-- Form -->
            <form method="POST" action="<?= htmlspecialchars(($basePath ?? '') . '/auth/change-first-password') ?>" id="changePasswordForm" class="auth-modern-form">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token ?? '') ?>">

                <!-- Current Password -->
                <div class="form-floating mb-3">
                    <input type="password" 
                           class="form-control" 
                           id="current_password" 
                           name="current_password" 
                           placeholder="Mot de passe actuel"
                           required>
                    <label for="current_password">
                        <i class="fas fa-key me-2"></i>Mot de passe actuel (temporaire)
                    </label>
                </div>

                <!-- New Password -->
                <div class="form-floating mb-3">
                    <input type="password" 
                           class="form-control" 
                           id="new_password" 
                           name="new_password" 
                           placeholder="Nouveau mot de passe"
                           required
                           minlength="8">
                    <label for="new_password">
                        <i class="fas fa-lock me-2"></i>Nouveau mot de passe
                    </label>
                </div>

                <!-- Confirm New Password -->
                <div class="form-floating mb-3">
                    <input type="password" 
                           class="form-control" 
                           id="confirm_password" 
                           name="confirm_password" 
                           placeholder="Confirmer le nouveau mot de passe"
                           required
                           minlength="8">
                    <label for="confirm_password">
                        <i class="fas fa-lock me-2"></i>Confirmer le nouveau mot de passe
                    </label>
                </div>

                <!-- Password Requirements -->
                <div class="password-requirements">
                    <h6 class="mb-2"><i class="fas fa-info-circle me-1"></i> Exigences du mot de passe :</h6>
                    <div class="requirement" id="req-length">
                        <i class="fas fa-circle-xmark"></i>
                        <span>Au moins 8 caractères</span>
                    </div>
                    <div class="requirement" id="req-uppercase">
                        <i class="fas fa-circle-xmark"></i>
                        <span>Au moins une lettre majuscule</span>
                    </div>
                    <div class="requirement" id="req-lowercase">
                        <i class="fas fa-circle-xmark"></i>
                        <span>Au moins une lettre minuscule</span>
                    </div>
                    <div class="requirement" id="req-number">
                        <i class="fas fa-circle-xmark"></i>
                        <span>Au moins un chiffre</span>
                    </div>
                    <div class="requirement" id="req-special">
                        <i class="fas fa-circle-xmark"></i>
                        <span>Au moins un caractère spécial (!@#$%^&*)</span>
                    </div>
                    <div class="requirement" id="req-match">
                        <i class="fas fa-circle-xmark"></i>
                        <span>Les mots de passe correspondent</span>
                    </div>
                </div>

                <!-- Submit Button -->
                <button type="submit" class="btn btn-primary w-100 btn-lg mt-4" id="submitBtn" disabled>
                    <i class="fas fa-check-circle me-2"></i>
                    Changer le mot de passe et continuer
                </button>
            </form>

            <!-- Info Footer -->
            <div class="alert alert-info mt-3" role="alert">
                <i class="fas fa-lightbulb me-2"></i>
                <small>
                    <strong>Conseil :</strong> Utilisez un mot de passe unique que vous n'utilisez nulle part ailleurs.
                    Évitez d'utiliser des informations personnelles facilement devinables.
                </small>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const newPassword = document.getElementById('new_password');
        const confirmPassword = document.getElementById('confirm_password');
        const submitBtn = document.getElementById('submitBtn');
        const form = document.getElementById('changePasswordForm');

        // Validation en temps réel
        function validatePassword() {
            const password = newPassword.value;
            const confirm = confirmPassword.value;
            
            // Vérification des exigences
            const hasLength = password.length >= 8;
            const hasUppercase = /[A-Z]/.test(password);
            const hasLowercase = /[a-z]/.test(password);
            const hasNumber = /[0-9]/.test(password);
            const hasSpecial = /[!@#$%^&*]/.test(password);
            const passwordsMatch = password === confirm && password.length > 0;
            
            // Mise à jour de l'affichage
            updateRequirement('req-length', hasLength);
            updateRequirement('req-uppercase', hasUppercase);
            updateRequirement('req-lowercase', hasLowercase);
            updateRequirement('req-number', hasNumber);
            updateRequirement('req-special', hasSpecial);
            updateRequirement('req-match', passwordsMatch);
            
            // Activer/désactiver le bouton
            const allValid = hasLength && hasUppercase && hasLowercase && 
                           hasNumber && hasSpecial && passwordsMatch;
            submitBtn.disabled = !allValid;
        }

        function updateRequirement(id, isValid) {
            const element = document.getElementById(id);
            const icon = element.querySelector('i');
            
            if (isValid) {
                element.classList.add('valid');
                element.classList.remove('invalid');
                icon.className = 'fas fa-circle-check';
            } else {
                element.classList.add('invalid');
                element.classList.remove('valid');
                icon.className = 'fas fa-circle-xmark';
            }
        }

        // Événements
        newPassword.addEventListener('input', validatePassword);
        confirmPassword.addEventListener('input', validatePassword);

        // Validation finale avant soumission
        form.addEventListener('submit', function(e) {
            const password = newPassword.value;
            const confirm = confirmPassword.value;
            
            if (password !== confirm) {
                e.preventDefault();
                alert('Les mots de passe ne correspondent pas.');
                return false;
            }
            
            if (password.length < 8) {
                e.preventDefault();
                alert('Le mot de passe doit contenir au moins 8 caractères.');
                return false;
            }
        });
    </script>
</body>
</html>
