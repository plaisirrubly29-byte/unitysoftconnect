<?php
$pageTitle = 'Créer un Service Médical - HospiNet';
?>
<div class="container-fluid py-4">
    <!-- En-tête -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0">Nouveau Service Médical</h1>
                    <p class="text-muted">Créer un service médical selon les spécifications officielles</p>
                </div>
                <a href="<?= htmlspecialchars(($basePath ?? '/') . '/hopital/' . ($etablissement['id_etablissement'] ?? '') . '/structure') ?>" class="btn btn-outline-secondary">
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

    <!-- Formulaire de création -->
    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-success text-white">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-heartbeat me-2"></i>Informations du Service Médical
                    </h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="<?= htmlspecialchars(($basePath ?? '/') . '/etablissements/' . ($etablissement['id_etablissement'] ?? '') . '/services-medicaux') ?>" id="serviceForm">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                        <input type="hidden" name="id_etablissement" value="<?= htmlspecialchars($etablissement['id_etablissement'] ?? '') ?>">
                        
                        <div class="row g-4">
                            <!-- Colonne gauche - Informations principales -->
                            <div class="col-md-6">
                                <div class="border rounded p-3 bg-light">
                                    <h6 class="fw-bold mb-3"><i class="fas fa-heartbeat me-2"></i>Identification</h6>
                                    
                                    <div class="mb-3">
                                        <label for="nom_service" class="form-label">Nom du service <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="nom_service" name="nom_service" value="<?= htmlspecialchars($_POST['nom_service'] ?? '') ?>" required maxlength="100">
                                        <div class="form-text">Nom officiel du service médical</div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="id_batiment" class="form-label">Bâtiment <span class="text-danger">*</span></label>
                                        <select class="form-select" id="id_batiment" name="id_batiment" required>
                                            <option value="">Sélectionnez un bâtiment</option>
                                            <?php if (isset($batiments) && is_array($batiments)): ?>
                                                <?php foreach ($batiments as $batiment): ?>
                                                    <option value="<?= htmlspecialchars($batiment['id_batiment']) ?>" 
                                                        <?= (($_POST['id_batiment'] ?? '') == $batiment['id_batiment']) ? 'selected' : '' ?>>
                                                        <?= htmlspecialchars($batiment['nom_batiment']) ?>
                                                        <?= !empty($batiment['localisation']) ? '(' . htmlspecialchars($batiment['localisation']) . ')' : '' ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </select>
                                        <div class="form-text">Bâtiment où se trouve le service</div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Colonne droite - Caractéristiques -->
                            <div class="col-md-6">
                                <div class="border rounded p-3">
                                    <h6 class="fw-bold mb-3"><i class="fas fa-cogs me-2"></i>Caractéristiques</h6>
                                    
                                    <div class="mb-3">
                                        <label for="description" class="form-label">Description</label>
                                        <textarea class="form-control" id="description" name="description" rows="3" maxlength="500" placeholder="Description des activités et spécialités du service..."><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="capacite_maximale" class="form-label">Capacité maximale</label>
                                                <input type="number" class="form-control" id="capacite_maximale" name="capacite_maximale" value="<?= htmlspecialchars($_POST['capacite_maximale'] ?? '') ?>" min="0" max="999">
                                                <div class="form-text">Nombre maximum de patients</div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="statut" class="form-label">Statut</label>
                                                <select class="form-select" id="statut" name="statut">
                                                    <option value="actif" <?= (($_POST['statut'] ?? 'actif') === 'actif') ? 'selected' : '' ?>>Actif</option>
                                                    <option value="inactif" <?= (($_POST['statut'] ?? '') === 'inactif') ? 'selected' : '' ?>>Inactif</option>
                                                    <option value="maintenance" <?= (($_POST['statut'] ?? '') === 'maintenance') ? 'selected' : '' ?>>Maintenance</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="alert alert-success">
                                        <h6 class="alert-heading"><i class="fas fa-project-diagram me-2"></i>Structure hiérarchique</h6>
                                        <ul class="mb-0">
                                            <li><strong>Établissement</strong> → contient Bâtiments</li>
                                            <li><strong>Bâtiment</strong> → contient Services médicaux</li>
                                            <li><strong>Service médical</strong> → contient Chambres et Personnel</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row mt-4">
                            <div class="col-12">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <button type="submit" class="btn btn-success" id="submitBtn">
                                            <i class="fas fa-heartbeat me-2"></i>Créer le Service Médical
                                        </button>
                                        <a href="<?= htmlspecialchars(($basePath ?? '/') . '/hopital/' . ($etablissement['id_etablissement'] ?? '') . '/structure') ?>" class="btn btn-outline-secondary ms-2">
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
    const form = document.getElementById('serviceForm');
    const submitBtn = document.getElementById('submitBtn');
    
    // Désactivation du bouton pendant la soumission
    form.addEventListener('submit', function() {
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Création en cours...';
    });
    
    // Validation des champs obligatoires
    const requiredFields = ['nom_service', 'id_batiment'];
    requiredFields.forEach(fieldId => {
        const field = document.getElementById(fieldId);
        field.addEventListener('blur', function() {
            if (this.value.trim() === '') {
                this.classList.add('is-invalid');
            } else {
                this.classList.remove('is-invalid');
            }
        });
    });
});
</script>