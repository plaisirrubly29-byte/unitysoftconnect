<?php
$pageTitle = 'Créer un Utilisateur - HospiNet';
?>

<div class="container-fluid py-4">
    <!-- En-tête -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0">Créer un Utilisateur</h1>
                    <p class="text-muted">Ajouter un nouvel utilisateur au système selon les spécifications officielles</p>
                </div>
                <a href="<?= htmlspecialchars(($basePath ?? '/') . '/users') ?>" class="btn btn-outline-secondary">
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
                        <i class="fas fa-user-plus me-2"></i>Informations de l'Utilisateur
                    </h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="<?= htmlspecialchars(($basePath ?? '/') . '/users') ?>" id="userForm">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                        <?php if (isset($hospitalId)): ?>
                        <input type="hidden" name="hospital_id" value="<?= htmlspecialchars((string)$hospitalId) ?>">
                        <?php endif; ?>
                        
                        <div class="row g-4">
                            <!-- Colonne gauche - Informations personnelles -->
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="nom" class="form-label">Nom <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="nom" name="nom" value="<?= htmlspecialchars($_POST['nom'] ?? '') ?>" required maxlength="100" pattern="[A-Za-zÀ-ÿ\s-]+">
                                    <div class="form-text">Nom de famille (lettres, espaces et tirets uniquement)</div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="prenom" class="form-label">Prénom <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="prenom" name="prenom" value="<?= htmlspecialchars($_POST['prenom'] ?? '') ?>" required maxlength="100" pattern="[A-Za-zÀ-ÿ\s-]+">
                                    <div class="form-text">Prénom (lettres, espaces et tirets uniquement)</div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                                    <input type="email" class="form-control" id="email" name="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required maxlength="255">
                                    <div class="form-text">Adresse email unique pour la connexion</div>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Mot de passe <span class="badge bg-info">Auto-généré</span></label>
                                    <div class="input-group">
                                        <input type="text" class="form-control" id="generated_password" readonly>
                                        <button type="button" class="btn btn-outline-secondary" onclick="copyPassword()">
                                            <i class="fas fa-copy"></i> Copier
                                        </button>
                                        <button type="button" class="btn btn-outline-primary" onclick="generatePassword()">
                                            <i class="fas fa-sync-alt"></i> Générer
                                        </button>
                                    </div>
                                    <div class="form-text text-warning"><i class="fas fa-exclamation-triangle"></i> Communiquer ce mot de passe à l'utilisateur (obligatoire)</div>
                                    <input type="hidden" id="mot_de_passe" name="mot_de_passe">
                                    <input type="hidden" id="confirmation_mot_de_passe" name="confirmation_mot_de_passe">
                                </div>

                                <div class="mb-3">
                                    <label for="telephone" class="form-label">Téléphone</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light" id="phonePrefix">+(509)</span>
                                        <input type="text" class="form-control" id="telephone" name="telephone" 
                                               value="<?= htmlspecialchars($_POST['telephone'] ?? '') ?>" 
                                               placeholder="00 00 0000" maxlength="11" pattern="\d{2}\s\d{2}\s\d{4}">
                                    </div>
                                    <div class="form-text">Format : 00 00 0000 (8 chiffres avec espaces)</div>
                                    <div class="invalid-feedback">Le numéro doit contenir 8 chiffres au format : 00 00 0000</div>
                                </div>
                            </div>
                            
                            <!-- Colonne droite - Informations complémentaires -->
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="date_naissance" class="form-label">Date de naissance <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control" id="date_naissance" name="date_naissance" value="<?= htmlspecialchars($_POST['date_naissance'] ?? '') ?>" required>
                                    <div class="form-text" id="ageInfo"></div>
                                </div>

                                <div class="mb-3">
                                    <label for="role" class="form-label">Catégorie <span class="text-danger">*</span></label>
                                    <select class="form-select" id="role" name="role" required>
                                        <option value="">Sélectionner une catégorie...</option>
                                        <option value="Admin" <?= (($_POST['role'] ?? '') === 'Admin') ? 'selected' : '' ?>>Administratif</option>
                                        <option value="Medecin" <?= (($_POST['role'] ?? '') === 'Medecin') ? 'selected' : '' ?>>Médical</option>
                                        <option value="Infirmier" <?= (($_POST['role'] ?? '') === 'Infirmier') ? 'selected' : '' ?>>Paramédical</option>
                                        <option value="Secretaire" <?= (($_POST['role'] ?? '') === 'Secretaire') ? 'selected' : '' ?>>Logistique & Support</option>
                                    </select>
                                    <div class="form-text">Catégorie principale du personnel</div>
                                </div>

                                <div class="mb-3">
                                    <label for="specialisation" class="form-label">Spécialisation / Poste <span class="text-danger">*</span></label>
                                    <select class="form-select" id="specialisation" name="specialisation" required>
                                        <option value="">Sélectionner d'abord une catégorie...</option>
                                    </select>
                                    <div class="form-text" id="specialisationHelp">Poste ou spécialisation spécifique</div>
                                    <div class="mt-2">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="autreSpecialisation">
                                            <label class="form-check-label" for="autreSpecialisation">
                                                Autre (saisie libre)
                                            </label>
                                        </div>
                                        <input type="text" class="form-control mt-2 d-none" id="specialisationAutre" name="specialisation_autre" placeholder="Spécifiez la spécialisation...">
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="adresse" class="form-label">Adresse</label>
                                    <textarea class="form-control" id="adresse" name="adresse" rows="2"><?= htmlspecialchars($_POST['adresse'] ?? '') ?></textarea>
                                </div>
                                <div class="mb-3">
                                    <label for="statut_compte" class="form-label">Statut du compte</label>
                                    <select class="form-select" id="statut_compte" name="statut_compte">
                                        <option value="Actif" <?= (($_POST['statut_compte'] ?? 'Actif') === 'Actif') ? 'selected' : '' ?>>Actif</option>
                                        <option value="Suspendu" <?= (($_POST['statut_compte'] ?? '') === 'Suspendu') ? 'selected' : '' ?>>Suspendu</option>
                                    </select>
                                    <div class="form-text">Statut initial du compte utilisateur</div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="date_creation" class="form-label">Date de création</label>
                                    <input type="date" class="form-control" id="date_creation" name="date_creation" value="<?= date('Y-m-d') ?>" readonly>
                                    <div class="form-text">Date de création du compte (date du jour)</div>
                                </div>
                                
                                <div class="alert alert-info mt-4">
                                    <h6 class="alert-heading"><i class="fas fa-info-circle me-2"></i>Informations importantes</h6>
                                    <ul class="mb-0">
                                        <li>Les champs marqués d'un <span class="text-danger">*</span> sont obligatoires</li>
                                        <li>L'email doit être unique dans le système</li>
                                        <li>L'utilisateur administratif doit avoir entre <strong>20 et 70 ans</strong></li>
                                        <li>Le mot de passe sera auto-généré et doit être communiqué à l'utilisateur</li>
                                        <li>L'utilisateur devra changer son mot de passe à la première connexion</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row mt-4">
                            <div class="col-12">
                                <button type="submit" class="btn btn-success" id="submitBtn">
                                    <i class="fas fa-user-plus me-2"></i>Créer l'Utilisateur
                                </button>
                                <a href="<?= htmlspecialchars(($basePath ?? '/') . '/users') ?>" class="btn btn-outline-secondary ms-2">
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
    const form = document.getElementById('userForm');
    const submitBtn = document.getElementById('submitBtn');
    const dateNaissance = document.getElementById('date_naissance');
    const ageInfo = document.getElementById('ageInfo');
    const role = document.getElementById('role');
    const specialisation = document.getElementById('specialisation');
    const autreSpecialisation = document.getElementById('autreSpecialisation');
    const specialisationAutre = document.getElementById('specialisationAutre');
    const nom = document.getElementById('nom');
    const prenom = document.getElementById('prenom');
    
    // Définition des spécialisations par catégorie
    const specialisations = {
        'Admin': [
            'Directeur d\'hôpital',
            'Administrateur',
            'Secrétaire médicale',
            'Agent d\'accueil',
            'Comptable',
            'Gestionnaire RH',
            'Archiviste médical',
            'Assistant administratif'
        ],
        'Medecin': [
            'Médecin généraliste',
            'Chirurgien',
            'Pédiatre',
            'Gynécologue',
            'Cardiologue',
            'Dentiste',
            'Médecin urgentiste',
            'Anesthésiste-réanimateur',
            'Radiologue',
            'Biologiste médical',
            'Psychiatre',
            'Dermatologue',
            'Ophtalmologue',
            'ORL'
        ],
        'Infirmier': [
            'Infirmier',
            'Infirmière',
            'Sage-femme',
            'Aide-soignant',
            'Technicien de laboratoire',
            'Technicien en imagerie médicale',
            'Kinésithérapeute',
            'Pharmacien hospitalier',
            'Préparateur en pharmacie',
            'Laborantin',
            'Technicien biomédical',
            'Psychologue',
            'Assistant social'
        ],
        'Secretaire': [
            'Agent d\'entretien',
            'Agent de sécurité',
            'Chauffeur ambulance',
            'Cuisinier',
            'Électricien',
            'Plombier',
            'Agent de maintenance',
            'Personnel de restauration',
            'Brancardier',
            'Conseiller communautaire'
        ]
    };
    
    // Mettre à jour les spécialisations selon la catégorie
    function updateSpecialisations() {
        const selectedRole = role.value;
        specialisation.innerHTML = '<option value="">Sélectionner une spécialisation...</option>';
        
        if (selectedRole && specialisations[selectedRole]) {
            specialisations[selectedRole].forEach(spec => {
                const option = document.createElement('option');
                option.value = spec;
                option.textContent = spec;
                specialisation.appendChild(option);
            });
            specialisation.disabled = false;
        } else {
            specialisation.disabled = true;
        }
        
        // Réinitialiser la case "Autre"
        autreSpecialisation.checked = false;
        specialisationAutre.classList.add('d-none');
        specialisationAutre.required = false;
    }
    
    // Gérer le changement de catégorie
    role.addEventListener('change', updateSpecialisations);
    
    // Gérer la case "Autre"
    autreSpecialisation.addEventListener('change', function() {
        if (this.checked) {
            specialisationAutre.classList.remove('d-none');
            specialisationAutre.required = true;
            specialisation.required = false;
            specialisation.disabled = true;
        } else {
            specialisationAutre.classList.add('d-none');
            specialisationAutre.required = false;
            specialisation.required = true;
            specialisation.disabled = false;
        }
    });
    
    // Initialiser au chargement
    updateSpecialisations();
    
    // Générer un mot de passe fort
    window.generatePassword = function() {
        const length = 12;
        const charset = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*';
        let password = '';
        
        // Assurer au moins une majuscule, une minuscule, un chiffre et un caractère spécial
        password += 'ABCDEFGHIJKLMNOPQRSTUVWXYZ'[Math.floor(Math.random() * 26)];
        password += 'abcdefghijklmnopqrstuvwxyz'[Math.floor(Math.random() * 26)];
        password += '0123456789'[Math.floor(Math.random() * 10)];
        password += '!@#$%^&*'[Math.floor(Math.random() * 8)];
        
        // Compléter avec des caractères aléatoires
        for (let i = password.length; i < length; i++) {
            password += charset[Math.floor(Math.random() * charset.length)];
        }
        
        // Mélanger le mot de passe
        password = password.split('').sort(() => Math.random() - 0.5).join('');
        
        document.getElementById('generated_password').value = password;
        document.getElementById('mot_de_passe').value = password;
        document.getElementById('confirmation_mot_de_passe').value = password;
        
        return password;
    };
    
    // Copier le mot de passe
    window.copyPassword = function() {
        const passwordField = document.getElementById('generated_password');
        passwordField.select();
        document.execCommand('copy');
        
        // Feedback visuel
        const btn = event.target.closest('button');
        const originalHTML = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-check"></i> Copié!';
        btn.classList.remove('btn-outline-secondary');
        btn.classList.add('btn-success');
        
        setTimeout(() => {
            btn.innerHTML = originalHTML;
            btn.classList.remove('btn-success');
            btn.classList.add('btn-outline-secondary');
        }, 2000);
    };
    
    // Validation du nom et prénom
    function validateName(input) {
        const pattern = /^[A-Za-zÀ-ÿ\s-]+$/;
        if (!pattern.test(input.value) && input.value !== '') {
            input.setCustomValidity('Seuls les lettres, espaces et tirets sont autorisés');
            input.classList.add('is-invalid');
        } else {
            input.setCustomValidity('');
            input.classList.remove('is-invalid');
        }
    }
    
    nom.addEventListener('input', function() { validateName(this); });
    prenom.addEventListener('input', function() { validateName(this); });
    
    // Validation et formatage du téléphone
    const telephone = document.getElementById('telephone');
    telephone?.addEventListener('input', function(e) {
        // Supprimer tout ce qui n'est pas un chiffre
        let value = this.value.replace(/\D/g, '');
        
        // Limiter à 8 chiffres
        value = value.substring(0, 8);
        
        // Formater : 00 00 0000
        if (value.length > 4) {
            value = value.substring(0, 2) + ' ' + value.substring(2, 4) + ' ' + value.substring(4);
        } else if (value.length > 2) {
            value = value.substring(0, 2) + ' ' + value.substring(2);
        }
        
        this.value = value;
        
        // Validation
        const cleanValue = value.replace(/\s/g, '');
        if (cleanValue.length === 8) {
            this.classList.remove('is-invalid');
            this.classList.add('is-valid');
        } else if (cleanValue.length > 0) {
            this.classList.add('is-invalid');
            this.classList.remove('is-valid');
        } else {
            this.classList.remove('is-invalid', 'is-valid');
        }
    });
    
    // Calcul et validation de l'âge
    function checkAge() {
        if (!dateNaissance.value) {
            ageInfo.textContent = '';
            ageInfo.className = 'form-text';
            return;
        }
        
        const birthDate = new Date(dateNaissance.value);
        const today = new Date();
        let age = today.getFullYear() - birthDate.getFullYear();
        const monthDiff = today.getMonth() - birthDate.getMonth();
        
        if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < birthDate.getDate())) {
            age--;
        }
        
        ageInfo.textContent = age + ' ans';
        
        const selectedRole = role.value;
        // Validation pour les utilisateurs non-patients (personnel du système)
        if (selectedRole && selectedRole !== 'Patient') {
            if (age < 20) {
                ageInfo.textContent += ' - ⚠️ Âge minimum requis: 20 ans pour un utilisateur système';
                ageInfo.className = 'form-text text-danger';
                dateNaissance.setCustomValidity('L\'utilisateur système doit avoir au moins 20 ans');
            } else if (age > 70) {
                ageInfo.textContent += ' - ⚠️ Âge maximum autorisé: 70 ans pour un utilisateur système';
                ageInfo.className = 'form-text text-danger';
                dateNaissance.setCustomValidity('L\'utilisateur système ne peut pas avoir plus de 70 ans');
            } else {
                ageInfo.textContent += ' - ✅ Âge valide';
                ageInfo.className = 'form-text text-success';
                dateNaissance.setCustomValidity('');
            }
        } else {
            // Pas de restriction d'âge pour les patients
            ageInfo.className = 'form-text';
            dateNaissance.setCustomValidity('');
        }
    }
    
    dateNaissance.addEventListener('change', checkAge);
    role.addEventListener('change', checkAge);
    
    // Générer un mot de passe au chargement
    generatePassword();
    
    // Validation avant soumission
    form.addEventListener('submit', function(e) {
        const generatedPassword = document.getElementById('generated_password').value;
        if (!generatedPassword) {
            e.preventDefault();
            alert('Veuillez générer un mot de passe avant de soumettre le formulaire.');
            return false;
        }
        
        // Vérifier l'âge une dernière fois
        if (dateNaissance.value) {
            const birthDate = new Date(dateNaissance.value);
            const today = new Date();
            let age = today.getFullYear() - birthDate.getFullYear();
            const monthDiff = today.getMonth() - birthDate.getMonth();
            
            if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < birthDate.getDate())) {
                age--;
            }
            
            const selectedRole = role.value;
            // Validation stricte pour les utilisateurs non-patients
            if (selectedRole && selectedRole !== 'Patient') {
                if (age < 20) {
                    e.preventDefault();
                    alert('L\'utilisateur système doit avoir au moins 20 ans.');
                    return false;
                }
                if (age > 70) {
                    e.preventDefault();
                    alert('L\'utilisateur système ne peut pas avoir plus de 70 ans.');
                    return false;
                }
            }
        }
        
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Création en cours...';
    });
});
</script>