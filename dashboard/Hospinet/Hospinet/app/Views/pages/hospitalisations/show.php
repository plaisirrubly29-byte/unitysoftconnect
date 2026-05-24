<?php $pageTitle = 'Hospitalisation - HospiNet'; ?>
<div class="container py-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="mb-0">Hospitalisation</h3>
    <a class="btn btn-outline-secondary" href="<?= htmlspecialchars(($basePath ?? '/') . '/hospitalisations') ?>">Retour</a>
  </div>
  <div class="row g-3">
    <div class="col-lg-8">
      <div class="card dashboard-card mb-3">
        <div class="card-header dashboard-card-header"><strong>Informations</strong></div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-md-6"><strong>Patient</strong><div><?= htmlspecialchars(($h['nom'] ?? '') . ' ' . ($h['prenom'] ?? '')) ?></div></div>
            <div class="col-md-6"><strong>Département</strong><div><?= htmlspecialchars($h['departement'] ?? '') ?></div></div>
            <div class="col-md-4"><strong>Chambre</strong><div><?= htmlspecialchars($h['chambre_no'] ?? '') ?></div></div>
            <div class="col-md-4"><strong>Lit</strong><div><?= htmlspecialchars($h['lit_no'] ?? '') ?></div></div>
            <div class="col-md-4"><strong>Date entrée</strong><div><?= htmlspecialchars(date('Y-m-d H:i', strtotime($h['date_entree'] ?? date('Y-m-d H:i:s')))) ?></div></div>
            <div class="col-md-4"><strong>Date sortie</strong><div><?= htmlspecialchars($h['date_sortie'] ?? '') ?></div></div>
          </div>
        </div>
      </div>
    </div>
    <div class="col-lg-4">
      <div class="card dashboard-card">
        <div class="card-header dashboard-card-header"><strong>Actions</strong></div>
        <div class="card-body">
          <form method="post" action="<?= htmlspecialchars(($basePath ?? '/') . '/hospitalisations/transfer') ?>" class="mb-3">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Security::generateCsrfToken()) ?>">
            <input type="hidden" name="id" value="<?= htmlspecialchars((string)($h['id_dossier'] ?? 0)) ?>">
            <div class="mb-2"><input name="departement" class="form-control" placeholder="Nouveau département"></div>
            <div class="mb-2"><input name="chambre_no" class="form-control" placeholder="Nouvelle chambre"></div>
            <div class="mb-2"><input name="lit_no" class="form-control" placeholder="Nouveau lit"></div>
            <button class="btn btn-outline-primary" type="submit"><i class="fas fa-exchange-alt me-2"></i>Transférer</button>
          </form>
          <form method="post" action="<?= htmlspecialchars(($basePath ?? '/') . '/hospitalisations/discharge') ?>" onsubmit="return confirm('Confirmer la sortie ?');">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Security::generateCsrfToken()) ?>">
            <input type="hidden" name="id" value="<?= htmlspecialchars((string)($h['id_dossier'] ?? 0)) ?>">
            <button class="btn btn-outline-danger" type="submit"><i class="fas fa-door-open me-2"></i>Sortie</button>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>

