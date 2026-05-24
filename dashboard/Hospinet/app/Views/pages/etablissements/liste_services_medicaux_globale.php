<?php
$pageTitle = 'Liste des Services Médicaux - HospiNet';
?>

<div class="container-fluid py-4">
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-2">Services Médicaux</h1>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a href="<?= $basePath ?? '/' ?>/dashboard">Tableau de bord</a></li>
                            <li class="breadcrumb-item active">Services médicaux</li>
                        </ol>
                    </nav>
                </div>
                <div>
                    <a href="<?= $basePath ?? '/' ?>/dashboard" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-2"></i>Retour au tableau de bord
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Statistiques -->
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card border-primary">
                <div class="card-body text-center">
                    <h3 class="text-primary mb-1"><?= $totalServices ?? 0 ?></h3>
                    <p class="text-muted mb-0">Services médicaux au total</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-info">
                <div class="card-body text-center">
                    <h3 class="text-info mb-1"><?= count($etablissementsCount ?? []) ?></h3>
                    <p class="text-muted mb-0">Établissements concernés</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-success">
                <div class="card-body text-center">
                    <?php 
                    $totalCapacite = array_sum(array_column($servicesMedicaux ?? [], 'capacite_lits'));
                    ?>
                    <h3 class="text-success mb-1"><?= $totalCapacite ?></h3>
                    <p class="text-muted mb-0">Lits disponibles</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Filtres -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label for="filterEtablissement" class="form-label">Filtrer par établissement</label>
                            <select id="filterEtablissement" class="form-select">
                                <option value="">Tous les établissements</option>
                                <?php foreach ($etablissementsCount ?? [] as $etablissement => $count): ?>
                                <option value="<?= htmlspecialchars($etablissement) ?>"><?= htmlspecialchars($etablissement) ?> (<?= $count ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="filterType" class="form-label">Filtrer par type</label>
                            <select id="filterType" class="form-select">
                                <option value="">Tous les types</option>
                                <option value="Consultation">Consultation</option>
                                <option value="Hospitalisation">Hospitalisation</option>
                                <option value="Urgences">Urgences</option>
                                <option value="Imagerie">Imagerie</option>
                                <option value="Laboratoire">Laboratoire</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="searchService" class="form-label">Rechercher</label>
                            <input type="text" id="searchService" class="form-control" placeholder="Nom du service...">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tableau des services médicaux -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-white">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-procedures me-2"></i>Liste des services médicaux
                    </h5>
                </div>
                <div class="card-body">
                    <?php if (!empty($servicesMedicaux)): ?>
                    <div class="table-responsive">
                        <table class="table table-hover" id="servicesTable">
                            <thead class="table-light">
                                <tr>
                                    <th>Nom du service</th>
                                    <th>Établissement</th>
                                    <th>Bâtiment</th>
                                    <th>Type</th>
                                    <th>Capacité (lits)</th>
                                    <th>Responsable</th>
                                    <th>Statut</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($servicesMedicaux as $service): ?>
                                <tr class="service-row" 
                                    data-etablissement="<?= htmlspecialchars($service['etablissement_nom']) ?>"
                                    data-type="<?= htmlspecialchars($service['type_service']) ?>">
                                    <td>
                                        <strong><?= htmlspecialchars($service['nom_service']) ?></strong>
                                    </td>
                                    <td>
                                        <span class="badge bg-primary"><?= htmlspecialchars($service['etablissement_nom']) ?></span>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars($service['batiment_nom'] ?? 'Non assigné') ?>
                                    </td>
                                    <td>
                                        <span class="badge bg-info"><?= htmlspecialchars($service['type_service']) ?></span>
                                    </td>
                                    <td>
                                        <span class="badge bg-success"><?= intval($service['capacite_lits']) ?></span>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars($service['responsable'] ?? 'Non assigné') ?>
                                    </td>
                                    <td>
                                        <?php if ($service['statut'] === 'Actif'): ?>
                                            <span class="badge bg-success">Actif</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Inactif</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm" role="group">
                                            <a href="<?= $basePath ?? '/' ?>/hopital/<?= $service['id_etablissement'] ?>/services-medicaux" 
                                               class="btn btn-outline-primary" title="Voir détails">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="<?= $basePath ?? '/' ?>/hopital/<?= $service['id_etablissement'] ?>/structure" 
                                               class="btn btn-outline-info" title="Structure établissement">
                                                <i class="fas fa-building"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="mt-3">
                        <p class="text-muted mb-0">
                            <i class="fas fa-info-circle me-1"></i>
                            Affichage de <?= count($servicesMedicaux) ?> services médicaux sur <?= $totalServices ?? 0 ?> au total
                        </p>
                    </div>
                    <?php else: ?>
                    <div class="text-center py-5">
                        <i class="fas fa-procedures fa-3x text-muted mb-3"></i>
                        <h5 class="text-muted">Aucun service médical trouvé</h5>
                        <p class="text-muted">Il n'y a actuellement aucun service médical enregistré dans le système.</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Filtrage des services
    const filterEtablissement = document.getElementById('filterEtablissement');
    const filterType = document.getElementById('filterType');
    const searchService = document.getElementById('searchService');
    const serviceRows = document.querySelectorAll('.service-row');

    function filterServices() {
        const etablissementValue = filterEtablissement.value.toLowerCase();
        const typeValue = filterType.value.toLowerCase();
        const searchValue = searchService.value.toLowerCase();

        serviceRows.forEach(row => {
            const etablissement = row.dataset.etablissement.toLowerCase();
            const type = row.dataset.type.toLowerCase();
            const serviceName = row.querySelector('td:first-child strong').textContent.toLowerCase();

            const etablissementMatch = !etablissementValue || etablissement.includes(etablissementValue);
            const typeMatch = !typeValue || type.includes(typeValue);
            const searchMatch = !searchValue || serviceName.includes(searchValue);

            if (etablissementMatch && typeMatch && searchMatch) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    }

    filterEtablissement.addEventListener('change', filterServices);
    filterType.addEventListener('change', filterServices);
    searchService.addEventListener('input', filterServices);
});
</script>