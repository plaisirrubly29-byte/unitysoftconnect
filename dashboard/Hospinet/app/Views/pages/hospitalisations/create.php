<?php $pageTitle = 'Nouvelle admission - HospiNet'; ?>
<div class="container py-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="mb-0">Nouvelle admission</h3>
    <a class="btn btn-outline-secondary" href="<?= htmlspecialchars(($basePath ?? '/') . '/hospitalisations') ?>">Retour</a>
  </div>
  <div class="card dashboard-card">
    <div class="card-body">
      <form method="post" action="<?= htmlspecialchars(($basePath ?? '/') . '/hospitalisations/store') ?>">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken ?? '') ?>">
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">Patient</label>
            <select name="patient_login_id" class="form-select" required>
              <option value="">Sélectionner un patient</option>
              <?php foreach (($patients ?? []) as $p): ?>
                <option value="<?= htmlspecialchars((string)($p['id_login'] ?? 0)) ?>">
                  <?= htmlspecialchars(($p['nom'] ?? '') . ' ' . ($p['prenom'] ?? '') . ' — ' . ($p['username'] ?? '')) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label">Département</label>
            <?php if (!empty($departments)): ?>
              <select name="departement" class="form-select" required>
                <option value="">Sélectionner un département</option>
                <?php foreach ($departments as $d): ?>
                  <option value="<?= htmlspecialchars($d) ?>"><?= htmlspecialchars($d) ?></option>
                <?php endforeach; ?>
              </select>
            <?php else: ?>
              <input name="departement" class="form-control" placeholder="Médecine, Chirurgie, Urgences...">
            <?php endif; ?>
          </div>
          <div class="col-md-4">
            <label class="form-label">Chambre</label>
            <input name="chambre_no" class="form-control" required>
          </div>
          <div class="col-md-4">
            <label class="form-label">Lit</label>
            <input name="lit_no" class="form-control">
          </div>
          <div class="col-md-2">
            <label class="form-label">Date</label>
            <input type="date" name="date_entree" class="form-control">
          </div>
          <div class="col-md-2">
            <label class="form-label">Heure</label>
            <input type="time" name="heure_entree" class="form-control">
          </div>
        </div>
        <div class="mt-3 d-flex justify-content-end gap-2">
          <button class="btn btn-primary" type="submit"><i class="fas fa-save me-2"></i>Admettre</button>
        </div>
      </form>
    </div>
  </div>
</div>
