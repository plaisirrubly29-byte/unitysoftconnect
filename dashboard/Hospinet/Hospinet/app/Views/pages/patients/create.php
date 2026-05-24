<?php $pageTitle = 'Créer un patient - HospiNet'; ?>
<div class="container py-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="mb-0">Nouveau patient</h3>
    <a class="btn btn-outline-secondary" href="<?= htmlspecialchars(($basePath ?? '/') . '/patients') ?>">Retour</a>
  </div>
  <?php if (!empty($error)): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
  <?php if (!empty($errors) && is_array($errors)): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
  <div class="card dashboard-card">
    <div class="card-body">
      <form method="post" action="<?= htmlspecialchars(($basePath ?? '/') . '/patients/store') ?>" autocomplete="off">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken ?? '') ?>">
        <div class="row g-3">
          <div class="col-md-6"><label class="form-label">Nom</label><input name="nom" class="form-control" required></div>
          <div class="col-md-6"><label class="form-label">Prénom</label><input name="prenom" class="form-control" required></div>
          <div class="col-md-6"><label class="form-label">Email</label><input name="email" type="email" class="form-control" required></div>
          <div class="col-md-6"><label class="form-label">Téléphone</label><input name="telephone" class="form-control"></div>
          <div class="col-md-6"><label class="form-label">Date de naissance</label><input name="date_naissance" type="date" class="form-control"></div>
          <div class="col-md-6"><label class="form-label">Nom d'utilisateur</label><input name="username" class="form-control" required></div>
          <div class="col-md-6"><label class="form-label">Mot de passe</label><input name="password" type="password" class="form-control" required></div>
        </div>
        <div class="mt-3 d-flex justify-content-end gap-2">
          <button class="btn btn-primary" type="submit"><i class="fas fa-save me-2"></i>Créer</button>
        </div>
      </form>
    </div>
  </div>
</div>

