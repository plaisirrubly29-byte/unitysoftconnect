<?php
$pageTitle = 'Modifier un Personnel - HospiNet';
?>

<div class="container-fluid py-4">
    <!-- En-tête -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0">Modifier un Membre du Personnel</h1>
                    <p class="text-muted">Mettre à jour les informations de <?= htmlspecialchars($person['prenom'] . ' ' . $person['nom']) ?></p>
                </div>
                <a href="<?= htmlspecialchars(($basePath ?? '/') . '/personnel') ?>" class="btn btn-outline-secondary">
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

    <!-- Formulaire de modification -->
    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-light border-bottom">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-user-edit me-2"></i>Informations du Personnel
                    </h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="<?= htmlspecialchars(($basePath ?? '/') . '/personnel/' . $person['id_personnel']) ?>">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                        <input type="hidden" name="_method" value="PUT">
                        
                        <div class="row g-4">
                            <!-- Informations personnelles -->
                            <div class="col-md-6">
                                <h6 class="fw-bold mb-3">Informations Personnelles</h6>
                                
                                <div class="mb-3">
                                    <label for="nom" class="form-label">Nom *</label>
                                    <input type="text" class="form-control" id="nom" name="nom" value="<?= htmlspecialchars($person['nom'] ?? $formData['nom'] ?? '') ?>" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="prenom" class="form-label">Prénom *</label>
                                    <input type="text" class="form-control" id="prenom" name="prenom" value="<?= htmlspecialchars($person['prenom'] ?? $formData['prenom'] ?? '') ?>" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="sexe" class="form-label">Sexe</label>
                                    <select class="form-select" id="sexe" name="sexe">
                                        <option value="M" <?= (isset($person['sexe']) && $person['sexe'] === 'M') ? 'selected' : '' ?>>Masculin</option>
                                        <option value="F" <?= (isset($person['sexe']) && $person['sexe'] === 'F') ? 'selected' : '' ?>>Féminin</option>
                                        <option value="Autre" <?= (!isset($person['sexe']) || $person['sexe'] === 'Autre') ? 'selected' : '' ?>>Autre</option>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="date_naissance" class="form-label">Date de Naissance</label>
                                    <input type="date" class="form-control" id="date_naissance" name="date_naissance" value="<?= htmlspecialchars($person['date_naissance'] ?? $formData['date_naissance'] ?? '') ?>">
                                </div>
                                
                                <div class="mb-3">
                                    <label for="adresse" class="form-label">Adresse</label>
                                    <textarea class="form-control" id="adresse" name="adresse" rows="2"><?= htmlspecialchars($person['adresse'] ?? $formData['adresse'] ?? '') ?></textarea>
                                </div>
                            </div>
                            
                            <!-- Informations de contact et système -->
                            <div class="col-md-6">
                                <h6 class="fw-bold mb-3">Informations de Contact et Système</h6>
                                
                                <div class="mb-3">
                                    <label for="email" class="form-label">Email *</label>
                                    <input type="email" class="form-control" id="email" name="email" value="<?= htmlspecialchars($person['email'] ?? $formData['email'] ?? '') ?>" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="telephone" class="form-label">Téléphone</label>
                                    <input type="text" class="form-control" id="telephone" name="telephone" value="<?= htmlspecialchars($person['telephone'] ?? $formData['telephone'] ?? '') ?>">
                                </div>
                                
                                <div class="mb-3">
                                    <label for="role" class="form-label">Rôle *</label>
                                    <select class="form-select" id="role" name="role" required>
                                        <option value="Infirmier" <?= (isset($person['role']) && $person['role'] === 'Infirmier') ? 'selected' : '' ?>>Infirmier</option>
                                        <option value="Medecin" <?= (isset($person['role']) && $person['role'] === 'Medecin') ? 'selected' : '' ?>>Médecin</option>
                                        <option value="Secretaire" <?= (isset($person['role']) && $person['role'] === 'Secretaire') ? 'selected' : '' ?>>Secrétaire</option>
                                        <option value="Admin" <?= (isset($person['role']) && $person['role'] === 'Admin') ? 'selected' : '' ?>>Administrateur</option>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="fonction" class="form-label">Fonction *</label>
                                    <select class="form-select" id="fonction" name="fonction" required>
                                        <option value="">-- Choisir une fonction --</option>
                                        <?php foreach ($fonctions as $f): ?>
                                        <option value="<?= $f ?>" <?= ((isset($person['fonction']) && $person['fonction'] === $f) || (isset($formData['fonction']) && $formData['fonction'] === $f)) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($f) ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label for="categorie" class="form-label">Catégorie *</label>
                                    <select class="form-select" id="categorie" name="categorie" required>
                                        <option value="">-- Choisir une catégorie --</option>
                                        <?php foreach ($categories as $c): ?>
                                        <option value="<?= $c ?>" <?= ((isset($person['categorie']) && $person['categorie'] === $c) || (isset($formData['categorie']) && $formData['categorie'] === $c)) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($c) ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="id_etablissement" class="form-label">Établissement</label>
                                    <select class="form-select" id="id_etablissement" name="id_etablissement" required>
                                        <option value="">Sélectionnez un établissement</option>
                                        <?php foreach ($etablissements as $etablissement): ?>
                                        <option value="<?= $etablissement['id_etablissement'] ?>" <?= (isset($person['id_etablissement']) && $person['id_etablissement'] == $etablissement['id_etablissement']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($etablissement['nom']) ?> (<?= htmlspecialchars($etablissement['type']) ?>)
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="departement" class="form-label">Département</label>
                                    <input type="text" class="form-control" id="departement" name="departement" value="<?= htmlspecialchars($person['departement'] ?? $formData['departement'] ?? '') ?>">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row mt-4">
                            <div class="col-12">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-2"></i>Mettre à jour
                                </button>
                                <a href="<?= htmlspecialchars(($basePath ?? '/') . '/personnel') ?>" class="btn btn-outline-secondary ms-2">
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