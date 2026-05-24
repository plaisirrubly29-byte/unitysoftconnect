<?php
$pageTitle = 'Modifier un Établissement - HospiNet';
?>
<div class="container-fluid py-4">
    <!-- En-tête -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0">Modifier l'Établissement</h1>
                    <p class="text-muted">Modifier les informations de l'établissement</p>
                </div>
                <a href="<?= htmlspecialchars(($basePath ?? '/') . '/etablissements') ?>" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left me-2"></i>Retour
                </a>
            </div>
        </div>
    </div>

    <!-- Messages d'alerte -->
    <?php if (isset($_SESSION['error_message'])): ?>
    <div class="row mb-4">
        <div class="col-12">
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?= htmlspecialchars($_SESSION['error_message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                <?php unset($_SESSION['error_message']); ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Formulaire d'édition -->
    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-light border-bottom">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-hospital me-2"></i>Informations de l'Établissement
                    </h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="<?= htmlspecialchars(($basePath ?? '/') . '/etablissements/' . $etablissement['id_etablissement'] . '/update') ?>" id="etablissementForm">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                        
                        <div class="row g-4">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="nom" class="form-label">Nom de l'établissement <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="nom" name="nom" value="<?= htmlspecialchars($_POST['nom'] ?? $etablissement['nom'] ?? '') ?>" required maxlength="100" pattern="[A-Za-z\u00c0-\u00ff\s'-]+">
                                    <div class="form-text">Lettres, espaces, apostrophes (') et tirets (-) uniquement</div>
                                    <div class="invalid-feedback">Le nom ne peut contenir que des lettres, espaces, apostrophes (') et tirets (-).</div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="code" class="form-label">Matricule de l'établissement</label>
                                    <input type="text" class="form-control" id="code" name="code" value="<?= htmlspecialchars($_POST['code'] ?? $etablissement['code'] ?? '') ?>" maxlength="50" placeholder="Ex: MAT-2026-001" pattern="[A-Za-z0-9-]+">
                                    <div class="form-text">Lettres, chiffres et tirets (-) uniquement</div>
                                    <div class="invalid-feedback">Le matricule ne peut contenir que des lettres, chiffres et tirets (-).</div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="adresse" class="form-label">Adresse <span class="text-danger">*</span></label>
                                    <textarea class="form-control" id="adresse" name="adresse" rows="3" required maxlength="255" pattern="[A-Za-z0-9\u00c0-\u00ff\s#,\-+]+"><?= htmlspecialchars($_POST['adresse'] ?? $etablissement['adresse'] ?? '') ?></textarea>
                                    <div class="form-text">Caractères autorisés : lettres, chiffres, espaces, #, -, +, virgule</div>
                                    <div class="invalid-feedback">L'adresse ne peut contenir que des lettres, chiffres, espaces, #, -, + et virgules.</div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="ville" class="form-label">Ville <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="ville" name="ville" value="<?= htmlspecialchars($_POST['ville'] ?? $etablissement['ville'] ?? '') ?>" required maxlength="100" pattern="[A-Za-z\u00c0-\u00ff\s-]+">
                                    <div class="form-text">Lettres, espaces et tirets (-) uniquement</div>
                                    <div class="invalid-feedback">La ville ne peut contenir que des lettres, espaces et tirets (-).</div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="code_postal" class="form-label">Code Postal <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light" id="codePostalPrefix">HT</span>
                                        <input type="text" class="form-control" id="code_postal" name="code_postal" value="<?php 
                                            $cp = $_POST['code_postal'] ?? $etablissement['code_postal'] ?? '';
                                            // Extraire seulement les 4 chiffres si HT est présent
                                            if (strpos($cp, 'HT') === 0) {
                                                $cp = substr($cp, 2);
                                            }
                                            echo htmlspecialchars($cp);
                                        ?>" required maxlength="4" pattern="\d{4}" placeholder="0000">
                                    </div>
                                    <div class="form-text">4 chiffres uniquement</div>
                                    <div class="invalid-feedback">Le code postal doit contenir exactement 4 chiffres.</div>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="telephone" class="form-label">Téléphone</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light" id="phonePrefix">+(509)</span>
                                        <input type="text" class="form-control" id="telephone" name="telephone" value="<?php 
                                            $tel = $_POST['telephone'] ?? $etablissement['telephone'] ?? '';
                                            // Extraire seulement les 8 chiffres si le format complet est présent
                                            if (strpos($tel, '+(509)') === 0) {
                                                $tel = trim(str_replace('+(509)', '', $tel));
                                            }
                                            echo htmlspecialchars($tel);
                                        ?>" placeholder="00 00 0000" maxlength="11" pattern="\d{2}\s\d{2}\s\d{4}">
                                    </div>
                                    <div class="form-text">Format : 00 00 0000 (8 chiffres avec espaces)</div>
                                    <div class="invalid-feedback">Le numéro doit contenir 8 chiffres au format : 00 00 0000</div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="email" class="form-label">Email</label>
                                    <input type="email" class="form-control" id="email" name="email" value="<?= htmlspecialchars($_POST['email'] ?? $etablissement['email']) ?>" maxlength="255" pattern="[a-z0-9._%+\-]+@[a-z0-9.\-]+\.[a-z]{2,}$">
                                    <div class="form-text">Email valide requis (ex: contact@hopital.ht)</div>
                                    <div class="invalid-feedback">Veuillez entrer une adresse email valide.</div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="type" class="form-label">Type d'établissement *</label>
                                    <select class="form-select" id="type" name="type" required>
                                        <option value="">Sélectionnez un type</option>
                                        <option value="Hôpital" <?= (($_POST['type'] ?? $etablissement['type']) === 'Hôpital') ? 'selected' : '' ?>>Hôpital</option>
                                        <option value="Clinique" <?= (($_POST['type'] ?? $etablissement['type']) === 'Clinique') ? 'selected' : '' ?>>Clinique</option>
                                        <option value="Centre de santé" <?= (($_POST['type'] ?? $etablissement['type']) === 'Centre de santé') ? 'selected' : '' ?>>Centre de santé</option>
                                        <option value="Laboratoire" <?= (($_POST['type'] ?? $etablissement['type']) === 'Laboratoire') ? 'selected' : '' ?>>Laboratoire</option>
                                        <option value="Pharmacie" <?= (($_POST['type'] ?? $etablissement['type']) === 'Pharmacie') ? 'selected' : '' ?>>Pharmacie</option>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Statut</label>
                                    <div>
                                        <span class="badge <?= $etablissement['statut'] === 'Actif' ? 'bg-success' : 'bg-danger' ?>">
                                            <i class="fas fa-circle me-1"></i><?= htmlspecialchars($etablissement['statut']) ?>
                                        </span>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Date de création</label>
                                    <input type="text" class="form-control" value="<?= htmlspecialchars($etablissement['date_creation'] ?? '') ?>" disabled>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row mt-4">
                            <div class="col-12">
                                <button type="submit" class="btn btn-success" id="submitBtn">
                                    <i class="fas fa-save me-2"></i>Mettre à jour
                                </button>
                                <a href="<?= htmlspecialchars(($basePath ?? '/') . '/etablissements') ?>" class="btn btn-outline-secondary ms-2">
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
    const form = document.getElementById('etablissementForm');
    const submitBtn = document.getElementById('submitBtn');
    
    // Configuration des validations
    const validations = {
        nom: {
            pattern: /^[A-Za-z\u00c0-\u00ff\s'-]+$/,
            message: "Le nom ne peut contenir que des lettres, espaces, apostrophes (') et tirets (-)."
        },
        code: {
            pattern: /^[A-Za-z0-9-]*$/,
            message: "Le matricule ne peut contenir que des lettres, chiffres et tirets (-)."
        },
        adresse: {
            pattern: /^[A-Za-z0-9\u00c0-\u00ff\s#,\-+]*$/,
            message: "L'adresse ne peut contenir que des lettres, chiffres, espaces, #, -, + et virgules."
        },
        ville: {
            pattern: /^[A-Za-z\u00c0-\u00ff\s-]*$/,
            message: "La ville ne peut contenir que des lettres, espaces et tirets (-)."
        },
        code_postal: {
            pattern: /^\d{4}$/,
            message: "Le code postal doit contenir exactement 4 chiffres.",
            autoFormat: true
        },
        telephone: {
            pattern: /^\d{2}\s\d{2}\s\d{4}$/,
            message: "Le numéro doit contenir 8 chiffres au format : 00 00 0000",
            autoFormat: true
        },
        email: {
            pattern: /^[a-z0-9._%+\-]+@[a-z0-9.\-]+\.[a-z]{2,}$/i,
            message: "Veuillez entrer une adresse email valide."
        }
    };
    
    // Gestion du code postal - seulement 4 chiffres
    const codePostalField = document.getElementById('code_postal');
    codePostalField?.addEventListener('input', function(e) {
        // Supprimer tout ce qui n'est pas un chiffre
        let value = this.value.replace(/\D/g, '');
        
        // Limiter à 4 chiffres
        value = value.substring(0, 4);
        
        this.value = value;
        
        // Validation
        if (value.length === 4) {
            this.classList.remove('is-invalid');
            this.classList.add('is-valid');
        } else if (value.length > 0) {
            this.classList.add('is-invalid');
            this.classList.remove('is-valid');
        } else {
            this.classList.remove('is-invalid', 'is-valid');
        }
    });
    
    // Gestion du téléphone avec formatage automatique
    const telephoneField = document.getElementById('telephone');
    telephoneField?.addEventListener('input', function(e) {
        // Supprimer tout ce qui n'est pas un chiffre
        let value = this.value.replace(/\D/g, '');
        
        // Limiter à 8 chiffres
        value = value.substring(0, 8);
        
        // Formater : 00 00 0000
        let formatted = '';
        if (value.length > 0) {
            formatted = value.substring(0, 2);
        }
        if (value.length >= 3) {
            formatted += ' ' + value.substring(2, 4);
        }
        if (value.length >= 5) {
            formatted += ' ' + value.substring(4, 8);
        }
        
        this.value = formatted;
        
        // Validation
        if (value.length === 8) {
            this.classList.remove('is-invalid');
            this.classList.add('is-valid');
        } else if (value.length > 0) {
            this.classList.add('is-invalid');
            this.classList.remove('is-valid');
        }
    });
    
    // Validation en temps réel pour tous les champs
    Object.keys(validations).forEach(fieldId => {
        const field = document.getElementById(fieldId);
        if (!field) return;
        
        const validation = validations[fieldId];
        
        field.addEventListener('input', function() {
            // Ne pas valider les champs avec formatage automatique ici
            if (validation.autoFormat) return;
            
            const value = this.value;
            
            if (value === '' || validation.pattern.test(value)) {
                this.classList.remove('is-invalid');
                if (value !== '') {
                    this.classList.add('is-valid');
                }
            } else {
                this.classList.add('is-invalid');
                this.classList.remove('is-valid');
            }
        });
        
        field.addEventListener('blur', function() {
            const value = this.value.trim();
            
            if (validation.autoFormat) return;
            
            if (this.hasAttribute('required') && value === '') {
                this.classList.add('is-invalid');
                this.classList.remove('is-valid');
            } else if (value !== '' && !validation.pattern.test(value)) {
                this.classList.add('is-invalid');
                this.classList.remove('is-valid');
            }
        });
    });
    
    // Validation avant soumission
    form.addEventListener('submit', function(e) {
        let isValid = true;
        let firstInvalidField = null;
        
        Object.keys(validations).forEach(fieldId => {
            const field = document.getElementById(fieldId);
            if (!field) return;
            
            const validation = validations[fieldId];
            const value = field.value.trim();
            
            if (field.hasAttribute('required') && value === '') {
                field.classList.add('is-invalid');
                isValid = false;
                if (!firstInvalidField) firstInvalidField = field;
            }
            else if (value !== '' && !validation.pattern.test(value)) {
                field.classList.add('is-invalid');
                isValid = false;
                if (!firstInvalidField) firstInvalidField = field;
            }
        });
        
        if (!isValid) {
            e.preventDefault();
            if (firstInvalidField) {
                firstInvalidField.focus();
                firstInvalidField.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
            
            const alert = document.createElement('div');
            alert.className = 'alert alert-danger alert-dismissible fade show position-fixed';
            alert.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 350px;';
            alert.innerHTML = `
                <i class="fas fa-exclamation-triangle me-2"></i>
                <strong>Erreur de validation</strong><br>
                Veuillez corriger les champs en rouge avant de soumettre.
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;
            document.body.appendChild(alert);
            setTimeout(() => {
                alert.classList.remove('show');
                setTimeout(() => alert.remove(), 150);
            }, 5000);
            
            return false;
        }
        
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Mise à jour en cours...';
    });
});
</script>