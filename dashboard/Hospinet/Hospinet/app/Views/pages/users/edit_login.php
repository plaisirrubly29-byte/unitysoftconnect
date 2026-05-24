<?php
$pageTitle = 'Modifier un Compte - HospiNet';
?>
<div class="container-fluid py-4">
    <!-- En-tête -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0">Modifier un Compte de Connexion</h1>
                    <p class="text-muted">Pour <?= htmlspecialchars($user['prenom'] . ' ' . $user['nom']) ?></p>
                </div>
                <a href="/users" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left me-2"></i>Retour
                </a>
            </div>
        </div>
    </div>

    <!-- Formulaire de modification -->
    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-light border-bottom">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-user-edit me-2"></i>Informations du Compte
                    </h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="/users/login/<?= $login['id_login'] ?>/update">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                        
                        <div class="row g-4">
                            <!-- Informations de l'utilisateur -->
                            <div class="col-md-6">
                                <h6 class="fw-bold mb-3">Informations de l'Utilisateur</h6>
                                
                                <div class="mb-3">
                                    <label class="form-label">Nom complet</label>
                                    <input type="text" class="form-control" value="<?= htmlspecialchars($user['prenom'] . ' ' . $user['nom']) ?>" disabled>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Email</label>
                                    <input type="email" class="form-control" value="<?= htmlspecialchars($user['email'] ?? '') ?>" disabled>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Téléphone</label>
                                    <input type="text" class="form-control" value="<?= htmlspecialchars($user['telephone'] ?? '') ?>" disabled>
                                </div>
                            </div>
                            
                            <!-- Informations du compte -->
                            <div class="col-md-6">
                                <h6 class="fw-bold mb-3">Informations du Compte</h6>
                                
                                <div class="mb-3">
                                    <label for="username" class="form-label">Nom d'utilisateur *</label>
                                    <input type="text" class="form-control" id="username" name="username" value="<?= htmlspecialchars($_POST['username'] ?? $login['username']) ?>" required>
                                    <div class="form-text">Doit être unique dans le système</div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="role" class="form-label">Rôle *</label>
                                    <select class="form-select" id="role" name="role" required>
                                        <option value="Patient" <?= (($login['role'] ?? $_POST['role'] ?? '') === 'Patient') ? 'selected' : '' ?>>Patient</option>
                                        <option value="Infirmier" <?= (($login['role'] ?? $_POST['role'] ?? '') === 'Infirmier') ? 'selected' : '' ?>>Infirmier</option>
                                        <option value="Medecin" <?= (($login['role'] ?? $_POST['role'] ?? '') === 'Medecin') ? 'selected' : '' ?>>Médecin</option>
                                        <option value="Secretaire" <?= (($login['role'] ?? $_POST['role'] ?? '') === 'Secretaire') ? 'selected' : '' ?>>Secrétaire</option>
                                        <option value="Admin" <?= (($login['role'] ?? $_POST['role'] ?? '') === 'Admin') ? 'selected' : '' ?>>Administrateur</option>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="statut" class="form-label">Statut *</label>
                                    <select class="form-select" id="statut" name="statut" required>
                                        <option value="Actif" <?= (($login['statut'] ?? $_POST['statut'] ?? '') === 'Actif') ? 'selected' : '' ?>>Actif</option>
                                        <option value="Suspendu" <?= (($login['statut'] ?? $_POST['statut'] ?? '') === 'Suspendu') ? 'selected' : '' ?>>Suspendu</option>
                                        <option value="Supprimé" <?= (($login['statut'] ?? $_POST['statut'] ?? '') === 'Supprimé') ? 'selected' : '' ?>>Supprimé</option>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Date de création</label>
                                    <input type="text" class="form-control" value="<?= htmlspecialchars($login['date_creation'] ?? '') ?>" disabled>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row mt-4">
                            <div class="col-12">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-2"></i>Mettre à jour le Compte
                                </button>
                                <a href="/users" class="btn btn-outline-secondary ms-2">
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