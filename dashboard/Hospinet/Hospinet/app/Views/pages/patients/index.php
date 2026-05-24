<?php $pageTitle = 'Patients - HospiNet'; ?>
<div class="container py-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="mb-0">Patients</h3>
    <div class="d-flex gap-2">
      <a class="btn btn-primary" href="<?= htmlspecialchars(($basePath ?? '/') . '/patients/create') ?>"><i class="fas fa-user-plus me-2"></i>Nouveau patient</a>
      <a class="btn btn-outline-secondary" href="<?= htmlspecialchars(($basePath ?? '/') . '/patients/export') ?>"><i class="fas fa-file-export me-2"></i>Exporter</a>
    </div>
  </div>
  <div class="card dashboard-card">
    <div class="card-body">
      <div class="table-responsive">
        <table class="table table-striped align-middle">
          <thead>
            <tr>
              <th>Nom</th><th>Prénom</th><th>Email</th><th>Téléphone</th><th>Username</th><th>Statut</th><th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach (($patients ?? []) as $p): ?>
              <tr>
                <td><?= htmlspecialchars($p['nom'] ?? '') ?></td>
                <td><?= htmlspecialchars($p['prenom'] ?? '') ?></td>
                <td><?= htmlspecialchars($p['email'] ?? '') ?></td>
                <td><?= htmlspecialchars($p['telephone'] ?? '') ?></td>
                <td><?= htmlspecialchars($p['username'] ?? '') ?></td>
                <td><?= htmlspecialchars($p['statut'] ?? '') ?></td>
                <td>
                  <a class="btn btn-sm btn-outline-primary" href="<?= htmlspecialchars(($basePath ?? '/') . '/patients/show?id=' . ($p['id_login'] ?? 0)) ?>">Voir</a>
                  <a class="btn btn-sm btn-outline-secondary" href="<?= htmlspecialchars(($basePath ?? '/') . '/patients/edit?id=' . ($p['id_login'] ?? 0)) ?>">Modifier</a>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

