<?php $pageTitle = 'Consultation - HospiNet'; ?>
<?php $sym = json_decode($consultation['symptomes'] ?? '[]', true); $pres = json_decode($consultation['prescription'] ?? '[]', true); ?>
<div class="container py-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="mb-0">Consultation</h3>
    <a class="btn btn-outline-secondary" href="<?= htmlspecialchars(($basePath ?? '/') . '/consultations') ?>">Retour</a>
  </div>
  <div class="row g-3">
    <div class="col-lg-8">
      <div class="card dashboard-card mb-3">
        <div class="card-header dashboard-card-header"><strong>Informations administratives</strong></div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-md-6"><strong>Patient</strong><div><?= htmlspecialchars(($consultation['nom'] ?? '') . ' ' . ($consultation['prenom'] ?? '')) ?></div></div>
            <div class="col-md-6"><strong>Date</strong><div><?= htmlspecialchars(date('Y-m-d H:i', strtotime($consultation['date_entree'] ?? date('Y-m-d H:i:s')))) ?></div></div>
            <div class="col-md-6"><strong>Département</strong><div><?= htmlspecialchars($consultation['departement'] ?? '') ?></div></div>
          </div>
        </div>
      </div>

      <div class="card dashboard-card mb-3">
        <div class="card-header dashboard-card-header"><strong>Motif de consultation</strong></div>
        <div class="card-body">
          <div><strong>Motif principal</strong></div>
          <div><?= htmlspecialchars((string)($sym['motif'] ?? '')) ?></div>
          <div class="mt-2"><strong>Contexte</strong></div>
          <div><?= htmlspecialchars((string)($sym['contexte'] ?? '')) ?></div>
        </div>
      </div>

      <div class="card dashboard-card mb-3">
        <div class="card-header dashboard-card-header"><strong>Antécédents médicaux</strong></div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-md-4"><strong>Personnels</strong><div><?= htmlspecialchars((string)($sym['antecedents']['personnels'] ?? '')) ?></div></div>
            <div class="col-md-4"><strong>Familiaux</strong><div><?= htmlspecialchars((string)($sym['antecedents']['familiaux'] ?? '')) ?></div></div>
            <div class="col-md-4"><strong>Habitudes de vie</strong><div><?= htmlspecialchars((string)($sym['antecedents']['habitudes'] ?? '')) ?></div></div>
          </div>
        </div>
      </div>

      <div class="card dashboard-card mb-3">
        <div class="card-header dashboard-card-header"><strong>Examen clinique</strong></div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-md-6"><strong>Observations</strong><div><?= htmlspecialchars((string)($sym['examen']['observations'] ?? '')) ?></div></div>
            <div class="col-md-3"><strong>Tension</strong><div><?= htmlspecialchars((string)($sym['examen']['tension'] ?? '')) ?></div></div>
            <div class="col-md-3"><strong>Température</strong><div><?= htmlspecialchars((string)($sym['examen']['temperature'] ?? '')) ?></div></div>
            <div class="col-md-3"><strong>Fréquence cardiaque</strong><div><?= htmlspecialchars((string)($sym['examen']['frequence_cardiaque'] ?? '')) ?></div></div>
            <div class="col-md-3"><strong>Saturation O₂</strong><div><?= htmlspecialchars((string)($sym['examen']['saturation_o2'] ?? '')) ?></div></div>
            <div class="col-md-12"><strong>Examens complémentaires</strong><div><?= htmlspecialchars((string)($sym['examen']['examens_complementaires'] ?? '')) ?></div></div>
          </div>
        </div>
      </div>

      <div class="card dashboard-card mb-3">
        <div class="card-header dashboard-card-header"><strong>Diagnostic et plan de soins</strong></div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-md-6"><strong>Diagnostic</strong><div><?= htmlspecialchars((string)($pres['diagnostic'] ?? '')) ?></div></div>
            <div class="col-md-6"><strong>Prochain rendez-vous</strong><div><?= htmlspecialchars((string)(($pres['suivi']['prochain_rdv_date'] ?? '') . ' ' . ($pres['suivi']['prochain_rdv_time'] ?? ''))) ?></div></div>
            <div class="col-md-6"><strong>Prescriptions</strong><div><?= htmlspecialchars((string)($pres['prescriptions'] ?? '')) ?></div></div>
            <div class="col-md-6"><strong>Conseils</strong><div><?= htmlspecialchars((string)($pres['conseils'] ?? '')) ?></div></div>
          </div>
        </div>
      </div>

      <div class="card dashboard-card mb-3">
        <div class="card-header dashboard-card-header"><strong>Conclusion et signature</strong></div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-md-8"><strong>Résumé</strong><div><?= htmlspecialchars((string)($pres['resume'] ?? '')) ?></div></div>
            <div class="col-md-4"><strong>Signature du médecin</strong><div><?= htmlspecialchars((string)(($pres['signature']['username'] ?? '')) . ' (ID ' . (string)($pres['signature']['id_login'] ?? '') . ')') ?></div></div>
          </div>
        </div>
      </div>
    </div>

    <div class="col-lg-4">
      <div class="card dashboard-card">
        <div class="card-header dashboard-card-header"><strong>Actions</strong></div>
        <div class="card-body">
          <a class="btn btn-outline-secondary" href="<?= htmlspecialchars(($basePath ?? '/') . '/consultations') ?>">Toutes les consultations</a>
        </div>
      </div>
    </div>
  </div>
</div>

