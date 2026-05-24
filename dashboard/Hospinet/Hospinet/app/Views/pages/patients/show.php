<?php $pageTitle = 'Détails patient - HospiNet'; ?>
<div class="container py-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="mb-0">Détails du patient</h3>
    <div class="d-flex gap-2">
      <a class="btn btn-outline-secondary" href="<?= htmlspecialchars(($basePath ?? '/') . '/patients') ?>">Retour</a>
      <a class="btn btn-primary" href="<?= htmlspecialchars(($basePath ?? '/') . '/patients/edit?id=' . ($patient['id_login'] ?? 0)) ?>">Modifier</a>
    </div>
  </div>
  <div class="card dashboard-card">
    <div class="card-body">
      <div class="row g-3">
        <div class="col-md-6"><strong>Nom</strong><div><?= htmlspecialchars($patient['nom'] ?? '') ?></div></div>
        <div class="col-md-6"><strong>Prénom</strong><div><?= htmlspecialchars($patient['prenom'] ?? '') ?></div></div>
        <div class="col-md-6"><strong>Email</strong><div><?= htmlspecialchars($patient['email'] ?? '') ?></div></div>
        <div class="col-md-6"><strong>Téléphone</strong><div><?= htmlspecialchars($patient['telephone'] ?? '') ?></div></div>
        <div class="col-md-6"><strong>Date de naissance</strong><div><?= htmlspecialchars($patient['date_naissance'] ?? '') ?></div></div>
        <div class="col-md-6"><strong>Nom d'utilisateur</strong><div><?= htmlspecialchars($patient['username'] ?? '') ?></div></div>
      </div>
      <hr>
      <div class="d-flex gap-2">
        <form method="post" action="<?= htmlspecialchars(($basePath ?? '/') . '/patients/delete') ?>" onsubmit="return confirm('Confirmer la désactivation ?');">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Security::generateCsrfToken()) ?>">
          <input type="hidden" name="id" value="<?= htmlspecialchars((string)($patient['id_login'] ?? 0)) ?>">
          <button class="btn btn-outline-danger" type="submit"><i class="fas fa-user-slash me-2"></i>Désactiver</button>
        </form>
      </div>
    </div>
  </div>
</div>

