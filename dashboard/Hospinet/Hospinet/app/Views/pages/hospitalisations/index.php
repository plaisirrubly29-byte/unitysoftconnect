<?php $pageTitle = 'Hospitalisations - HospiNet'; ?>
<div class="container py-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="mb-0">Hospitalisations</h3>
    <a class="btn btn-primary" href="<?= htmlspecialchars(($basePath ?? '/') . '/hospitalisations/create') ?>"><i class="fas fa-procedures me-2"></i>Nouvelle admission</a>
  </div>
  <div class="card dashboard-card">
    <div class="card-body">
      <div class="table-responsive">
        <table class="table table-striped align-middle">
          <thead><tr><th>Date entrée</th><th>Patient</th><th>Département</th><th>Chambre</th><th>Lit</th><th>Statut</th><th>Actions</th></tr></thead>
          <tbody>
            <?php foreach (($hospitalisations ?? []) as $h): ?>
              <?php $statut = empty($h['date_sortie']) ? 'En cours' : 'Sorti'; ?>
              <tr>
                <td><?= htmlspecialchars(date('Y-m-d H:i', strtotime($h['date_entree'] ?? date('Y-m-d H:i:s')))) ?></td>
                <td><?= htmlspecialchars(($h['nom'] ?? '') . ' ' . ($h['prenom'] ?? '')) ?></td>
                <td><?= htmlspecialchars($h['departement'] ?? '') ?></td>
                <td><?= htmlspecialchars($h['chambre_no'] ?? '') ?></td>
                <td><?= htmlspecialchars($h['lit_no'] ?? '') ?></td>
                <td><span class="badge <?= $statut==='En cours' ? 'bg-success' : 'bg-secondary' ?>"><?= $statut ?></span></td>
                <td>
                  <a class="btn btn-sm btn-outline-primary" href="<?= htmlspecialchars(($basePath ?? '/') . '/hospitalisations/show?id=' . ($h['id_dossier'] ?? 0)) ?>">Voir</a>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

