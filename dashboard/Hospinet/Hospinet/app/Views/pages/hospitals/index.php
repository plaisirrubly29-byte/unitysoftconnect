<div class="container py-4">
    <div class="row">
        <div class="col-12">
            <h1 class="h3 mb-4">Liste des Hôpitaux</h1>
            
            <?php if (!empty($hospitals)): ?>
                <div class="row">
                    <?php foreach ($hospitals as $hospital): ?>
                        <div class="col-md-6 col-lg-4 mb-4">
                            <div class="card h-100 shadow-sm">
                                <div class="card-body">
                                    <h5 class="card-title"><?= htmlspecialchars($hospital['nom'] ?? 'Hôpital sans nom') ?></h5>
                                    <p class="card-text">
                                        <small class="text-muted">
                                            <i class="fas fa-map-marker-alt"></i> 
                                            <?= htmlspecialchars($hospital['adresse'] ?? 'Adresse inconnue') ?>, 
                                            <?= htmlspecialchars($hospital['ville'] ?? 'Ville inconnue') ?>
                                        </small>
                                    </p>
                                    <p class="card-text">
                                        <i class="fas fa-phone"></i> 
                                        <?= htmlspecialchars($hospital['telephone'] ?? 'Téléphone non disponible') ?>
                                    </p>
                                    <p class="card-text">
                                        <i class="fas fa-envelope"></i> 
                                        <?= htmlspecialchars($hospital['email'] ?? 'Email non disponible') ?>
                                    </p>
                                    <p class="card-text">
                                        <i class="fas fa-hospital"></i> 
                                        <?= htmlspecialchars($hospital['type'] ?? 'Type non spécifié') ?>
                                    </p>
                                </div>
                                <div class="card-footer">
                                    <a href="<?= $this->url('/hospitals/' . $hospital['id_etablissement']) ?>" 
                                       class="btn btn-primary btn-sm w-100">
                                        Voir les détails
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i> Aucun hôpital disponible pour le moment.
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>