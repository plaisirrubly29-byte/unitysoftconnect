<div class="container py-4">
    <div class="row">
        <div class="col-12">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="<?= $this->url('/dashboard') ?>">Tableau de bord</a></li>
                    <li class="breadcrumb-item"><a href="<?= $this->url('/hospitals') ?>">Hôpitaux</a></li>
                    <li class="breadcrumb-item active">Mes dossiers médicaux</li>
                </ol>
            </nav>
        </div>
    </div>
    
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h1 class="h3 mb-0">Mes Dossiers Médicaux</h1>
                </div>
                <div class="card-body">
                    <?php if (!empty($dossiers)): ?>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Date d'entrée</th>
                                        <th>Symptômes</th>
                                        <th>Département</th>
                                        <th>Médecin</th>
                                        <th>Prescription</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($dossiers as $dossier): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($dossier['date_entree'] ?? 'N/A') ?></td>
                                            <td><?= htmlspecialchars(substr($dossier['symptomes'] ?? '', 0, 50)) ?>...</td>
                                            <td><?= htmlspecialchars($dossier['departement'] ?? 'N/A') ?></td>
                                            <td>
                                                <?php if (isset($dossier['medecin_nom'])): ?>
                                                    <?= htmlspecialchars($dossier['medecin_nom'] ?? '') ?> <?= htmlspecialchars($dossier['medecin_prenom'] ?? '') ?>
                                                <?php else: ?>
                                                    Non assigné
                                                <?php endif; ?>
                                            </td>
                                            <td><?= htmlspecialchars(substr($dossier['prescription'] ?? '', 0, 30)) ?>...</td>
                                            <td>
                                                <a href="<?= $this->url('/dossiers/' . ($dossier['id_dossier'] ?? 0)) ?>" 
                                                   class="btn btn-sm btn-outline-primary">Voir</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-5">
                            <i class="fas fa-file-medical fa-3x text-muted mb-3"></i>
                            <h4 class="text-muted">Aucun dossier médical</h4>
                            <p class="text-muted">Vous n'avez aucun dossier médical enregistré dans cet hôpital.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>