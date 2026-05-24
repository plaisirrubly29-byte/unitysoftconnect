<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-12 col-md-8 col-lg-6">
                    <div class="card dashboard-card mb-4 border-info w-100" style="min-height: 60vh; max-width: 900px; margin: 0 auto; display: flex; flex-direction: column; justify-content: center; align-items: stretch;">
                <div class="card-header bg-info text-white">
                    <h4 class="mb-0"><i class="fas fa-user me-2"></i>Profil Utilisateur</h4>
                </div>
                <div class="card-body">
                    <div class="accordion" id="profileAccordion">
                        <?php if (!empty($userSession)): ?>
                        <div class="accordion-item">
                            <h2 class="accordion-header" id="headingSession">
                                <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#collapseSession" aria-expanded="true" aria-controls="collapseSession">
                                    Informations de connexion
                                </button>
                            </h2>
                            <div id="collapseSession" class="accordion-collapse collapse show" aria-labelledby="headingSession" data-bs-parent="#profileAccordion">
                                <div class="accordion-body">
                                    <ul class="list-group mb-2">
                                        <li class="list-group-item"><strong>Nom d'utilisateur :</strong> <?= htmlspecialchars($userSession['username']) ?></li>
                                        <li class="list-group-item"><strong>Email :</strong> <?= htmlspecialchars($userSession['email']) ?></li>
                                        <li class="list-group-item"><strong>Rôle :</strong> <?= htmlspecialchars($userSession['role']) ?></li>
                                        <li class="list-group-item"><strong>IP :</strong> <?= htmlspecialchars($userSession['ip']) ?></li>
                                        <li class="list-group-item"><strong>Agent :</strong> <?= htmlspecialchars($userSession['user_agent']) ?></li>
                                        <li class="list-group-item"><strong>Date de connexion :</strong> <?= date('d/m/Y H:i:s', $userSession['login_time']) ?></li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                        <?php if (!empty($userDetails)): ?>
                        <div class="accordion-item">
                            <h2 class="accordion-header" id="headingDetails">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseDetails" aria-expanded="false" aria-controls="collapseDetails">
                                    Détails du compte
                                </button>
                            </h2>
                            <div id="collapseDetails" class="accordion-collapse collapse" aria-labelledby="headingDetails" data-bs-parent="#profileAccordion">
                                <div class="accordion-body">
                                    <ul class="list-group">
                                        <?php foreach ($userDetails as $key => $value): ?>
                                            <li class="list-group-item"><strong><?= htmlspecialchars($key) ?> :</strong> <?= htmlspecialchars($value ?? 'null') ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
