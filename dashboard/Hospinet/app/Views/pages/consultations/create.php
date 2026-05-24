<?php $pageTitle = 'Nouvelle consultation - HospiNet'; ?>
<div class="container py-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="mb-0">Nouvelle consultation</h3>
    <a class="btn btn-outline-secondary" href="<?= htmlspecialchars(($basePath ?? '/') . '/consultations') ?>">Retour</a>
  </div>
  <div class="card dashboard-card">
    <div class="card-body">
      <form method="post" action="<?= htmlspecialchars(($basePath ?? '/') . '/consultations/store') ?>">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken ?? '') ?>">
        <div class="row g-3">
          <div class="col-12"><h5 class="mb-2">Informations administratives</h5></div>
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
          <div class="col-md-3">
            <label class="form-label">Date</label>
            <input type="date" name="date_consultation" class="form-control">
          </div>
          <div class="col-md-3">
            <label class="form-label">Heure</label>
            <input type="time" name="heure_consultation" class="form-control">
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
              <input name="departement" class="form-control" placeholder="Cardiologie, Urgences, ...">
            <?php endif; ?>
          </div>

          <div class="col-12 mt-3"><h5 class="mb-2">Motif de consultation</h5></div>
          <div class="col-md-8">
            <label class="form-label">Motif principal</label>
            <textarea name="motif" class="form-control" rows="3" required></textarea>
          </div>
          <div class="col-md-4">
            <label class="form-label">Contexte</label>
            <input name="contexte" class="form-control" placeholder="Première, suivi, post-op...">
          </div>

          <div class="col-12 mt-3"><h5 class="mb-2">Antécédents médicaux</h5></div>
          <div class="col-md-4"><label class="form-label">Antécédents personnels</label><textarea name="antecedents_personnels" class="form-control" rows="3"></textarea></div>
          <div class="col-md-4"><label class="form-label">Antécédents familiaux</label><textarea name="antecedents_familiaux" class="form-control" rows="3"></textarea></div>
          <div class="col-md-4"><label class="form-label">Habitudes de vie</label><textarea name="habitudes" class="form-control" rows="3" placeholder="Tabac, alcool, activité..."></textarea></div>

          <div class="col-12 mt-3"><h5 class="mb-2">Examen clinique</h5></div>
          <div class="col-md-12">
            <label class="form-label">Observations</label>
            <textarea name="observations" class="form-control" rows="3"></textarea>
          </div>
          <div class="col-md-6">
            <label class="form-label">Tension artérielle</label>
            <input name="tension" class="form-control" placeholder="Ex: 120/80 mmHg">
          </div>
          <div class="col-md-6">
            <label class="form-label">Température</label>
            <input name="temperature" class="form-control" placeholder="Ex: 37.2 °C">
          </div>
          <div class="col-md-6">
            <label class="form-label">Fréquence cardiaque</label>
            <input name="frequence_cardiaque" class="form-control" placeholder="Ex: 72 bpm">
          </div>
          <div class="col-md-6">
            <label class="form-label">Saturation O₂</label>
            <input name="saturation_o2" class="form-control" placeholder="Ex: 98 %">
          </div>
          <div class="col-md-12">
            <label class="form-label">Examens complémentaires</label>
            <textarea name="examens_complementaires" class="form-control" rows="3" placeholder="Laboratoire, imagerie..."></textarea>
          </div>

          <div class="col-12 mt-3"><h5 class="mb-2">Diagnostic et plan de soins</h5></div>
          <div class="col-md-6"><label class="form-label">Diagnostic</label><input name="diagnostic" class="form-control"></div>
          <div class="col-md-6"><label class="form-label">Prochain rendez-vous</label><div class="d-flex gap-2"><input type="date" name="prochain_rdv_date" class="form-control"><input type="time" name="prochain_rdv_time" class="form-control"></div></div>
          <div class="col-md-6"><label class="form-label">Prescriptions</label><textarea name="prescriptions" class="form-control" rows="3"></textarea></div>
          <div class="col-md-6"><label class="form-label">Conseils</label><textarea name="conseils" class="form-control" rows="3"></textarea></div>

          <div class="col-12 mt-3"><h5 class="mb-2">Conclusion et signature</h5></div>
          <div class="col-md-8"><label class="form-label">Résumé</label><textarea name="resume" class="form-control" rows="3"></textarea></div>
          <div class="col-md-4"><label class="form-label">Signature du médecin</label><input class="form-control" value="<?= htmlspecialchars($doctorSignature ?? '') ?>" disabled></div>
        </div>
        <div class="mt-3 d-flex justify-content-end gap-2">
          <button class="btn btn-primary" type="submit"><i class="fas fa-save me-2"></i>Enregistrer</button>
        </div>
      </form>
    </div>
  </div>
</div>
