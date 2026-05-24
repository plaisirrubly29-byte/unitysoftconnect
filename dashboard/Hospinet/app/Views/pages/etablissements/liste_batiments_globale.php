<?php
$pageTitle = 'Liste des Bâtiments - HospiNet';
?>

<div class="container-fluid py-4">
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-2">Bâtiments</h1>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a href="<?= $basePath ?? '/' ?>/dashboard">Tableau de bord</a></li>
                            <li class="breadcrumb-item active">Bâtiments</li>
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
                    <h3 class="text-primary mb-1"><?= $totalBatiments ?? 0 ?></h3>
                    <p class="text-muted mb-0">Bâtiments au total</p>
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
            <div class="card border-warning">
                <div class="card-body text-center">
                    <?php 
                    $totalCapacite = array_sum(array_column($batiments ?? [], 'capacite'));
                    ?>
                    <h3 class="text-warning mb-1"><?= $totalCapacite ?></h3>
                    <p class="text-muted mb-0">Capacité totale</p>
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
                                <option value="Bloc opératoire">Bloc opératoire</option>
                                <option value="Service">Service</option>
                                <option value="Unité">Unité</option>
                                <option value="Pôle">Pôle</option>
                                <option value="Autre">Autre</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="searchBatiment" class="form-label">Rechercher</label>
                            <input type="text" id="searchBatiment" class="form-control" placeholder="Nom du bâtiment...">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Grille des bâtiments -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-white">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-building me-2"></i>Liste des bâtiments
                    </h5>
                </div>
                <div class="card-body">
                    <?php if (!empty($batiments)): ?>
                    <div class="row g-4" id="batimentsContainer">
                        <?php foreach ($batiments as $batiment): ?>
                        <div class="col-lg-6 col-xl-4 batiment-card" 
                             data-etablissement="<?= htmlspecialchars($batiment['etablissement_nom']) ?>"
                             data-type="<?= htmlspecialchars($batiment['type_infrastructure']) ?>">
                            <div class="card h-100 border-0 shadow-sm hover-shadow">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-start mb-3">
                                        <div>
                                            <h5 class="card-title mb-1"><?= htmlspecialchars($batiment['nom_infrastructure']) ?></h5>
                                            <span class="badge bg-primary"><?= htmlspecialchars($batiment['etablissement_nom']) ?></span>
                                        </div>
                                        <?php if ($batiment['statut'] === 'Actif'): ?>
                                            <span class="badge bg-success">Actif</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Inactif</span>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <p class="text-muted small mb-1">
                                            <i class="fas fa-tag me-1"></i>
                                            <strong>Type:</strong> <?= htmlspecialchars($batiment['type_infrastructure']) ?>
                                        </p>
                                        <p class="text-muted small mb-1">
                                            <i class="fas fa-user me-1"></i>
                                            <strong>Responsable:</strong> <?= htmlspecialchars($batiment['responsable'] ?? 'Non assigné') ?>
                                        </p>
                                        <p class="text-muted small mb-0">
                                            <i class="fas fa-users me-1"></i>
                                            <strong>Capacité:</strong> <?= intval($batiment['capacite']) ?> personnes
                                        </p>
                                    </div>
                                    
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div class="btn-group btn-group-sm" role="group">
                                            <a href="<?= $basePath ?? '/' ?>/hopital/<?= $batiment['id_etablissement'] ?>/structure" 
                                               class="btn btn-outline-primary" title="Voir structure">
                                                <i class="fas fa-building"></i>
                                            </a>
                                            <a href="<?= $basePath ?? '/' ?>/hopital/<?= $batiment['id_etablissement'] ?>/create-service-medical" 
                                               class="btn btn-outline-success" title="Ajouter service">
                                                <i class="fas fa-plus"></i>
                                            </a>
                                        </div>
                                        <small class="text-muted">
                                            ID: <?= $batiment['id_infrastructure'] ?>
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <div class="mt-3">
                        <p class="text-muted mb-0">
                            <i class="fas fa-info-circle me-1"></i>
                            Affichage de <?= count($batiments) ?> bâtiments sur <?= $totalBatiments ?? 0 ?> au total
                        </p>
                    </div>
                    <?php else: ?>
                    <div class="text-center py-5">
                        <i class="fas fa-building fa-3x text-muted mb-3"></i>
                        <h5 class="text-muted">Aucun bâtiment trouvé</h5>
                        <p class="text-muted">Il n'y a actuellement aucun bâtiment enregistré dans le système.</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.hover-shadow:hover {
    box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15) !important;
    transform: translateY(-2px);
    transition: all 0.2s ease-in-out;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Filtrage des bâtiments
    const filterEtablissement = document.getElementById('filterEtablissement');
    const filterType = document.getElementById('filterType');
    const searchBatiment = document.getElementById('searchBatiment');
    const batimentCards = document.querySelectorAll('.batiment-card');

    function filterBatiments() {
        const etablissementValue = filterEtablissement.value.toLowerCase();
        const typeValue = filterType.value.toLowerCase();
        const searchValue = searchBatiment.value.toLowerCase();

        batimentCards.forEach(card => {
            const etablissement = card.dataset.etablissement.toLowerCase();
            const type = card.dataset.type.toLowerCase();
            const batimentName = card.querySelector('.card-title').textContent.toLowerCase();

            const etablissementMatch = !etablissementValue || etablissement.includes(etablissementValue);
            const typeMatch = !typeValue || type.includes(typeValue);
            const searchMatch = !searchValue || batimentName.includes(searchValue);

            if (etablissementMatch && typeMatch && searchMatch) {
                card.style.display = '';
            } else {
                card.style.display = 'none';
            }
        });
    }

    filterEtablissement.addEventListener('change', filterBatiments);
    filterType.addEventListener('change', filterBatiments);
    searchBatiment.addEventListener('input', filterBatiments);
});
</script>