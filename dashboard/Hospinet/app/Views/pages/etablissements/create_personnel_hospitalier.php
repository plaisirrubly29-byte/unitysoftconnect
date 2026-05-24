<?php
$pageTitle = 'Ajouter Personnel Hospitalier - HospiNet';
?>
<div class="container-fluid py-4">
    <!-- En-tête -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0">Ajouter du Personnel Hospitalier à <?= htmlspecialchars($etablissement['nom'] ?? '') ?></h1>
                    <p class="text-muted">Enregistrez un nouveau membre du personnel pour cet établissement</p>
                </div>
                <a href="<?= htmlspecialchars(($basePath ?? '/') . '/hopital/' . $etablissement['id_etablissement'] . '/structure') ?>" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left me-2"></i>Retour à la structure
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

    <!-- Formulaire d'ajout de personnel -->
    <div class="row">
        <div class="col-md-8">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-light border-bottom">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-users me-2"></i>Informations du Personnel
                    </h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="<?= htmlspecialchars(($basePath ?? '/') . '/hopital/' . $etablissement['id_etablissement'] . '/create-personnel') ?>">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="nom" class="form-label">Nom <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="nom" name="nom" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="prenom" class="form-label">Prénom <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="prenom" name="prenom" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="categorie" class="form-label">Catégorie <span class="text-danger">*</span></label>
                                    <select class="form-select" id="categorie" name="categorie" required>
                                        <option value="">Sélectionnez une catégorie</option>
                                        <option value="Soignant">Soignant</option>
                                        <option value="Administratif">Administratif</option>
                                        <option value="Technique_Logistique">Technique et Logistique</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="specialite" class="form-label">Spécialité <span class="text-danger">*</span></label>
                                    <select class="form-select" id="specialite" name="specialite" required disabled>
                                        <option value="">Sélectionnez une catégorie d'abord</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="fonction" class="form-label">Fonction <span class="text-danger">*</span></label>
                                    <select class="form-select" id="fonction" name="fonction" required disabled>
                                        <option value="">Sélectionnez une spécialité d'abord</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="departement" class="form-label">Département/Service</label>
                                    <input type="text" class="form-control" id="departement" name="departement">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="date_embauche" class="form-label">Date d'embauche</label>
                                    <input type="date" class="form-control" id="date_embauche" name="date_embauche">
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="statut" class="form-label">Statut</label>
                            <select class="form-select" id="statut" name="statut">
                                <option value="Actif" selected>Actif</option>
                                <option value="Inactif">Inactif</option>
                                <option value="Conge">En Congé</option>
                                <option value="Parti">Parti</option>
                            </select>
                        </div>
                        
                        <div class="mt-4">
                            <button type="submit" class="btn btn-success">
                                <i class="fas fa-plus me-2"></i>Créer le Personnel
                            </button>
                            <a href="<?= htmlspecialchars(($basePath ?? '/') . '/hopital/' . $etablissement['id_etablissement'] . '/structure') ?>" class="btn btn-outline-secondary ms-2">
                                <i class="fas fa-times me-2"></i>Annuler
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <!-- Informations supplémentaires -->
        <div class="col-md-4">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-info text-white">
                    <h6 class="card-title mb-0">
                        <i class="fas fa-info-circle me-2"></i>Informations
                    </h6>
                </div>
                <div class="card-body">
                    <p class="mb-2"><strong>Établissement :</strong> <?= htmlspecialchars($etablissement['nom'] ?? '') ?></p>
                    <p class="mb-2"><strong>ID :</strong> <?= htmlspecialchars($etablissement['id_etablissement'] ?? '') ?></p>
                    <hr>
                    <small class="text-muted">
                        <i class="fas fa-exclamation-circle me-1"></i>
                        Les champs marqués d'un astérisque (*) sont obligatoires.
                    </small>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const categorieSelect = document.getElementById('categorie');
            const specialiteSelect = document.getElementById('specialite');
            const fonctionSelect = document.getElementById('fonction');
            
            // Données hiérarchiques : Catégorie → Spécialité → Fonctions
            const hierarchiePersonnel = {
                "Soignant": {
                    "Medecin": [
                        "Médecin Généraliste",
                        "Médecin Spécialiste",
                        "Chef de Service",
                        "Chef de Clinique",
                        "Médecin Remplaçant"
                    ],
                    "Infirmier": [
                        "Infirmier(ère) Diplômé(e) d'État",
                        "Infirmier(ère) de Bloc Opératoire",
                        "Infirmier(ère) de Réanimation",
                        "Infirmier(ère) de Surveillance Continue",
                        "Infirmier(ère) de Service",
                        "Puéricultrice",
                        "Cadre de santé"
                    ],
                    "Aide_soignant": [
                        "Aide-soignant(e) Diplômé(e) d'État",
                        "Aide-soignant(e) de Service",
                        "Aide-soignant(e) de Bloc Opératoire"
                    ],
                    "Sage_femme": [
                        "Sage-femme Diplômée d'État",
                        "Sage-femme Coordinatrice",
                        "Sage-femme Praticienne"
                    ],
                    "Pharmacien": [
                        "Pharmacien Hospitalier",
                        "Pharmacien Officine",
                        "Pharmacien Biologiste"
                    ],
                    "Kinesthesiste": [
                        "Kinésithérapeute",
                        "Physiothérapeute",
                        "Masseur-Kinésithérapeute"
                    ],
                    "Ergotherapeute": [
                        "Ergothérapeute",
                        "Orthophoniste",
                        "Psychomotricien"
                    ],
                    "Psychologue": [
                        "Psychologue Clinicien",
                        "Psychologue Scolaire",
                        "Neuropsychologue"
                    ]
                },
"Administratif": {
                    "Direction_generale": [
                        "Directeur Général",
                        "Directeur Adjoint",
                        "Directeur Médical",
                        "Directeur des Soins",
                        "Directeur Administratif et Financier"
                    ],
                    "Cadre_administratif": [
                        "Chef de Service Administration",
                        "Chef de Bureau",
                        "Responsable RH",
                        "Responsable Qualité",
                        "Responsable Achats"
                    ],
                    "Secretaire_medical": [
                        "Secrétaire Médical",
                        "Assistant Médico-Administratif",
                        "Standardiste",
                        "Accueil"
                    ]
                },
                "Technique_Logistique": {
                    "Agent_service_hospitalier": [
                        "Agent de Service Hospitalier (ASH)",
                        "Agent de Nettoyage",
                        "Agent de Stérilisation",
                        "Agent de Maintenance"
                    ],
                    "Technicien_biomedical": [
                        "Technicien Biomédical",
                        "Technicien Radiologie",
                        "Technicien Laboratoire",
                        "Ingénieur Biomédical"
                    ],
                    "Cuisinier": [
                        "Cuisinier(ère) Diplômé(e)",
                        "Commis de Cuisine",
                        "Chef de Partie",
                        "Chef de Cuisine"
                    ],
                    "Agent_securite": [
                        "Agent de Sécurité",
                        "Chef de Sécurité",
                        "Agent de Surveillance",
                        "Brigadier"
                    ]
                }
            };
            
            // Fonction pour réinitialiser un select
            function resetSelect(selectElement, placeholderText) {
                selectElement.innerHTML = `<option value="">${placeholderText}</option>`;
                selectElement.disabled = true;
                selectElement.value = '';
            }
            
