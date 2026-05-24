<?php
$pageTitle = 'Sélection Hôpital - Administration';
?>
<div class="container-fluid py-4">
    <style>
        @media (max-width: 768px) {
            .card-header .h3, .card-title { font-size: 1.2rem; }
            .card-body { padding: 1rem; }
        }
        .dashboard-card-modern { border-radius: 1rem; border: none; box-shadow: 0 2px 8px rgba(40,167,69,0.08); }
        .dashboard-card-modern .card-header { background: #f8f9fa; border-bottom: 1px solid #e9ecef; }
        .dashboard-card-modern .card-title { color: #28A745; font-weight: 600; }
        
        /* Styles pour les cartes d'établissements */
        .hospital-card {
            transition: all 0.3s ease;
            cursor: pointer;
            border: 2px solid transparent;
        }
        .hospital-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(40,167,69,0.15) !important;
            border-color: #28A745;
        }
        .icon-container {
            transition: all 0.3s ease;
        }
        .hospital-card:hover .icon-container {
            transform: scale(1.1);
        }
        
        /* Badge de statistiques */
        .stat-badge {
            background: rgba(40,167,69,0.1);
            color: #28A745;
            padding: 0.25rem 0.75rem;
            border-radius: 0.5rem;
            font-size: 0.85rem;
            font-weight: 600;
        }
    </style>
    
    <!-- En-tête -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <h1 class="h3 mb-0">
                        <i class="fas fa-hospital text-primary me-2"></i>
                        Sélection de l'Hôpital
                    </h1>
                    <p class="text-muted mb-0">Choisissez l'établissement dont vous souhaitez gérer l'administration</p>
                </div>
                <a href="<?= htmlspecialchars(($basePath ?? '/') . '/users/admin-selection') ?>" class="btn btn-outline-success">
                    <i class="fas fa-arrow-left me-2"></i>Retour à la sélection
                </a>
            </div>
        </div>
    </div>

    <!-- Statistiques globales -->
    <div class="row mb-4">
        <div class="col-md-3 col-sm-6 mb-3">
            <div class="card dashboard-card-modern">
                <div class="card-body text-center">
                    <div class="icon-container bg-primary rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3" 
                         style="width: 50px; height: 50px;">
                        <i class="fas fa-hospital text-white fs-5"></i>
                    </div>
                    <h3 class="mb-0 text-primary"><?= count($etablissements) ?></h3>
                    <p class="text-muted mb-0 small">Établissements</p>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6 mb-3">
            <div class="card dashboard-card-modern">
                <div class="card-body text-center">
                    <div class="icon-container bg-success rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3" 
                         style="width: 50px; height: 50px;">
                        <i class="fas fa-users text-white fs-5"></i>
                    </div>
                    <h3 class="mb-0 text-success"><?= array_sum(array_column($etablissements, 'admin_count')) ?></h3>
                    <p class="text-muted mb-0 small">Administrateurs</p>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6 mb-3">
            <div class="card dashboard-card-modern">
                <div class="card-body text-center">
                    <div class="icon-container bg-info rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3" 
                         style="width: 50px; height: 50px;">
                        <i class="fas fa-map-marker-alt text-white fs-5"></i>
                    </div>
                    <h3 class="mb-0 text-info"><?= count(array_unique(array_column($etablissements, 'ville'))) ?></h3>
                    <p class="text-muted mb-0 small">Villes</p>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6 mb-3">
            <div class="card dashboard-card-modern">
                <div class="card-body text-center">
                    <div class="icon-container bg-warning rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3" 
                         style="width: 50px; height: 50px;">
                        <i class="fas fa-building text-white fs-5"></i>
                    </div>
                    <h3 class="mb-0 text-warning"><?= count(array_unique(array_column($etablissements, 'type'))) ?></h3>
                    <p class="text-muted mb-0 small">Types</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Barre de recherche et filtres -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card dashboard-card-modern">
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="input-group">
                                <span class="input-group-text bg-light">
                                    <i class="fas fa-search text-muted"></i>
                                </span>
                                <input type="text" class="form-control" id="searchInput" placeholder="Rechercher un établissement (nom, ville, téléphone...)">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <select class="form-select" id="filterType">
                                <option value="">Tous les types</option>
                                <?php 
                                $types = array_unique(array_column($etablissements, 'type'));
                                foreach ($types as $type): 
                                    if (!empty($type)):
                                ?>
                                <option value="<?= htmlspecialchars($type) ?>"><?= htmlspecialchars($type) ?></option>
                                <?php 
                                    endif;
                                endforeach; 
                                ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <select class="form-select" id="filterVille">
                                <option value="">Toutes les villes</option>
                                <?php 
                                $villes = array_unique(array_column($etablissements, 'ville'));
                                sort($villes);
                                foreach ($villes as $ville): 
                                    if (!empty($ville)):
                                ?>
                                <option value="<?= htmlspecialchars($ville) ?>"><?= htmlspecialchars($ville) ?></option>
                                <?php 
                                    endif;
                                endforeach; 
                                ?>
                            </select>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Liste des établissements -->
    <div class="row" id="hospitalList">
        <?php if (empty($etablissements)): ?>
        <div class="col-12">
            <div class="card dashboard-card-modern">
                <div class="card-body text-center py-5">
                    <i class="fas fa-hospital fa-3x text-muted mb-3"></i>
                    <h5 class="text-muted">Aucun établissement disponible</h5>
                    <p class="text-muted">Veuillez d'abord créer des établissements dans le système.</p>
                    <a href="<?= htmlspecialchars(($basePath ?? '/') . '/etablissements/create') ?>" class="btn btn-success mt-3">
                        <i class="fas fa-plus me-2"></i>Créer un établissement
                    </a>
                </div>
            </div>
        </div>
        <?php else: ?>
            <?php foreach ($etablissements as $etablissement): ?>
            <div class="col-lg-4 col-md-6 mb-4 hospital-item" 
                 data-name="<?= htmlspecialchars(strtolower($etablissement['nom'])) ?>"
                 data-ville="<?= htmlspecialchars(strtolower($etablissement['ville'] ?? '')) ?>"
                 data-type="<?= htmlspecialchars($etablissement['type'] ?? '') ?>"
                 data-tel="<?= htmlspecialchars($etablissement['telephone'] ?? '') ?>">
                <div class="card hospital-card border-0 shadow-sm h-100">
                    <div class="card-body p-4">
                        <!-- En-tête de la carte -->
                        <div class="d-flex align-items-start mb-3">
                            <div class="icon-container bg-primary rounded-circle d-flex align-items-center justify-content-center me-3" 
                                 style="width: 60px; height: 60px; min-width: 60px;">
                                <i class="fas fa-hospital text-white fs-4"></i>
                            </div>
                            <div class="flex-grow-1">
                                <h5 class="card-title fw-bold text-dark mb-2">
                                    <?= htmlspecialchars($etablissement['nom']) ?>
                                </h5>
                                <?php if (!empty($etablissement['type'])): ?>
                                <span class="badge bg-light text-primary border border-primary">
                                    <i class="fas fa-building me-1"></i>
                                    <?= htmlspecialchars($etablissement['type']) ?>
                                </span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Informations détaillées -->
                        <div class="mb-3">
                            <?php if (!empty($etablissement['ville'])): ?>
                            <div class="d-flex align-items-center mb-2">
                                <i class="fas fa-map-marker-alt text-muted me-2" style="width: 20px;"></i>
                                <span class="text-muted"><?= htmlspecialchars($etablissement['ville']) ?></span>
                            </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($etablissement['telephone'])): ?>
                            <div class="d-flex align-items-center mb-2">
                                <i class="fas fa-phone text-muted me-2" style="width: 20px;"></i>
                                <span class="text-muted"><?= htmlspecialchars($etablissement['telephone']) ?></span>
                            </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($etablissement['code_postal'])): ?>
                            <div class="d-flex align-items-center mb-2">
                                <i class="fas fa-mail-bulk text-muted me-2" style="width: 20px;"></i>
                                <span class="text-muted"><?= htmlspecialchars($etablissement['code_postal']) ?></span>
                            </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($etablissement['email'])): ?>
                            <div class="d-flex align-items-center">
                                <i class="fas fa-envelope text-muted me-2" style="width: 20px;"></i>
                                <span class="text-muted small"><?= htmlspecialchars($etablissement['email']) ?></span>
                            </div>
                            <?php endif; ?>
                        </div>

                        <!-- Statistiques -->
                        <div class="border-top pt-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-muted small">
                                    <i class="fas fa-users-cog me-1"></i>
                                    Administrateurs
                                </span>
                                <span class="stat-badge">
                                    <i class="fas fa-user-shield me-1"></i>
                                    <?= $etablissement['admin_count'] ?? 0 ?>
                                </span>
                            </div>
                        </div>

                        <!-- Bouton d'action -->
                        <div class="mt-3">
                            <a href="/dashboard/Hospinet/users/admin/hospital/<?= $etablissement['id_etablissement'] ?>" 
                               class="btn btn-success w-100"
                               role="button">
                                <i class="fas fa-arrow-right me-2"></i>
                                Gérer cet établissement
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- Message si aucun résultat -->
    <div class="row d-none" id="noResults">
        <div class="col-12">
            <div class="card dashboard-card-modern">
                <div class="card-body text-center py-5">
                    <i class="fas fa-search fa-3x text-muted mb-3"></i>
                    <h5 class="text-muted">Aucun résultat trouvé</h5>
                    <p class="text-muted">Essayez de modifier vos critères de recherche ou de filtrage.</p>
                    <button class="btn btn-outline-success" onclick="resetFilters()">
                        <i class="fas fa-redo me-2"></i>Réinitialiser les filtres
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // Système de recherche et de filtrage
    document.addEventListener('DOMContentLoaded', function() {
        const searchInput = document.getElementById('searchInput');
        const filterType = document.getElementById('filterType');
        const filterVille = document.getElementById('filterVille');
        const hospitalItems = document.querySelectorAll('.hospital-item');
        const hospitalList = document.getElementById('hospitalList');
        const noResults = document.getElementById('noResults');

        function filterHospitals() {
            const searchTerm = searchInput.value.toLowerCase();
            const selectedType = filterType.value;
            const selectedVille = filterVille.value;
            let visibleCount = 0;

            hospitalItems.forEach(item => {
                const name = item.getAttribute('data-name');
                const ville = item.getAttribute('data-ville');
                const type = item.getAttribute('data-type');
                const tel = item.getAttribute('data-tel');

                // Vérifier la recherche textuelle
                const matchesSearch = !searchTerm || 
                    name.includes(searchTerm) || 
                    ville.includes(searchTerm) || 
                    tel.includes(searchTerm);

                // Vérifier le filtre type
                const matchesType = !selectedType || type === selectedType;

                // Vérifier le filtre ville
                const matchesVille = !selectedVille || ville === selectedVille.toLowerCase();

                // Afficher ou masquer
                if (matchesSearch && matchesType && matchesVille) {
                    item.style.display = '';
                    visibleCount++;
                } else {
                    item.style.display = 'none';
                }
            });

            // Afficher message si aucun résultat
            if (visibleCount === 0) {
                hospitalList.classList.add('d-none');
                noResults.classList.remove('d-none');
            } else {
                hospitalList.classList.remove('d-none');
                noResults.classList.add('d-none');
            }
        }

        // Événements
        searchInput?.addEventListener('input', filterHospitals);
        filterType?.addEventListener('change', filterHospitals);
        filterVille?.addEventListener('change', filterHospitals);
    });

    function resetFilters() {
        document.getElementById('searchInput').value = '';
        document.getElementById('filterType').value = '';
        document.getElementById('filterVille').value = '';
        
        // Re-filtrer pour tout afficher
        const event = new Event('input');
        document.getElementById('searchInput').dispatchEvent(event);
    }

    // Animation au survol
    document.addEventListener('DOMContentLoaded', function() {
        const cards = document.querySelectorAll('.hospital-card');
        
        cards.forEach(card => {
            // Ajouter les effets visuels
            card.addEventListener('mouseenter', function() {
                this.style.borderColor = '#28A745';
            });
            
            card.addEventListener('mouseleave', function() {
                this.style.borderColor = 'transparent';
            });
            
            // Rendre toute la carte cliquable en déclenchant le clic sur le lien
            card.addEventListener('click', function(e) {
                // Ne pas déclencher si on clique sur le lien lui-même
                if (e.target.tagName !== 'A' && !e.target.closest('a')) {
                    const link = this.querySelector('a.btn');
                    if (link) {
                        link.click();
                    }
                }
            });
        });
    });
</script>
