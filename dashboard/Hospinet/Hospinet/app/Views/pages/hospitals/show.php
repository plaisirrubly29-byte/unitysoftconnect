<div class="container py-4">
    <div class="row">
        <div class="col-12">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="<?= $this->url('/dashboard') ?>">Tableau de bord</a></li>
                    <li class="breadcrumb-item"><a href="<?= $this->url('/hospitals') ?>">Hôpitaux</a></li>
                    <li class="breadcrumb-item active"><?= htmlspecialchars($hospital['nom'] ?? 'Hôpital') ?></li>
                </ol>
            </nav>
        </div>
    </div>
    
    <div class="row">
        <div class="col-12">
            <div class="card mb-4">
                <div class="card-header">
                    <h1 class="h3 mb-0"><?= htmlspecialchars($hospital['nom'] ?? 'Hôpital') ?></h1>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <p><strong>Adresse:</strong> <?= htmlspecialchars($hospital['adresse'] ?? 'Non spécifiée') ?></p>
                            <p><strong>Ville:</strong> <?= htmlspecialchars($hospital['ville'] ?? 'Non spécifiée') ?></p>
                            <p><strong>Code postal:</strong> <?= htmlspecialchars($hospital['code_postal'] ?? 'Non spécifié') ?></p>
                            <p><strong>Téléphone:</strong> <?= htmlspecialchars($hospital['telephone'] ?? 'Non spécifié') ?></p>
                            <p><strong>Email:</strong> <?= htmlspecialchars($hospital['email'] ?? 'Non spécifié') ?></p>
                            <p><strong>Type:</strong> <?= htmlspecialchars($hospital['type'] ?? 'Non spécifié') ?></p>
                        </div>
                        <div class="col-md-6">
                            <p><strong>Statut:</strong> 
                                <span class="badge <?= $hospital['statut'] === 'Actif' ? 'bg-success' : 'bg-danger' ?>">
                                    <?= htmlspecialchars($hospital['statut'] ?? 'Non spécifié') ?>
                                </span>
                            </p>
                            <p><strong>Date de création:</strong> <?= htmlspecialchars($hospital['date_creation'] ?? 'Non spécifiée') ?></p>
                            <p><strong>Dernière modification:</strong> <?= htmlspecialchars($hospital['date_modification'] ?? 'Non spécifiée') ?></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="row">
        <div class="col-md-8">
            <!-- Services de l'hôpital -->
            <div class="card mb-4">
                <div class="card-header">
                    <h2 class="h4 mb-0">Services disponibles</h2>
                </div>
                <div class="card-body">
                    <?php if (!empty($services)): ?>
                        <div class="list-group">
                            <?php foreach ($services as $service): ?>
                                <div class="list-group-item">
                                    <h5><?= htmlspecialchars($service['nom'] ?? 'Service') ?></h5>
                                    <p class="mb-1"><?= htmlspecialchars($service['description'] ?? 'Aucune description') ?></p>
                                    <span class="badge bg-info">Médecins: <?= $service['medecins_count'] ?? 0 ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="text-muted">Aucun service disponible pour le moment.</p>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Médecins de l'hôpital -->
            <div class="card mb-4">
                <div class="card-header">
                    <h2 class="h4 mb-0">Médecins disponibles</h2>
                </div>
                <div class="card-body">
                    <?php if (!empty($medecins)): ?>
                        <div class="row">
                            <?php foreach ($medecins as $medecin): ?>
                                <div class="col-md-6 mb-3">
                                    <div class="card">
                                        <div class="card-body">
                                            <h5 class="card-title"><?= htmlspecialchars($medecin['prenom'] ?? '') ?> <?= htmlspecialchars($medecin['nom'] ?? '') ?></h5>
                                            <p class="card-text">
                                                <small class="text-muted"><?= htmlspecialchars($medecin['specialite'] ?? 'Spécialité non spécifiée') ?></small>
                                            </p>
                                            <a href="#" class="btn btn-sm btn-outline-primary">Prendre rendez-vous</a>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="text-muted">Aucun médecin disponible pour le moment.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <!-- Actions pour le patient -->
            <div class="card mb-4">
                <div class="card-header">
                    <h2 class="h4 mb-0">Actions</h2>
                </div>
                <div class="card-body">
                    <?php if ($isPatient): ?>
                        <div class="mb-3">
                            <a href="<?= $this->url('/patient-records/' . $hospital['id_etablissement']) ?>" 
                               class="btn btn-primary btn-block w-100 mb-2">
                                <i class="fas fa-file-medical"></i> Voir mes dossiers
                            </a>
                            <a href="<?= $this->url('/appointments/create?hospital_id=' . $hospital['id_etablissement']) ?>" 
                               class="btn btn-success btn-block w-100 mb-2">
                                <i class="fas fa-calendar-plus"></i> Prendre rendez-vous
                            </a>
                            <a href="<?= $this->url('/medications/request?hospital_id=' . $hospital['id_etablissement']) ?>" 
                               class="btn btn-info btn-block w-100 mb-2">
                                <i class="fas fa-pills"></i> Demander médicament
                            </a>
                            <a href="<?= $this->url('/follow-up?hospital_id=' . $hospital['id_etablissement']) ?>" 
                               class="btn btn-warning btn-block w-100">
                                <i class="fas fa-stethoscope"></i> Suivi consultation
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="mb-3">
                            <p class="text-muted">Vous n'êtes pas encore enregistré comme patient dans cet hôpital.</p>
                            <a href="<?= $this->url('/register-as-patient/' . $hospital['id_etablissement']) ?>" 
                               class="btn btn-primary btn-block w-100">
                                <i class="fas fa-user-plus"></i> Devenir patient
                            </a>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Chambres de l'hôpital -->
                    <div class="mt-4">
                        <h5 class="mb-3">Chambres disponibles</h5>
                        <?php if (!empty($chambres)): ?>
                            <div class="list-group">
                                <?php foreach ($chambres as $chambre): ?>
                                    <div class="list-group-item">
                                        <strong><?= htmlspecialchars($chambre['numero'] ?? 'Chambre') ?></strong>
                                        <span class="badge <?= $chambre['disponible'] ? 'bg-success' : 'bg-danger' ?> float-end">
                                            <?= $chambre['disponible'] ? 'Disponible' : 'Occupée' ?>
                                        </span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p class="text-muted small">Aucune information sur les chambres disponible.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>