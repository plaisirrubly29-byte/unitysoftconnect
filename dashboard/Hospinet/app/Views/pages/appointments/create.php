<div class="container py-4">
    <div class="row">
        <div class="col-12">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="<?= $this->url('/dashboard') ?>">Tableau de bord</a></li>
                    <li class="breadcrumb-item"><a href="<?= $this->url('/hospitals') ?>">Hôpitaux</a></li>
                    <li class="breadcrumb-item active">Prendre un rendez-vous</li>
                </ol>
            </nav>
        </div>
    </div>
    
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h1 class="h3 mb-0">Prendre un Rendez-vous</h1>
                </div>
                <div class="card-body">
                    <form method="POST" action="<?= $this->url('/appointments/store') ?>">
                        <input type="hidden" name="hospital_id" value="<?= htmlspecialchars($hospitalId) ?>">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
                        
                        <div class="mb-3">
                            <label for="service" class="form-label">Service</label>
                            <select class="form-control" id="service" name="service" required>
                                <option value="">Sélectionnez un service...</option>
                                <?php foreach ($services as $service): ?>
                                    <option value="<?= htmlspecialchars($service['id'] ?? '') ?>">
                                        <?= htmlspecialchars($service['nom'] ?? '') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="medecin" class="form-label">Médecin</label>
                            <select class="form-control" id="medecin" name="medecin" required>
                                <option value="">Sélectionnez un médecin...</option>
                                <?php foreach ($medecins as $medecin): ?>
                                    <option value="<?= htmlspecialchars($medecin['id'] ?? '') ?>">
                                        <?= htmlspecialchars($medecin['prenom'] ?? '') ?> <?= htmlspecialchars($medecin['nom'] ?? '') ?> - <?= htmlspecialchars($medecin['specialite'] ?? '') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="date" class="form-label">Date du rendez-vous</label>
                            <input type="date" class="form-control" id="date" name="date" required min="<?= date('Y-m-d') ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label for="heure" class="form-label">Heure du rendez-vous</label>
                            <input type="time" class="form-control" id="heure" name="heure" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="motif" class="form-label">Motif de la consultation</label>
                            <textarea class="form-control" id="motif" name="motif" rows="3" placeholder="Décrivez brièvement la raison de votre visite..." required></textarea>
                        </div>
                        
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-calendar-check me-2"></i>Prendre le rendez-vous
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>