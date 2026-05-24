<?php
$pageTitle = 'Créer un Établissement - HospiNet';
?>
<div class="container-fluid py-4">
    <!-- En-tête -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0">Nouvel Établissement</h1>
                    <p class="text-muted">Créer un établissement selon les spécifications officielles</p>
                </div>
                <a href="<?= htmlspecialchars(($basePath ?? '/') . '/etablissements') ?>" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left me-2"></i>Retour
                </a>
            </div>
        </div>
    </div>

    <!-- Messages d'erreur -->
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

    <!-- Formulaire de création -->
    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-primary text-white">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-hospital me-2"></i>Informations de l'Établissement
                    </h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="<?= htmlspecialchars(($basePath ?? '/') . '/etablissements') ?>" id="etablissementForm">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                        
                        <div class="row g-4">
                            <!-- Colonne gauche - Informations principales -->
                            <div class="col-md-6">
                                <div class="border rounded p-3 bg-light mb-4">
                                    <h6 class="fw-bold mb-3"><i class="fas fa-info-circle me-2"></i>Informations obligatoires</h6>
                                    
                                    <div class="mb-3">
                                        <label for="nom" class="form-label">Nom de l'établissement <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="nom" name="nom" value="<?= htmlspecialchars($_POST['nom'] ?? '') ?>" required maxlength="100" pattern="[A-Za-zÀ-ÿ\s'-]+">
                                        <div class="form-text">Nom officiel (lettres, espaces, apostrophes et tirets uniquement)</div>
                                        <div class="invalid-feedback">Le nom ne peut contenir que des lettres, espaces, apostrophes (') et tirets (-).</div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="code" class="form-label">Matricule de l'établissement</label>
                                        <input type="text" class="form-control" id="code" name="code" value="<?= htmlspecialchars($_POST['code'] ?? '') ?>" maxlength="50" placeholder="Ex: MAT-2026-001" pattern="[A-Za-z0-9-]+">
                                        <div class="form-text">Code unique (lettres, chiffres et tirets uniquement)</div>
                                        <div class="invalid-feedback">Le matricule ne peut contenir que des lettres, chiffres et tirets (-).</div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="type" class="form-label">Type d'établissement <span class="text-danger">*</span></label>
                                        <select class="form-select" id="type" name="type" required>
                                            <option value="">Sélectionnez un type</option>
                                            <option value="hopital" <?= (($_POST['type'] ?? '') === 'hopital') ? 'selected' : '' ?>>Hôpital</option>
                                            <option value="clinique" <?= (($_POST['type'] ?? '') === 'clinique') ? 'selected' : '' ?>>Clinique</option>
                                            <option value="centre_medical" <?= (($_POST['type'] ?? '') === 'centre_medical') ? 'selected' : '' ?>>Centre médical</option>
                                        </select>
                                        <div class="form-text">Type selon la classification officielle</div>
                                    </div>
                                </div>
                                
                                <div class="border rounded p-3">
                                    <h6 class="fw-bold mb-3"><i class="fas fa-map-marker-alt me-2"></i>Localisation</h6>
                                    
                                    <div class="mb-3">
                                        <label for="adresse" class="form-label">Adresse</label>
                                        <textarea class="form-control" id="adresse" name="adresse" rows="2" maxlength="255" pattern="[A-Za-z0-9À-ÿ\s#,\-+]+"><?= htmlspecialchars($_POST['adresse'] ?? '') ?></textarea>
                                        <div class="form-text">Caractères autorisés : lettres, chiffres, espaces, #, -, +, virgule</div>
                                        <div class="invalid-feedback">L'adresse ne peut contenir que des lettres, chiffres, espaces, #, -, + et virgules.</div>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="ville" class="form-label">Ville</label>
                                                <input type="text" class="form-control" id="ville" name="ville" value="<?= htmlspecialchars($_POST['ville'] ?? '') ?>" maxlength="100" pattern="[A-Za-zÀ-ÿ\s-]+">
                                                <div class="form-text">Lettres, espaces et tirets uniquement</div>
                                                <div class="invalid-feedback">La ville ne peut contenir que des lettres, espaces et tirets (-).</div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="code_postal" class="form-label">Code postal</label>
                                                <div class="input-group">
                                                    <span class="input-group-text bg-light" id="codePostalPrefix">HT</span>
                                                    <input type="text" class="form-control" id="code_postal" name="code_postal" value="<?php 
                                                        $cp = $_POST['code_postal'] ?? '';
                                                        // Extraire seulement les 4 chiffres si HT est présent
                                                        if (strpos($cp, 'HT') === 0) {
                                                            $cp = substr($cp, 2);
                                                        }
                                                        echo htmlspecialchars($cp);
                                                    ?>" maxlength="4" pattern="\d{4}" placeholder="0000">
                                                </div>
                                                <div class="form-text">4 chiffres uniquement</div>
                                                <div class="invalid-feedback">Le code postal doit contenir exactement 4 chiffres.</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Colonne droite - Statut et contacts -->
                            <div class="col-md-6">
                                <div class="border rounded p-3 bg-light mb-4">
                                    <h6 class="fw-bold mb-3"><i class="fas fa-cog me-2"></i>Configuration</h6>
                                    
                                    <div class="mb-3">
                                        <label for="statut" class="form-label">Statut <span class="text-danger">*</span></label>
                                        <select class="form-select" id="statut" name="statut" required>
                                            <option value="">Sélectionnez un statut</option>
                                            <option value="actif" <?= (($_POST['statut'] ?? 'actif') === 'actif') ? 'selected' : '' ?>>Actif</option>
                                            <option value="inactif" <?= (($_POST['statut'] ?? '') === 'inactif') ? 'selected' : '' ?>>Inactif</option>
                                        </select>
                                        <div class="form-text">Statut opérationnel de l'établissement</div>
                                    </div>
                                    
                                    <div class="alert alert-info">
                                        <h6 class="alert-heading"><i class="fas fa-info-circle me-2"></i>Structure officielle</h6>
                                        <p class="mb-0">Selon le document officiel, un établissement contient :</p>
                                        <ul class="mb-0 mt-2">
                                            <li>Bâtiments (structures physiques)</li>
                                            <li>Services médicaux</li>
                                            <li>Chambres et lits</li>
                                            <li>Personnel hospitalier</li>
                                        </ul>
                                    </div>
                                </div>
                                
                                <div class="border rounded p-3">
                                    <h6 class="fw-bold mb-3"><i class="fas fa-phone me-2"></i>Contacts</h6>
                                    
                                    <div class="mb-3">
                                        <label for="telephone" class="form-label">Téléphone</label>
                                        <div class="input-group">
                                            <span class="input-group-text bg-light" id="phonePrefix">+(509)</span>
                                            <input type="text" class="form-control" id="telephone" name="telephone" value="<?= htmlspecialchars($_POST['telephone'] ?? '') ?>" placeholder="00 00 0000" maxlength="11" pattern="\d{2}\s\d{2}\s\d{4}">
                                        </div>
                                        <div class="form-text">Format : 00 00 0000 (8 chiffres avec espaces)</div>
                                        <div class="invalid-feedback">Le numéro doit contenir 8 chiffres au format : 00 00 0000</div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="email" class="form-label">Email</label>
                                        <input type="email" class="form-control" id="email" name="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" maxlength="255" pattern="[a-z0-9._%+\-]+@[a-z0-9.\-]+\.[a-z]{2,}$">
                                        <div class="form-text">Email valide requis (ex: contact@hopital.ht)</div>
                                        <div class="invalid-feedback">Veuillez entrer une adresse email valide.</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row mt-4">
                            <div class="col-12">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <button type="submit" class="btn btn-success" id="submitBtn">
                                            <i class="fas fa-hospital me-2"></i>Créer l'Établissement
                                        </button>
                                        <a href="<?= htmlspecialchars(($basePath ?? '/') . '/etablissements') ?>" class="btn btn-outline-secondary ms-2">
                                            <i class="fas fa-times me-2"></i>Annuler
                                        </a>
                                    </div>
                                    <div class="text-muted small">
                                        <i class="fas fa-asterisk text-danger me-1"></i> Champs obligatoires
                                    </div>
                                </div>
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
            pattern: /^[A-Za-zÀ-ÿ\s'-]+$/,
            message: "Le nom ne peut contenir que des lettres, espaces, apostrophes (') et tirets (-)."
        },
        code: {
            pattern: /^[A-Za-z0-9-]*$/,
            message: "Le matricule ne peut contenir que des lettres, chiffres et tirets (-)."
        },
        adresse: {
            pattern: /^[A-Za-z0-9À-ÿ\s#,\-+]*$/,
            message: "L'adresse ne peut contenir que des lettres, chiffres, espaces, #, -, + et virgules."
        },
        ville: {
            pattern: /^[A-Za-zÀ-ÿ\s-]*$/,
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
    
    // Initialisation du code postal - laisser vide
    const codePostalField = document.getElementById('code_postal');
    
    // Gestion du code postal - seulement 4 chiffres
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
            
            // Validation spécifique pour le code postal et téléphone déjà gérée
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
        
        // Vérifier tous les champs
        Object.keys(validations).forEach(fieldId => {
            const field = document.getElementById(fieldId);
            if (!field) return;
            
            const validation = validations[fieldId];
            const value = field.value.trim();
            
            // Champs obligatoires
            if (field.hasAttribute('required') && value === '') {
                field.classList.add('is-invalid');
                isValid = false;
                if (!firstInvalidField) firstInvalidField = field;
            }
            // Champs non vides doivent respecter le pattern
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
            
            // Afficher une notification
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
        
        // Désactivation du bouton pendant la soumission
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Création en cours...';
    });
});
</script>