<?php
$pageTitle = 'Ajouter un Personnel - HospiNet';
?>

<div class="container-fluid py-4">
    <!-- En-tête -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0">Enregistrer un Personnel</h1>
                    <p class="text-muted">Affecter un utilisateur existant ou créer un nouveau compte</p>
                </div>
                <a href="<?= htmlspecialchars(($basePath ?? '/') . '/personnel?etablissement=' . ($selectedEtabId ?? '')) ?>" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left me-2"></i>Retour
                </a>
            </div>
        </div>
    </div>

    <!-- Messages -->
    <?php if (isset($_SESSION['error_message'])): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <?= htmlspecialchars($_SESSION['error_message']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        <?php unset($_SESSION['error_message']); ?>
    </div>
    <?php endif; ?>

    <!-- Choix du mode -->
    <div class="row mb-4">
        <div class="col-md-10 mx-auto">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-3">
                    <div class="btn-group w-100" role="group">
                        <input type="radio" class="btn-check" name="mode_creation" id="mode_existant" value="existant" checked>
                        <label class="btn btn-outline-primary py-3" for="mode_existant">
                            <i class="fas fa-user-check fa-2x d-block mb-2"></i>
                            <strong>Utilisateur existant</strong>
                            <small class="d-block text-muted">Affecter un compte déjà créé</small>
                        </label>
                        
                        <input type="radio" class="btn-check" name="mode_creation" id="mode_nouveau" value="nouveau">
                        <label class="btn btn-outline-success py-3" for="mode_nouveau">
                            <i class="fas fa-user-plus fa-2x d-block mb-2"></i>
                            <strong>Nouvel utilisateur</strong>
                            <small class="d-block text-muted">Créer un nouveau compte</small>
                        </label>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Formulaire mode EXISTANT -->
    <div class="row" id="form_existant">
        <div class="col-md-10 mx-auto">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-primary text-white">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-user-check me-2"></i>Affecter un utilisateur existant
                    </h5>
                </div>
                <div class="card-body p-4">
                    <form method="POST" action="<?= htmlspecialchars(($basePath ?? '/') . '/personnel') ?>" id="formExistant">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                        <input type="hidden" name="mode" value="existant">
                        
                        <!-- Recherche utilisateur -->
                        <div class="mb-4">
                            <label for="search_user" class="form-label fw-bold">Rechercher un utilisateur <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="search_user" placeholder="Tapez le nom, prénom ou email..." autocomplete="off">
                            <input type="hidden" id="id_utilisateur_existant" name="id_utilisateur" required>
                            <div id="user_results" class="list-group position-absolute" style="z-index: 1000; max-height: 300px; overflow-y: auto; display: none;"></div>
                            <div id="selected_user" class="mt-2"></div>
                        </div>

                        <!-- Établissement (caché si admin local) -->
                        <?php if (isset($selectedEtabId) && $selectedEtabId > 0): ?>
                            <input type="hidden" id="id_etablissement_existant" name="id_etablissement" value="<?= $selectedEtabId ?>">
                            <div class="alert alert-info mb-4">
                                <i class="fas fa-hospital me-2"></i>
                                <strong>Établissement :</strong> <?= htmlspecialchars($etablissementNom ?? '') ?>
                            </div>
                        <?php else: ?>
                        <div class="mb-4">
                            <label for="id_etablissement_existant" class="form-label fw-bold">Établissement <span class="text-danger">*</span></label>
                            <select class="form-select" id="id_etablissement_existant" name="id_etablissement" required>
                                <option value="">-- Sélectionner un établissement --</option>
                                <?php foreach ($etablissements as $etab): ?>
                                <option value="<?= $etab['id_etablissement'] ?>">
                                    <?= htmlspecialchars($etab['nom']) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php endif; ?>

                        <div class="row">
                            <!-- Catégorie -->
                            <div class="col-md-4 mb-4">
                                <label for="categorie_existant" class="form-label fw-bold">Catégorie <span class="text-danger">*</span></label>
                                <select class="form-select" id="categorie_existant" name="categorie" required>
                                    <option value="">-- Sélectionner --</option>
                                    <?php foreach ($categories as $c): ?>
                                    <option value="<?= htmlspecialchars($c) ?>"><?= htmlspecialchars($c) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <!-- Fonction -->
                            <div class="col-md-4 mb-4">
                                <label for="fonction_existant" class="form-label fw-bold">Fonction <span class="text-danger">*</span></label>
                                <select class="form-select" id="fonction_existant" name="fonction" required disabled>
                                    <option value="">-- Sélectionnez d'abord une catégorie --</option>
                                    <?php foreach ($fonctions as $f): ?>
                                    <option value="<?= htmlspecialchars($f) ?>"><?= htmlspecialchars($f) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <!-- Autre fonction (personnalisée) -->
                            <div class="col-md-12 mb-4" id="autre_fonction_existant_container" style="display: none;">
                                <div class="alert alert-warning mb-0">
                                    <label for="autre_fonction_existant" class="form-label fw-bold mb-2">Précisez la fonction <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="autre_fonction_existant" name="autre_fonction" placeholder="Entrez la fonction personnalisée">
                                    <small class="text-muted"><i class="fas fa-info-circle me-1"></i>Cette fonction n'est pas dans la liste standard</small>
                                </div>
                            </div>

                            <!-- Bâtiment -->
                            <div class="col-md-4 mb-4">
                                <label for="id_batiment_existant" class="form-label fw-bold">Bâtiment (optionnel)</label>
                                <select class="form-select" id="id_batiment_existant" name="id_batiment">
                                    <option value="">-- Sélectionner --</option>
                                    <?php if (isset($batiments)): ?>
                                        <?php foreach ($batiments as $b): ?>
                                        <option value="<?= $b['idBatiment'] ?>"><?= htmlspecialchars($b['nomBatiment']) ?></option>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </select>
                                <small class="text-muted">Bâtiment d'affectation du personnel</small>
                            </div>
                        </div>

                        <div class="text-end">
                            <button type="submit" class="btn btn-primary btn-lg px-5">
                                <i class="fas fa-check-circle me-2"></i>Enregistrer l'affectation
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Formulaire mode NOUVEAU -->
    <div class="row" id="form_nouveau" style="display: none;">
        <div class="col-md-10 mx-auto">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-success text-white">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-user-plus me-2"></i>Créer un nouvel utilisateur et l'affecter comme personnel
                    </h5>
                </div>
                <div class="card-body p-4">
                    <form method="POST" action="<?= htmlspecialchars(($basePath ?? '/') . '/personnel') ?>" id="formNouveau">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                        <input type="hidden" name="mode" value="nouveau">
                        
                        <h6 class="fw-bold text-primary mb-3"><i class="fas fa-user me-2"></i>Informations personnelles</h6>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="nom" class="form-label">Nom <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="nom" name="nom" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="prenom" class="form-label">Prénom <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="prenom" name="prenom" required>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                                <input type="email" class="form-control" id="email" name="email" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="telephone" class="form-label">Téléphone <span class="text-danger">*</span></label>
                                <input type="tel" class="form-control" id="telephone" name="telephone" placeholder="+(509) XXXX-XXXX" required>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="date_naissance" class="form-label">Date de naissance <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="date_naissance" name="date_naissance" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="sexe" class="form-label">Sexe <span class="text-danger">*</span></label>
                                <select class="form-select" id="sexe" name="sexe" required>
                                    <option value="">-- Sélectionner --</option>
                                    <option value="M">Masculin</option>
                                    <option value="F">Féminin</option>
                                </select>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="adresse" class="form-label">Adresse</label>
                            <textarea class="form-control" id="adresse" name="adresse" rows="2"></textarea>
                        </div>

                        <hr class="my-4">
                        
                        <h6 class="fw-bold text-success mb-3"><i class="fas fa-briefcase me-2"></i>Affectation professionnelle</h6>

                        <!-- Établissement (caché si admin local) -->
                        <?php if (isset($selectedEtabId) && $selectedEtabId > 0): ?>
                            <input type="hidden" id="id_etablissement_nouveau" name="id_etablissement" value="<?= $selectedEtabId ?>">
                            <div class="alert alert-info mb-3">
                                <i class="fas fa-hospital me-2"></i>
                                <strong>Établissement :</strong> <?= htmlspecialchars($etablissementNom ?? '') ?>
                            </div>
                        <?php else: ?>
                        <div class="mb-3">
                            <label for="id_etablissement_nouveau" class="form-label">Établissement <span class="text-danger">*</span></label>
                            <select class="form-select" id="id_etablissement_nouveau" name="id_etablissement" required>
                                <option value="">-- Sélectionner un établissement --</option>
                                <?php foreach ($etablissements as $etab): ?>
                                <option value="<?= $etab['id_etablissement'] ?>">
                                    <?= htmlspecialchars($etab['nom']) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php endif; ?>

                        <div class="row">
                            <!-- Catégorie -->
                            <div class="col-md-4 mb-3">
                                <label for="categorie_nouveau" class="form-label">Catégorie <span class="text-danger">*</span></label>
                                <select class="form-select" id="categorie_nouveau" name="categorie" required>
                                    <option value="">-- Sélectionner --</option>
                                    <?php foreach ($categories as $c): ?>
                                    <option value="<?= htmlspecialchars($c) ?>"><?= htmlspecialchars($c) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <!-- Fonction -->
                            <div class="col-md-4 mb-3">
                                <label for="fonction_nouveau" class="form-label">Fonction <span class="text-danger">*</span></label>
                                <select class="form-select" id="fonction_nouveau" name="fonction" required disabled>
                                    <option value="">-- Sélectionnez d'abord une catégorie --</option>
                                    <?php foreach ($fonctions as $f): ?>
                                    <option value="<?= htmlspecialchars($f) ?>"><?= htmlspecialchars($f) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <!-- Autre fonction (personnalisée) -->
                            <div class="col-md-12 mb-3" id="autre_fonction_nouveau_container" style="display: none;">
                                <div class="alert alert-warning mb-0">
                                    <label for="autre_fonction_nouveau" class="form-label fw-bold mb-2">Précisez la fonction <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="autre_fonction_nouveau" name="autre_fonction" placeholder="Entrez la fonction personnalisée">
                                    <small class="text-muted"><i class="fas fa-info-circle me-1"></i>Cette fonction n'est pas dans la liste standard</small>
                                </div>
                            </div>

                            <!-- Bâtiment -->
                            <div class="col-md-4 mb-3">
                                <label for="id_batiment_nouveau" class="form-label">Bâtiment (optionnel)</label>
                                <select class="form-select" id="id_batiment_nouveau" name="id_batiment">
                                    <option value="">-- Sélectionner --</option>
                                    <?php if (isset($batiments)): ?>
                                        <?php foreach ($batiments as $b): ?>
                                        <option value="<?= $b['idBatiment'] ?>"><?= htmlspecialchars($b['nomBatiment']) ?></option>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </select>
                                <small class="text-muted">Bâtiment d'affectation du personnel</small>
                            </div>
                        </div>

                        <hr class="my-4">
                        
                        <h6 class="fw-bold text-info mb-3"><i class="fas fa-key me-2"></i>Compte de connexion</h6>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="username" class="form-label">Nom d'utilisateur <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="username" name="username" required>
                                <small class="text-muted">Ex: prenom.nom</small>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="role" class="form-label">Rôle <span class="text-danger">*</span></label>
                                <select class="form-select" id="role" name="role" required>
                                    <option value="">-- Sélectionner --</option>
                                    <option value="Medecin">Médecin</option>
                                    <option value="Infirmier">Infirmier</option>
                                    <option value="Personnel Administratif">Personnel Administratif</option>
                                    <option value="Technicien">Technicien</option>
                                </select>
                            </div>
                        </div>

                        <div class="text-end">
                            <button type="submit" class="btn btn-success btn-lg px-5">
                                <i class="fas fa-user-plus me-2"></i>Créer le compte et affecter
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const modeExistant = document.getElementById('mode_existant');
    const modeNouveau = document.getElementById('mode_nouveau');
    const formExistant = document.getElementById('form_existant');
    const formNouveau = document.getElementById('form_nouveau');

    // Basculer entre les deux modes
    modeExistant.addEventListener('change', function() {
        if (this.checked) {
            formExistant.style.display = 'block';
            formNouveau.style.display = 'none';
        }
    });

    modeNouveau.addEventListener('change', function() {
        if (this.checked) {
            formExistant.style.display = 'none';
            formNouveau.style.display = 'block';
        }
    });
    
    // === Gestion Catégorie -> Fonction (Mode Existant) ===
    const categorieExistant = document.getElementById('categorie_existant');
    const fonctionExistant = document.getElementById('fonction_existant');
    const autreFonctionExistantContainer = document.getElementById('autre_fonction_existant_container');
    const autreFonctionExistantInput = document.getElementById('autre_fonction_existant');
    
    categorieExistant.addEventListener('change', function() {
        if (this.value) {
            fonctionExistant.disabled = false;
            fonctionExistant.querySelector('option[value=""]').textContent = '-- Sélectionner --';
        } else {
            fonctionExistant.disabled = true;
            fonctionExistant.value = '';
            fonctionExistant.querySelector('option[value=""]').textContent = '-- Sélectionnez d\'abord une catégorie --';
            autreFonctionExistantContainer.style.display = 'none';
            autreFonctionExistantInput.value = '';
            autreFonctionExistantInput.removeAttribute('required');
        }
    });
    
    fonctionExistant.addEventListener('change', function() {
        if (this.value === 'Autre') {
            autreFonctionExistantContainer.style.display = 'block';
            autreFonctionExistantInput.setAttribute('required', 'required');
        } else {
            autreFonctionExistantContainer.style.display = 'none';
            autreFonctionExistantInput.value = '';
            autreFonctionExistantInput.removeAttribute('required');
        }
    });
    
    // === Gestion Catégorie -> Fonction (Mode Nouveau) ===
    const categorieNouveau = document.getElementById('categorie_nouveau');
    const fonctionNouveau = document.getElementById('fonction_nouveau');
    const autreFonctionNouveauContainer = document.getElementById('autre_fonction_nouveau_container');
    const autreFonctionNouveauInput = document.getElementById('autre_fonction_nouveau');
    
    categorieNouveau.addEventListener('change', function() {
        if (this.value) {
            fonctionNouveau.disabled = false;
            fonctionNouveau.querySelector('option[value=""]').textContent = '-- Sélectionner --';
        } else {
            fonctionNouveau.disabled = true;
            fonctionNouveau.value = '';
            fonctionNouveau.querySelector('option[value=""]').textContent = '-- Sélectionnez d\'abord une catégorie --';
            autreFonctionNouveauContainer.style.display = 'none';
            autreFonctionNouveauInput.value = '';
            autreFonctionNouveauInput.removeAttribute('required');
        }
    });
    
    fonctionNouveau.addEventListener('change', function() {
        if (this.value === 'Autre') {
            autreFonctionNouveauContainer.style.display = 'block';
            autreFonctionNouveauInput.setAttribute('required', 'required');
        } else {
            autreFonctionNouveauContainer.style.display = 'none';
            autreFonctionNouveauInput.value = '';
            autreFonctionNouveauInput.removeAttribute('required');
        }
    });

    // Recherche d'utilisateur existant
    const searchInput = document.getElementById('search_user');
    const resultsDiv = document.getElementById('user_results');
    const hiddenInput = document.getElementById('id_utilisateur_existant');
    const selectedDiv = document.getElementById('selected_user');
    
    let searchTimeout;
    
    searchInput.addEventListener('input', function() {
        clearTimeout(searchTimeout);
        const query = this.value.trim();
        
        if (query.length < 2) {
            resultsDiv.style.display = 'none';
            return;
        }
        
        searchTimeout = setTimeout(() => {
            fetch(`<?= $basePath ?? '' ?>/api/users/search?q=${encodeURIComponent(query)}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.users.length > 0) {
                        resultsDiv.innerHTML = data.users.map(u => `
                            <button type="button" class="list-group-item list-group-item-action" data-id="${u.id}" data-nom="${u.nom}" data-prenom="${u.prenom}" data-email="${u.email}">
                                <strong>${u.prenom} ${u.nom}</strong>
                                <br><small class="text-muted">${u.email}</small>
                            </button>
                        `).join('');
                        resultsDiv.style.display = 'block';
                    } else {
                        resultsDiv.innerHTML = '<div class="list-group-item text-muted">Aucun utilisateur trouvé</div>';
                        resultsDiv.style.display = 'block';
                    }
                })
                .catch(err => {
                    console.error('Erreur recherche:', err);
                    resultsDiv.style.display = 'none';
                });
        }, 300);
    });
    
    // Sélection d'un utilisateur
    resultsDiv.addEventListener('click', function(e) {
        const btn = e.target.closest('.list-group-item-action');
        if (btn) {
            const id = btn.dataset.id;
            const nom = btn.dataset.nom;
            const prenom = btn.dataset.prenom;
            const email = btn.dataset.email;
            
            hiddenInput.value = id;
            searchInput.value = '';
            resultsDiv.style.display = 'none';
            
            selectedDiv.innerHTML = `
                <div class="alert alert-info d-flex justify-content-between align-items-center">
                    <div>
                        <i class="fas fa-user me-2"></i>
                        <strong>${prenom} ${nom}</strong> (${email})
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-danger" onclick="this.closest('.alert').remove(); document.getElementById('id_utilisateur_existant').value = '';">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            `;
        }
    });
    
    // Fermer la liste si on clique ailleurs
    document.addEventListener('click', function(e) {
        if (!searchInput.contains(e.target) && !resultsDiv.contains(e.target)) {
            resultsDiv.style.display = 'none';
        }
    });
});
</script>
