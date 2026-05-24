<?php $pageTitle = 'Modifier patient - HospiNet'; ?>
<div class="container py-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="mb-0">Modifier le patient</h3>
    <a class="btn btn-outline-secondary" href="<?= htmlspecialchars(($basePath ?? '/') . '/patients/show?id=' . ($patient['id_login'] ?? 0)) ?>">Retour</a>
  </div>
  <div class="card dashboard-card">
    <div class="card-body">
      <form method="post" action="<?= htmlspecialchars(($basePath ?? '/') . '/patients/update') ?>">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken ?? '') ?>">
        <input type="hidden" name="id" value="<?= htmlspecialchars((string)($patient['id_login'] ?? 0)) ?>">
        <div class="row g-3">
          <div class="col-md-6"><label class="form-label">Nom</label><input name="nom" class="form-control" value="<?= htmlspecialchars($patient['nom'] ?? '') ?>" required></div>
          <div class="col-md-6"><label class="form-label">Prénom</label><input name="prenom" class="form-control" value="<?= htmlspecialchars($patient['prenom'] ?? '') ?>" required></div>
          <div class="col-md-6"><label class="form-label">Email</label><input name="email" type="email" class="form-control" value="<?= htmlspecialchars($patient['email'] ?? '') ?>" required></div>
          <div class="col-md-6"><label class="form-label">Téléphone</label><input name="telephone" class="form-control" value="<?= htmlspecialchars($patient['telephone'] ?? '') ?>"></div>
          <div class="col-md-6"><label class="form-label">Date de naissance</label><input name="date_naissance" type="date" class="form-control" value="<?= htmlspecialchars($patient['date_naissance'] ?? '') ?>"></div>
        </div>
        <div class="mt-3 d-flex justify-content-end gap-2">
          <button class="btn btn-primary" type="submit"><i class="fas fa-save me-2"></i>Enregistrer</button>
        </div>
      </form>
    </div>
  </div>
</div>

