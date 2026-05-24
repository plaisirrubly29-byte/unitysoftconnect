<div class="container py-4">
    <div class="row">
        <div class="col-12">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="<?= $this->url('/dashboard') ?>">Tableau de bord</a></li>
                    <li class="breadcrumb-item"><a href="<?= $this->url('/hospitals') ?>">Hôpitaux</a></li>
                    <li class="breadcrumb-item active">Suivi de consultation</li>
                </ol>
            </nav>
        </div>
    </div>
    
    <div class="row">
        <div class="col-12">
            <div class="card mb-4">
                <div class="card-header">
                    <h1 class="h3 mb-0">Suivi de Consultation</h1>
                </div>
                <div class="card-body">
                    <p class="card-text">Consultez vos consultations antérieures et demandez un suivi médical.</p>
                </div>
            </div>
        </div>
    </div>
    
    <?php if (!empty($consultations)): ?>
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h2 class="h4 mb-0">Consultations Antérieures</h2>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Symptômes</th>
                                        <th>Médecin</th>
                                        <th>Département</th>
                                        <th>Prescription</th>
                                        <th>Statut</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($consultations as $consultation): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($consultation['date_entree'] ?? 'N/A') ?></td>
                                            <td><?= htmlspecialchars(substr($consultation['symptomes'] ?? '', 0, 50)) ?>...</td>
                                            <td>
                                                <?php if (isset($consultation['medecin_nom'])): ?>
                                                    <?= htmlspecialchars($consultation['medecin_nom'] ?? '') ?> <?= htmlspecialchars($consultation['medecin_prenom'] ?? '') ?>
                                                <?php else: ?>
                                                    Non assigné
                                                <?php endif; ?>
                                            </td>
                                            <td><?= htmlspecialchars($consultation['departement'] ?? 'N/A') ?></td>
                                            <td><?= htmlspecialchars(substr($consultation['prescription'] ?? '', 0, 30)) ?>...</td>
                                            <td>
                                                <span class="badge bg-info"><?= htmlspecialchars($consultation['statut'] ?? 'En cours') ?></span>
                                            </td>
                                            <td>
                                                <a href="<?= $this->url('/consultations/' . ($consultation['id_dossier'] ?? 0)) ?>" 
                                                   class="btn btn-sm btn-outline-primary">Détails</a>
                                                <a href="<?= $this->url('/follow-up-request?consultation_id=' . ($consultation['id_dossier'] ?? 0)) . '&hospital_id=' . $hospitalId) ?>" 
                                                   class="btn btn-sm btn-outline-success">Suivi</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-body text-center py-5">
                        <i class="fas fa-stethoscope fa-3x text-muted mb-3"></i>
                        <h4 class="text-muted">Aucune consultation</h4>
                        <p class="text-muted">Vous n'avez aucune consultation enregistrée dans cet hôpital.</p>
                        <a href="<?= $this->url('/appointments/create?hospital_id=' . $hospitalId) ?>" 
                           class="btn btn-primary">
                            <i class="fas fa-calendar-plus me-2"></i>Prendre un rendez-vous
                        </a>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>