// Événement sur changement de catégorie
            categorieSelect.addEventListener("change", function() {
                const selectedCategorie = this.value;
                
                // Réinitialiser spécialité et fonction
                resetSelect(specialiteSelect, "Sélectionnez une spécialité");
                resetSelect(fonctionSelect, "Sélectionnez une spécialité d'abord");
                
                if (selectedCategorie && hierarchiePersonnel[selectedCategorie]) {
                    // Activer le champ spécialité
                    specialiteSelect.disabled = false;
                    
                    // Ajouter les spécialités correspondant à la catégorie
                    Object.keys(hierarchiePersonnel[selectedCategorie]).forEach(function(specialiteKey) {
                        const option = document.createElement("option");
                        option.value = specialiteKey;
                        // Convertir les underscores en espaces et mettre en majuscules
                        option.textContent = specialiteKey.replace(/_/g, " ").replace(/\b\w/g, l => l.toUpperCase());
                        specialiteSelect.appendChild(option);
                    });
                }
            });
            
            // Événement sur changement de spécialité
            specialiteSelect.addEventListener("change", function() {
                const selectedCategorie = categorieSelect.value;
                const selectedSpecialite = this.value;
                
                // Réinitialiser fonction
                resetSelect(fonctionSelect, "Sélectionnez une fonction");
                
                if (selectedCategorie && selectedSpecialite && 
                    hierarchiePersonnel[selectedCategorie] && 
                    hierarchiePersonnel[selectedCategorie][selectedSpecialite]) {
                    
                    // Activer le champ fonction
                    fonctionSelect.disabled = false;
                    
                    // Ajouter les fonctions correspondant à la spécialité
                    hierarchiePersonnel[selectedCategorie][selectedSpecialite].forEach(function(fonction) {
                        const option = document.createElement("option");
                        option.value = fonction;
                        option.textContent = fonction;
                        fonctionSelect.appendChild(option);
                    });
                }
            });
            
            // Pré-remplir les champs si des valeurs existent (en cas de retour sur erreur)
            if (categorieSelect.value) {
                categorieSelect.dispatchEvent(new Event('change'));
                if (specialiteSelect.value) {
                    setTimeout(() => {
                        specialiteSelect.dispatchEvent(new Event('change'));
                    }, 100);
                }
            }
        });
    </script>
</div>