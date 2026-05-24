<?php
$pageTitle = 'Mot de passe réinitialisé - HospiNet';
?>

<div class="container-fluid py-4">
    <!-- En-tête -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0">Mot de passe réinitialisé</h1>
                    <p class="text-muted">Nouveau mot de passe pour <?= htmlspecialchars($username) ?></p>
                </div>
                <a href="/users" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left me-2"></i>Retour
                </a>
            </div>
        </div>
    </div>

    <!-- Message de succès -->
    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-light border-bottom">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-key me-2"></i>Nouveau mot de passe
                    </h5>
                </div>
                <div class="card-body text-center">
                    <div class="mb-4">
                        <i class="fas fa-check-circle fa-3x text-success"></i>
                    </div>
                    
                    <h4 class="mb-3">Mot de passe réinitialisé avec succès !</h4>
                    
                    <div class="alert alert-warning text-start">
                        <h6 class="alert-heading"><i class="fas fa-exclamation-triangle me-2"></i>Important</h6>
                        <p class="mb-0">Veuillez communiquer ce mot de passe à l'utilisateur et lui demander de le changer dès sa prochaine connexion.</p>
                    </div>
                    
                    <div class="mb-4">
                        <div class="input-group mb-3">
                            <input type="text" class="form-control" id="newPassword" value="<?= htmlspecialchars($newPassword) ?>" readonly>
                            <button class="btn btn-outline-secondary" type="button" id="copyButton">
                                <i class="fas fa-copy me-1"></i>Copier
                            </button>
                        </div>
                    </div>
                    
                    <div class="d-grid gap-2 d-md-flex justify-content-md-center">
                        <a href="/users" class="btn btn-primary">
                            <i class="fas fa-users me-2"></i>Retour à la gestion des utilisateurs
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const copyButton = document.getElementById('copyButton');
    const passwordInput = document.getElementById('newPassword');
    
    copyButton.addEventListener('click', function() {
        passwordInput.select();
        document.execCommand('copy');
        
        // Changement temporaire du texte du bouton
        const originalText = copyButton.innerHTML;
        copyButton.innerHTML = '<i class="fas fa-check me-1"></i>Copié!';
        
        setTimeout(function() {
            copyButton.innerHTML = originalText;
        }, 2000);
    });
});
</script>