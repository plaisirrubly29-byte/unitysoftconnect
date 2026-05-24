<?php
$pageTitle = 'Ajouter un Personnel - HospiNet';
?>

<div class="container-fluid py-4">
    <!-- En-tête -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0">Ajouter un Membre du Personnel</h1>
                    <p class="text-muted">Créer un nouveau compte pour un membre de l'équipe</p>
                </div>
                <a href="/personnel" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left me-2"></i>Retour
                </a>
            </div>
        </div>
    </div>

    <!-- Messages d'erreur -->
    <?php if (isset($error)): ?>
    <div class="row mb-4">
        <div class="col-12">
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?= htmlspecialchars($error) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Formulaire d'ajout -->
    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-light border-bottom">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-user-plus me-2"></i>Informations du Personnel
                    </h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="/personnel">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                        
                        <div class="row g-4">
                            <!-- Informations personnelles -->
                            <div class="col-md-6">
                                <h6 class="fw-bold mb-3">Informations Personnelles</h6>
                                
                                <div class="mb-3">
                                    <label for="nom" class="form-label">Nom *</label>
                                    <input type="text" class="form-control" id="nom" name="nom" value="<?= htmlspecialchars($formData['nom'] ?? '') ?>" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="prenom" class="form-label">Prénom *</label>
                                    <input type="text" class="form-control" id="prenom" name="prenom" value="<?= htmlspecialchars($formData['prenom'] ?? '') ?>" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="sexe" class="form-label">Sexe</label>
                                    <select class="form-select" id="sexe" name="sexe">
                                        <option value="M" <?= (isset($formData['sexe']) && $formData['sexe'] === 'M') ? 'selected' : '' ?>>Masculin</option>
                                        <option value="F" <?= (isset($formData['sexe']) && $formData['sexe'] === 'F') ? 'selected' : '' ?>>Féminin</option>
                                        <option value="Autre" <?= (!isset($formData['sexe']) || $formData['sexe'] === 'Autre') ? 'selected' : '' ?>>Autre</option>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="date_naissance" class="form-label">Date de Naissance</label>
                                    <input type="date" class="form-control" id="date_naissance" name="date_naissance" value="<?= htmlspecialchars($formData['date_naissance'] ?? '') ?>">
                                </div>
                                
                                <div class="mb-3">
                                    <label for="adresse" class="form-label">Adresse</label>
                                    <textarea class="form-control" id="adresse" name="adresse" rows="2"><?= htmlspecialchars($formData['adresse'] ?? '') ?></textarea>
                                </div>
                            </div>
                            
                            <!-- Informations de contact et système -->
                            <div class="col-md-6">
                                <h6 class="fw-bold mb-3">Informations de Contact et Système</h6>
                                
                                <div class="mb-3">
                                    <label for="email" class="form-label">Email *</label>
                                    <input type="email" class="form-control" id="email" name="email" value="<?= htmlspecialchars($formData['email'] ?? '') ?>" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="telephone" class="form-label">Téléphone</label>
                                    <input type="text" class="form-control" id="telephone" name="telephone" value="<?= htmlspecialchars($formData['telephone'] ?? '') ?>">
                                </div>
                                
                                <div class="mb-3">
                                    <label for="username" class="form-label">Nom d'utilisateur *</label>
                                    <input type="text" class="form-control" id="username" name="username" value="<?= htmlspecialchars($formData['username'] ?? '') ?>" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="password" class="form-label">Mot de passe *</label>
                                    <input type="password" class="form-control" id="password" name="password" required>
                                    <div class="form-text">Le mot de passe doit contenir au moins 8 caractères.</div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="role" class="form-label">Rôle *</label>
                                    <select class="form-select" id="role" name="role" required>
                                        <option value="Infirmier" <?= (isset($formData['role']) && $formData['role'] === 'Infirmier') ? 'selected' : '' ?>>Infirmier</option>
                                        <option value="Medecin" <?= (isset($formData['role']) && $formData['role'] === 'Medecin') ? 'selected' : '' ?>>Médecin</option>
                                        <option value="Secretaire" <?= (isset($formData['role']) && $formData['role'] === 'Secretaire') ? 'selected' : '' ?>>Secrétaire</option>
                                        <option value="Admin" <?= (isset($formData['role']) && $formData['role'] === 'Admin') ? 'selected' : '' ?>>Administrateur</option>
                                    </select>
                                </div>
                                
                                <div class="mb-3" id="specialite-field" style="display: <?= (isset($formData['role']) && $formData['role'] === 'Medecin') ? 'block' : 'none' ?>;">
                                    <label for="specialite" class="form-label">Spécialité</label>
                                    <input type="text" class="form-control" id="specialite" name="specialite" value="<?= htmlspecialchars($formData['specialite'] ?? 'Généraliste') ?>">
                                </div>
                                
                                <div class="mb-3">
                                    <label for="fonction" class="form-label">Fonction</label>
                                    <input type="text" class="form-control" id="fonction" name="fonction" value="<?= htmlspecialchars($formData['fonction'] ?? '') ?>">
                                </div>
                                
                                <div class="mb-3">
                                    <label for="id_etablissement" class="form-label">Établissement</label>
                                    <select class="form-select" id="id_etablissement" name="id_etablissement" required>
                                        <option value="">Sélectionnez un établissement</option>
                                        <?php foreach ($etablissements as $etablissement): ?>
                                        <option value="<?= $etablissement['id_etablissement'] ?>" <?= (isset($formData['id_etablissement']) && $formData['id_etablissement'] == $etablissement['id_etablissement']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($etablissement['nom']) ?> (<?= htmlspecialchars($etablissement['type']) ?>)
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="departement" class="form-label">Département</label>
                                    <input type="text" class="form-control" id="departement" name="departement" value="<?= htmlspecialchars($formData['departement'] ?? '') ?>">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row mt-4">
                            <div class="col-12">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-2"></i>Créer le Personnel
                                </button>
                                <a href="/personnel" class="btn btn-outline-secondary ms-2">
                                    <i class="fas fa-times me-2"></i>Annuler
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const roleSelect = document.getElementById('role');
    const specialiteField = document.getElementById('specialite-field');
    
    roleSelect.addEventListener('change', function() {
        if (this.value === 'Medecin') {
            specialiteField.style.display = 'block';
        } else {
            specialiteField.style.display = 'none';
        }
    });
});
</script>