<?php
$pageTitle = 'Créer un Bâtiment - HospiNet';
?>
<div class="container-fluid py-4">
    <!-- En-tête -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0">Nouveau Bâtiment</h1>
                    <p class="text-muted">Ajouter un bâtiment à l'établissement <?= htmlspecialchars($etablissement['nom'] ?? '') ?></p>
                </div>
                <a href="<?= htmlspecialchars(($basePath ?? '/') . '/hopital/' . ($etablissement['id_etablissement'] ?? '') . '/batiments') ?>" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left me-2"></i>Retour aux bâtiments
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
                <div class="card-header bg-info text-white">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-building me-2"></i>Informations du Bâtiment
                    </h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="<?= htmlspecialchars(($basePath ?? '/') . '/etablissements/' . ($etablissement['id_etablissement'] ?? '') . '/batiments') ?>" id="batimentForm">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                        <input type="hidden" name="id_etablissement" value="<?= htmlspecialchars($etablissement['id_etablissement'] ?? '') ?>">
                        
                        <div class="row g-4">
                            <!-- Informations principales -->
                            <div class="col-md-6">
                                <div class="border rounded p-3 bg-light">
                                    <h6 class="fw-bold mb-3"><i class="fas fa-building me-2"></i>Identification</h6>
                                    
                                    <div class="mb-3">
                                        <label for="nomBatiment" class="form-label">Nom du bâtiment <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="nomBatiment" name="nomBatiment" value="<?= htmlspecialchars($_POST['nomBatiment'] ?? '') ?>" required maxlength="100">
                                        <div class="form-text">Nom ou code du bâtiment (ex: Bâtiment A, Bloc Opératoire, etc.)</div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="Localisation" class="form-label">Localisation</label>
                                        <input type="text" class="form-control" id="Localisation" name="Localisation" value="<?= htmlspecialchars($_POST['Localisation'] ?? '') ?>" maxlength="255" placeholder="Étage, aile, zone...">
                                        <div class="form-text">Emplacement précis dans l'établissement</div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Informations techniques -->
                            <div class="col-md-6">
                                <div class="border rounded p-3">
                                    <h6 class="fw-bold mb-3"><i class="fas fa-info-circle me-2"></i>Détails</h6>
                                    
                                    <div class="mb-3">
                                        <label for="capacite" class="form-label">Capacité (nombre de chambres) <span class="text-danger">*</span></label>
                                        <input type="number" class="form-control" id="capacite" name="capacite" value="<?= htmlspecialchars($_POST['capacite'] ?? '') ?>" required min="1" placeholder="Ex: 20">
                                        <div class="form-text">Nombre total de chambres disponibles dans ce bâtiment</div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="idresponsable" class="form-label">Responsable du bâtiment <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="responsable_search" placeholder="Rechercher un personnel..." autocomplete="off" required>
                                        <input type="hidden" id="idresponsable" name="idresponsable" value="<?= htmlspecialchars($_POST['idresponsable'] ?? '') ?>" required>
                                        <div id="responsable_results" class="list-group position-absolute" style="z-index: 1000; max-height: 200px; overflow-y: auto; display: none;"></div>
                                        <div class="form-text">Personnel responsable qui contrôlera les employés affectés à ce bâtiment</div>
                                        <div id="selected_responsable" class="mt-2"></div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="statut" class="form-label">Statut</label>
                                        <select class="form-select" id="statut" name="statut">
                                            <option value="Actif" selected>Actif</option>
                                            <option value="Inactif">Inactif</option>
                                            <option value="En travaux">En travaux</option>
                                        </select>
                                    </div>
                                    
                                    <div class="alert alert-info">
                                        <h6 class="alert-heading"><i class="fas fa-sitemap me-2"></i>Hierarchie officielle</h6>
                                        <ul class="mb-0">
                                            <li><strong>Établissement</strong> → contient plusieurs bâtiments</li>
                                            <li><strong>Bâtiment</strong> → contient plusieurs services médicaux</li>
                                            <li><strong>Service médical</strong> → contient chambres et personnel</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row mt-4">
                            <div class="col-12">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <button type="submit" class="btn btn-info text-white" id="submitBtn">
                                            <i class="fas fa-building me-2"></i>Créer le Bâtiment
                                        </button>
                                        <a href="<?= htmlspecialchars(($basePath ?? '/') . '/hopital/' . ($etablissement['id_etablissement'] ?? '') . '/batiments') ?>" class="btn btn-outline-secondary ms-2">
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
    const form = document.getElementById('batimentForm');
    const submitBtn = document.getElementById('submitBtn');
    
    // Désactivation du bouton pendant la soumission
    form.addEventListener('submit', function(e) {
        // Vérifier qu'un responsable est sélectionné
        const responsableId = document.getElementById('idresponsable').value;
        if (!responsableId) {
            e.preventDefault();
            alert('Veuillez sélectionner un responsable pour le bâtiment.');
            return false;
        }
        
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Création en cours...';
    });
    
    // Validation du nom du bâtiment
    const nomField = document.getElementById('nomBatiment');
    nomField.addEventListener('blur', function() {
        if (this.value.trim() === '') {
            this.classList.add('is-invalid');
        } else {
            this.classList.remove('is-invalid');
        }
    });
    
    // Recherche dynamique de responsable
    const searchInput = document.getElementById('responsable_search');
    const resultsDiv = document.getElementById('responsable_results');
    const hiddenInput = document.getElementById('idresponsable');
    const selectedDiv = document.getElementById('selected_responsable');
    const etablissementId = <?= $etablissement['id_etablissement'] ?>;
    
    let searchTimeout;
    
    searchInput.addEventListener('input', function() {
        clearTimeout(searchTimeout);
        const query = this.value.trim();
        
        if (query.length < 2) {
            resultsDiv.style.display = 'none';
            return;
        }
        
        searchTimeout = setTimeout(() => {
            fetch(`<?= $basePath ?? '' ?>/api/personnel/search?etablissement_id=${etablissementId}&q=${encodeURIComponent(query)}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.personnel.length > 0) {
                        resultsDiv.innerHTML = data.personnel.map(p => `
                            <button type="button" class="list-group-item list-group-item-action" data-id="${p.id}" data-nom="${p.nom}" data-prenom="${p.prenom}" data-fonction="${p.fonction || ''}">
                                <strong>${p.prenom} ${p.nom}</strong>
                                ${p.fonction ? `<br><small class="text-muted">${p.fonction}</small>` : ''}
                            </button>
                        `).join('');
                        resultsDiv.style.display = 'block';
                    } else {
                        resultsDiv.innerHTML = '<div class="list-group-item text-muted">Aucun personnel trouvé</div>';
                        resultsDiv.style.display = 'block';
                    }
                })
                .catch(err => {
                    console.error('Erreur recherche:', err);
                    resultsDiv.style.display = 'none';
                });
        }, 300);
    });
    
    // Sélection d'un responsable
    resultsDiv.addEventListener('click', function(e) {
        const btn = e.target.closest('.list-group-item-action');
        if (btn) {
            const id = btn.dataset.id;
            const nom = btn.dataset.nom;
            const prenom = btn.dataset.prenom;
            const fonction = btn.dataset.fonction;
            
            hiddenInput.value = id;
            searchInput.value = '';
            resultsDiv.style.display = 'none';
            
            selectedDiv.innerHTML = `
                <div class="alert alert-success d-flex justify-content-between align-items-center">
                    <div>
                        <i class="fas fa-user-check me-2"></i>
                        <strong>${prenom} ${nom}</strong>
                        ${fonction ? `<br><small>${fonction}</small>` : ''}
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-danger" onclick="this.closest('.alert').remove(); document.getElementById('idresponsable').value = '';">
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