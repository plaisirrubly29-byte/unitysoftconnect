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
                <a href="/etablissements" class="btn btn-outline-secondary">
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
                    <form method="POST" action="/etablissements/<?= $etablissement['id_etablissement'] ?>/update">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                        
                        <div class="row g-4">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="nom" class="form-label">Nom de l'établissement *</label>
                                    <input type="text" class="form-control" id="nom" name="nom" value="<?= htmlspecialchars($_POST['nom'] ?? $etablissement['nom'] ?? '') ?>" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="adresse" class="form-label">Adresse *</label>
                                    <textarea class="form-control" id="adresse" name="adresse" rows="3" required><?= htmlspecialchars($_POST['adresse'] ?? $etablissement['adresse'] ?? '') ?></textarea>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="ville" class="form-label">Ville *</label>
                                    <input type="text" class="form-control" id="ville" name="ville" value="<?= htmlspecialchars($_POST['ville'] ?? $etablissement['ville'] ?? '') ?>" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="code_postal" class="form-label">Code Postal *</label>
                                    <input type="text" class="form-control" id="code_postal" name="code_postal" value="<?= htmlspecialchars($_POST['code_postal'] ?? $etablissement['code_postal'] ?? '') ?>" required>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="telephone" class="form-label">Téléphone</label>
                                    <input type="text" class="form-control" id="telephone" name="telephone" value="<?= htmlspecialchars($_POST['telephone'] ?? $etablissement['telephone']) ?>">
                                </div>
                                
                                <div class="mb-3">
                                    <label for="email" class="form-label">Email</label>
                                    <input type="email" class="form-control" id="email" name="email" value="<?= htmlspecialchars($_POST['email'] ?? $etablissement['email']) ?>">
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
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-2"></i>Mettre à jour
                                </button>
                                <a href="/etablissements" class="btn btn-outline-secondary ms-2">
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