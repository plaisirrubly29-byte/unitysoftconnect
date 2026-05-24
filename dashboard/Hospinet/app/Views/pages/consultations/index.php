<?php $pageTitle = 'Consultations - HospiNet'; ?>
<div class="container py-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="mb-0">Consultations</h3>
    <a class="btn btn-primary" href="<?= htmlspecialchars(($basePath ?? '/') . '/consultations/create') ?>"><i class="fas fa-calendar-plus me-2"></i>Nouvelle consultation</a>
  </div>
  <?php if (!empty($success)): ?>
    <div class="alert alert-success">Consultation enregistrée avec succès.</div>
  <?php endif; ?>
  <div class="card dashboard-card">
    <div class="card-body">
      <div class="table-responsive">
        <table class="table table-striped align-middle">
          <thead>
            <tr>
              <th>Date</th>
              <th>Patient</th>
              <th>Motif</th>
              <th>Département</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach (($consultations ?? []) as $c): ?>
              <?php $sym = json_decode($c['symptomes'] ?? '[]', true); $motifTxt = is_array($sym) ? ($sym['motif'] ?? '') : ''; ?>
              <tr>
                <td><?= htmlspecialchars(date('Y-m-d H:i', strtotime($c['date_entree'] ?? date('Y-m-d H:i:s')))) ?></td>
                <td><?= htmlspecialchars(($c['nom'] ?? '') . ' ' . ($c['prenom'] ?? '')) ?></td>
                <td><?= htmlspecialchars($motifTxt) ?></td>
                <td><?= htmlspecialchars($c['departement'] ?? '') ?></td>
                <td>
                  <a class="btn btn-sm btn-outline-primary" href="<?= htmlspecialchars(($basePath ?? '/') . '/consultations/show?id=' . ($c['id_dossier'] ?? 0)) ?>">Voir</a>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
