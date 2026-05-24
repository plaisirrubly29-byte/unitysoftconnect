<div class="container py-4">
    <div class="row">
        <div class="col-12">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="<?= $this->url('/dashboard') ?>">Tableau de bord</a></li>
                    <li class="breadcrumb-item"><a href="<?= $this->url('/hospitals') ?>">Hôpitaux</a></li>
                    <li class="breadcrumb-item active">Demande de médicament</li>
                </ol>
            </nav>
        </div>
    </div>
    
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h1 class="h3 mb-0">Demande de Médicament</h1>
                </div>
                <div class="card-body">
                    <?php if (isset($error)): ?>
                        <div class="alert alert-danger" role="alert">
                            <?= htmlspecialchars($error) ?>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" action="<?= $this->url('/medications/request?hospital_id=' . $hospitalId) ?>">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
                        
                        <div class="mb-3">
                            <label for="medicament" class="form-label">Médicament demandé</label>
                            <input type="text" class="form-control" id="medicament" name="medicament" required>
                            <div class="form-text">Indiquez le nom exact du médicament que vous souhaitez commander</div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="raison" class="form-label">Raison de la demande</label>
                            <textarea class="form-control" id="raison" name="raison" rows="3" placeholder="Expliquez pourquoi vous avez besoin de ce médicament..."></textarea>
                        </div>
                        
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-paper-plane me-2"></i>Envoyer la demande
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>