<div class="container-fluid mt-4">
    <div class="row">
        <div class="col-12">
            <!-- Card de confirmation -->
            <div class="card dashboard-card-modern">
                <div class="card-header bg-success text-white">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-shield-alt me-2"></i>
                        Confirmation de réinitialisation du mot de passe
                    </h5>
                </div>
                <div class="card-body">
                    <!-- Message d'avertissement -->
                    <div class="alert alert-light border-success" role="alert">
                        <h6 class="alert-heading text-success">
                            <i class="fas fa-info-circle me-2"></i>
                            Action de sécurité importante
                        </h6>
                        <p class="mb-0">
                            Vous êtes sur le point de réinitialiser le mot de passe de cet utilisateur.
                            Un nouveau mot de passe aléatoire sera généré et vous devrez le communiquer à l'utilisateur.
                        </p>
                    </div>

                    <!-- Informations sur l'utilisateur -->
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <h6 class="text-muted mb-3">Informations du compte</h6>
                            <table class="table table-sm">
                                <tr>
                                    <th width="40%">Nom d'utilisateur :</th>
                                    <td><strong><?= htmlspecialchars($login['username'] ?? 'N/A') ?></strong></td>
                                </tr>
                                <tr>
                                    <th>Rôle :</th>
                                    <td>
                                        <span class="badge bg-primary">
                                            <?= htmlspecialchars($login['role'] ?? 'N/A') ?>
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <th>Nom complet :</th>
                                    <td>
                                        <?php 
                                        $nomComplet = 'N/A';
                                        if (!empty($login['prenom']) && !empty($login['nom'])) {
                                            $nomComplet = htmlspecialchars($login['prenom'] . ' ' . $login['nom']);
                                        }
                                        echo $nomComplet;
                                        ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th>Statut :</th>
                                    <td>
                                        <?php 
                                        $statutClass = $login['statut'] === 'Actif' ? 'success' : 'danger';
                                        ?>
                                        <span class="badge bg-<?= $statutClass ?>">
                                            <?= htmlspecialchars($login['statut'] ?? 'N/A') ?>
                                        </span>
                                    </td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-muted mb-3">Détails de l'action</h6>
                            <div class="alert alert-light border-success">
                                <ul class="mb-0">
                                    <li>Un nouveau mot de passe aléatoire et sécurisé sera généré</li>
                                    <li>L'utilisateur devra changer ce mot de passe à sa prochaine connexion</li>
                                    <li>Le mot de passe sera affiché une seule fois après la réinitialisation</li>
                                    <li>Cette action sera enregistrée dans les logs système</li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <!-- Formulaire de confirmation -->
                    <form method="POST" action="<?= htmlspecialchars(($basePath ?? '') . '/users/login/' . ($login['id_login'] ?? 0) . '/reset-password') ?>">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken ?? '') ?>">
                        
                        <div class="d-flex justify-content-between align-items-center">
                            <a href="<?= htmlspecialchars(($basePath ?? '') . '/users') ?>" class="btn btn-secondary">
                                <i class="fas fa-arrow-left me-2"></i>
                                Annuler
                            </a>
                            <button type="submit" class="btn btn-success">
                                <i class="fas fa-sync-alt me-2"></i>
                                Confirmer la réinitialisation
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
