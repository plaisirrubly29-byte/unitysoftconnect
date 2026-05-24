<?php $pageTitle = 'Créer un patient - HospiNet'; ?>
<div class="container py-4">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <div>
      <h3 class="mb-0">Nouveau patient</h3>
      <p class="text-muted">Créer un patient selon les spécifications officielles</p>
    </div>
    <a class="btn btn-outline-secondary" href="<?= htmlspecialchars(($basePath ?? '/') . '/patients') ?>">
      <i class="fas fa-arrow-left me-2"></i>Retour
    </a>
  </div>
  
  <!-- Messages d'erreur -->
  <?php if (!empty($error)): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
      <?= htmlspecialchars($error) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endif; ?>
  
  <?php if (!empty($errors) && is_array($errors)): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
      <ul class="mb-0">
        <?php foreach ($errors as $e): ?>
          <li><?= htmlspecialchars($e) ?></li>
        <?php endforeach; ?>
      </ul>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endif; ?>
  
  <div class="card shadow-sm border-0">
    <div class="card-header bg-success text-white">
      <h5 class="card-title mb-0">
        <i class="fas fa-user-injured me-2"></i>Informations du patient
      </h5>
    </div>
    <div class="card-body">
      <form method="post" action="<?= htmlspecialchars(($basePath ?? '/') . '/patients/store') ?>" autocomplete="off" id="patientForm">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken ?? '') ?>">
        
        <div class="row g-4">
          <!-- Section 1: Sélection de l'utilisateur existant -->
          <div class="col-12">
            <div class="border rounded p-3 bg-light">
              <h6 class="mb-3"><i class="fas fa-user me-2"></i>Sélection de l'utilisateur</h6>
              <div class="mb-3">
                <label for="id_utilisateur" class="form-label">Utilisateur <span class="text-danger">*</span></label>
                <select class="form-select" id="id_utilisateur" name="id_utilisateur" required>
                  <option value="">Sélectionnez un utilisateur existant</option>
                  <?php if (isset($utilisateurs) && is_array($utilisateurs)): ?>
                    <?php foreach ($utilisateurs as $utilisateur): ?>
                      <option value="<?= htmlspecialchars($utilisateur['id_utilisateur']) ?>" 
                        <?= (($_POST['id_utilisateur'] ?? '') == $utilisateur['id_utilisateur']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($utilisateur['nom']) ?> <?= htmlspecialchars($utilisateur['prenom']) ?> (<?= htmlspecialchars($utilisateur['email']) ?>)
                      </option>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </select>
                <div class="form-text">Sélectionnez un utilisateur déjà créé dans le système</div>
              </div>
              
              <div class="alert alert-info">
                <i class="fas fa-info-circle me-2"></i>
                <strong>Note importante :</strong> Selon les spécifications officielles, un patient est un utilisateur existant. 
                Vous devez d'abord créer un utilisateur, puis l'associer en tant que patient.
              </div>
            </div>
          </div>
          
          <!-- Section 2: Informations complémentaires (facultatives) -->
          <div class="col-12">
            <div class="border rounded p-3">
              <h6 class="mb-3"><i class="fas fa-file-medical me-2"></i>Informations médicales (facultatives)</h6>
              
              <div class="row g-3">
                <div class="col-md-6">
                  <label for="groupe_sanguin" class="form-label">Groupe sanguin</label>
                  <select class="form-select" id="groupe_sanguin" name="groupe_sanguin">
                    <option value="">Non spécifié</option>
                    <option value="A+">A+</option>
                    <option value="A-">A-</option>
                    <option value="B+">B+</option>
                    <option value="B-">B-</option>
                    <option value="AB+">AB+</option>
                    <option value="AB-">AB-</option>
                    <option value="O+">O+</option>
                    <option value="O-">O-</option>
                  </select>
                </div>
                
                <div class="col-md-6">
                  <label for="numero_secu" class="form-label">Numéro de sécurité sociale</label>
                  <input type="text" class="form-control" id="numero_secu" name="numero_secu" maxlength="15">
                </div>
                
                <div class="col-md-12">
                  <label for="allergies" class="form-label">Allergies connues</label>
                  <textarea class="form-control" id="allergies" name="allergies" rows="2" placeholder="Listez les allergies séparées par des virgules..."></textarea>
                </div>
                
                <div class="col-md-12">
                  <label for="antecedents" class="form-label">Antécédents médicaux</label>
                  <textarea class="form-control" id="antecedents" name="antecedents" rows="2" placeholder="Informations sur les antécédents médicaux..."></textarea>
                </div>
              </div>
            </div>
          </div>
        </div>
        
        <div class="row mt-4">
          <div class="col-12">
            <div class="d-flex justify-content-between">
              <div>
                <button class="btn btn-success" type="submit" id="submitBtn">
                  <i class="fas fa-user-injured me-2"></i>Créer le patient
                </button>
                <a class="btn btn-outline-secondary ms-2" href="<?= htmlspecialchars(($basePath ?? '/') . '/patients') ?>">
                  <i class="fas fa-times me-2"></i>Annuler
                </a>
              </div>
              <div>
                <a class="btn btn-primary" href="<?= htmlspecialchars(($basePath ?? '/') . '/users/create') ?>">
                  <i class="fas fa-user-plus me-2"></i>Créer un utilisateur
                </a>
              </div>
            </div>
          </div>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  const form = document.getElementById('patientForm');
  const submitBtn = document.getElementById('submitBtn');
  
  // Désactivation du bouton pendant la soumission
  form.addEventListener('submit', function() {
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Création en cours...';
  });
  
  // Validation de la sélection utilisateur
  const utilisateurSelect = document.getElementById('id_utilisateur');
  utilisateurSelect.addEventListener('change', function() {
    if (this.value) {
      this.classList.remove('is-invalid');
    }
  });
});
</script>

