<?php
session_start();

// Vérifier si l'utilisateur est connecté en tant qu'agent ou secrétaire
// Accept both 'secretaire' and 'secrétaire' for backward compatibility
if (!isset($_SESSION['user_id']) || 
    ($_SESSION['user_role'] !== 'agent' && $_SESSION['user_role'] !== 'secretaire' && $_SESSION['user_role'] !== 'secrétaire')) {
    header('Location: ../');
    exit;
}

require_once __DIR__ . '/../app/config/config.php';
require_once __DIR__ . '/../app/config/Database.php';

// Initialiser la connexion à la base de données
$conn = getPDO();

// Récupérer l'ID de la compagnie de l'agent
$agentCompany = null;
try {
    $stmt = $conn->prepare("SELECT u.*, c.id_compagnie, c.nom as company_name FROM utilisateur u LEFT JOIN compagnie c ON u.id_compagnie = c.id_compagnie WHERE u.id_utilisateur = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $agentCompany = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$agentCompany || empty($agentCompany['id_compagnie'])) {
        header('Location: agent_dashboard.php');
        exit;
    }
    
    $company_id = $agentCompany['id_compagnie'];
    $secretary_id = $_SESSION['user_id']; // ID du secrétaire qui fait la réservation
} catch (Exception $e) {
    header('Location: dashboard.php');
    exit;
}

$nom = htmlspecialchars($_SESSION['user_nom'] ?? 'Agent');
$companyName = htmlspecialchars($agentCompany['company_name'] ?? 'Compagnie');

// Variables pour les messages
$message = '';
$messageType = '';

// Traitement du formulaire de réservation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['make_reservation'])) {
    // Only secretaries can create reservations
    if ($_SESSION['user_role'] !== 'secretaire' && $_SESSION['user_role'] !== 'secrétaire') {
        $message = 'Seuls les secrétaires peuvent créer des réservations.';
        $messageType = 'error';
    } else {
        $id_trajet = intval($_POST['id_trajet']);
        $id_horaire = intval($_POST['id_horaire']);
        $id_siege = intval($_POST['id_siege']);
        $passenger_name = trim($_POST['passenger_name']);
        $passenger_email = trim($_POST['passenger_email']);
        
        // Validation
        if (empty($id_trajet) || empty($id_horaire) || empty($id_siege) || empty($passenger_name) || empty($passenger_email)) {
            $message = 'Veuillez renseigner tous les champs requis.';
            $messageType = 'error';
        } elseif (strlen($passenger_name) < 2 || strlen($passenger_name) > 100) {
            $message = 'Le nom du passager doit contenir entre 2 et 100 caractères.';
            $messageType = 'error';
        } elseif (!preg_match('/^[a-zA-ZàáâãäåçèéêëìíîïðòóôõöùúûüýÿÀÁÂÃÄÅÇÈÉÊËÌÍÎÏÐÒÓÔÕÖÙÚÛÜÝŸ\s-]+$/', $passenger_name)) {
            $message = 'Le nom du passager ne doit contenir que des lettres, espaces, tirets et accents.';
            $messageType = 'error';
        } elseif (!filter_var($passenger_email, FILTER_VALIDATE_EMAIL)) {
            $message = 'Format d\'email invalide.';
            $messageType = 'error';
        } else {
            try {
                // Vérifier que le trajet appartient à la compagnie de l'agent
                $stmt = $conn->prepare("SELECT COUNT(*) as count FROM trajet WHERE id_trajet = ? AND id_compagnie = ?");
                $stmt->execute([$id_trajet, $company_id]);
                $result = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($result['count'] == 0) {
                    $message = 'Trajet non autorisé.';
                    $messageType = 'error';
                } else {
                    // Vérifier que l'horaire appartient au trajet et à la compagnie
                    $stmt = $conn->prepare("SELECT h.id_horaire FROM horaire h JOIN trajet t ON h.id_trajet = t.id_trajet WHERE h.id_horaire = ? AND h.id_trajet = ? AND t.id_compagnie = ?");
                    $stmt->execute([$id_horaire, $id_trajet, $company_id]);
                    $horaire = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    if (!$horaire) {
                        $message = 'Horaire non autorisé.';
                        $messageType = 'error';
                    } else {
                        // Vérifier si le siège est disponible
                        $stmt = $conn->prepare("SELECT ps.statut FROM poste_siege ps JOIN affectation a ON ps.id_vehicule = a.id_vehicule WHERE ps.id_siege = ? AND a.id_trajet = ?");
                        $stmt->execute([$id_siege, $id_trajet]);
                        $seat = $stmt->fetch(PDO::FETCH_ASSOC);
                        
                        if (!$seat) {
                            $message = 'Siège non trouvé.';
                            $messageType = 'error';
                        } elseif ($seat['statut'] !== 'libre') {
                            $message = 'Ce siège n\'est plus disponible.';
                            $messageType = 'error';
                        } else {
                            // Créer un utilisateur temporaire pour le passager
                            $temp_password = password_hash('temp123', PASSWORD_DEFAULT);
                            $stmt = $conn->prepare("INSERT INTO utilisateur (nom, email, mot_de_passe, rôle, statut) VALUES (?, ?, ?, 'passager', 1)");
                            $stmt->execute([$passenger_name, $passenger_email, $temp_password]);
                            $passenger_id = $conn->lastInsertId();
                            
                            // Créer la réservation avec l'ID du secrétaire
                            $stmt = $conn->prepare("INSERT INTO reservation (id_utilisateur, id_trajet, id_siege, id_secretaire) VALUES (?, ?, ?, ?)");
                            $stmt->execute([$passenger_id, $id_trajet, $id_siege, $secretary_id]);
                            
                            // Mettre à jour le statut du siège
                            $stmt = $conn->prepare("UPDATE poste_siege SET statut = 'réservé' WHERE id_siege = ?");
                            $stmt->execute([$id_siege]);
                            
                            $message = 'Réservation effectuée avec succès.';
                            $messageType = 'success';
                        }
                    }
                }
            } catch (Exception $e) {
                $message = 'Erreur lors de la réservation : ' . $e->getMessage();
                $messageType = 'error';
            }
        }
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['modify_reservation'])) {
    // Handle reservation modification
    // Only secretaries can modify reservations
    if ($_SESSION['user_role'] !== 'secretaire' && $_SESSION['user_role'] !== 'secrétaire') {
        $message = 'Seuls les secrétaires peuvent modifier des réservations.';
        $messageType = 'error';
    } else {
        $reservation_id = intval($_POST['reservation_id']);
        $new_seat_id = intval($_POST['new_seat_id']);
        
        if (empty($reservation_id) || empty($new_seat_id)) {
            $message = 'Informations de réservation incomplètes.';
            $messageType = 'error';
        } else {
            try {
                // Get reservation details including departure time
                $stmt = $conn->prepare("SELECT r.*, h.heure_depart, h.date, t.id_compagnie
                                       FROM reservation r
                                       JOIN trajet t ON r.id_trajet = t.id_trajet
                                       JOIN horaire h ON t.id_trajet = h.id_trajet
                                       WHERE r.id_reservation = ?");
                $stmt->execute([$reservation_id]);
                $reservation = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if (!$reservation) {
                    $message = 'Réservation non trouvée.';
                    $messageType = 'error';
                } elseif ($reservation['id_compagnie'] != $company_id) {
                    $message = 'Réservation non autorisée.';
                    $messageType = 'error';
                } else {
                    // Check if modification is allowed (24 hours before departure)
                    $departure_datetime = new DateTime($reservation['date'] . ' ' . $reservation['heure_depart']);
                    $current_datetime = new DateTime();
                    $interval = $current_datetime->diff($departure_datetime);
                    $hours_until_departure = ($interval->days * 24) + $interval->h;
                    
                    if ($departure_datetime < $current_datetime) {
                        $message = 'Impossible de modifier une réservation pour un trajet déjà effectué.';
                        $messageType = 'error';
                    } elseif ($hours_until_departure < 24) {
                        $message = 'Impossible de modifier une réservation moins de 24 heures avant le départ.';
                        $messageType = 'error';
                    } else {
                        // Check if the new seat is available
                        $stmt = $conn->prepare("SELECT statut FROM poste_siege WHERE id_siege = ?");
                        $stmt->execute([$new_seat_id]);
                        $new_seat = $stmt->fetch(PDO::FETCH_ASSOC);
                        
                        if (!$new_seat) {
                            $message = 'Nouveau siège non trouvé.';
                            $messageType = 'error';
                        } elseif ($new_seat['statut'] !== 'libre') {
                            $message = 'Le nouveau siège n\'est pas disponible.';
                            $messageType = 'error';
                        } else {
                            // Begin transaction
                            $conn->beginTransaction();
                            
                            try {
                                // Free the old seat
                                $stmt = $conn->prepare("UPDATE poste_siege SET statut = 'libre' WHERE id_siege = ?");
                                $stmt->execute([$reservation['id_siege']]);
                                
                                // Reserve the new seat
                                $stmt = $conn->prepare("UPDATE poste_siege SET statut = 'réservé' WHERE id_siege = ?");
                                $stmt->execute([$new_seat_id]);
                                
                                // Update the reservation with the new seat
                                $stmt = $conn->prepare("UPDATE reservation SET id_siege = ? WHERE id_reservation = ?");
                                $stmt->execute([$new_seat_id, $reservation_id]);
                                
                                // Commit transaction
                                $conn->commit();
                                
                                $message = 'Réservation modifiée avec succès.';
                                $messageType = 'success';
                            } catch (Exception $e) {
                                // Rollback transaction
                                $conn->rollback();
                                throw $e;
                            }
                        }
                    }
                }
            } catch (Exception $e) {
                $message = 'Erreur lors de la modification de la réservation : ' . $e->getMessage();
                $messageType = 'error';
            }
        }
    }
}

// Récupérer les trajets de la compagnie (tous les trajets de la compagnie)
$routes = [];
try {
    $stmt = $conn->prepare("SELECT t.*, v.type as bus_type, v.immatriculation, a.id_vehicule
                           FROM trajet t 
                           LEFT JOIN affectation a ON t.id_trajet = a.id_trajet 
                           LEFT JOIN vehicule v ON a.id_vehicule = v.id_vehicule 
                           WHERE t.id_compagnie = ? 
                           ORDER BY t.ville_depart, t.ville_arrivee");
    $stmt->execute([$company_id]);
    $routes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Filter to show only routes with vehicles assigned (as seats are in vehicles)
    $validRoutes = [];
    foreach ($routes as $route) {
        if ($route['id_vehicule']) {
            $validRoutes[] = $route;
        }
    }
    $routes = $validRoutes;
} catch (Exception $e) {
    $message = 'Erreur lors de la récupération des trajets : ' . $e->getMessage();
    $messageType = 'error';
}

// Récupérer les réservations avec les informations du secrétaire
$reservations = [];
try {
    $stmt = $conn->prepare("SELECT r.*, u.nom as passenger_name, t.ville_depart, t.ville_arrivee, v.immatriculation, ps.numero_siege, sec.nom as secretary_name
                           FROM reservation r
                           JOIN utilisateur u ON r.id_utilisateur = u.id_utilisateur
                           JOIN trajet t ON r.id_trajet = t.id_trajet
                           JOIN poste_siege ps ON r.id_siege = ps.id_siege
                           LEFT JOIN affectation a ON t.id_trajet = a.id_trajet
                           LEFT JOIN vehicule v ON a.id_vehicule = v.id_vehicule
                           LEFT JOIN utilisateur sec ON r.id_secretaire = sec.id_utilisateur
                           WHERE t.id_compagnie = ?
                           ORDER BY r.date_reservation DESC");
    $stmt->execute([$company_id]);
    $reservations = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $message = 'Erreur lors de la récupération des réservations : ' . $e->getMessage();
    $messageType = 'error';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="theme-color" content="#2c3e50">
    <title>Gestion des Réservations - <?php echo $nom; ?> - TransInter</title>
    <link rel="stylesheet" href="/Projet_Transport_Interrubain/public/assets/css/admin.css">
    <link rel="stylesheet" href="/Projet_Transport_Interrubain/public/assets/css/responsive.css">
    <link rel="stylesheet" href="/Projet_Transport_Interrubain/public/assets/css/high-dpi.css">
    <link rel="stylesheet" href="/Projet_Transport_Interrubain/public/assets/css/overflow-fix.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="dashboard-wrapper">
        <!-- Header avec menu toggle -->
        <header class="dashboard-header">
            <div class="header-logo">
                <img src="/Projet_Transport_Interrubain/app/core/Images/logo1.png" alt="TransInter Logo" class="logo-img">
            </div>
            <button class="menu-toggle" id="menuToggle">
                <i class="fas fa-bars"></i>
            </button>
        </header>

        <!-- Overlay pour mobile -->
        <div class="overlay" id="overlay"></div>

        <!-- Sidebar pour navigation -->
        <aside class="dashboard-sidebar" id="sidebar">
            <nav class="sidebar-nav">
                <?php 
                $dashboard_url = '/Projet_Transport_Interrubain/agent/agent_dashboard.php';
                if ($_SESSION['user_role'] === 'secretaire' || $_SESSION['user_role'] === 'secrétaire') {
                    $dashboard_url = '/Projet_Transport_Interrubain/agent/secretary_dashboard.php';
                }
                ?>
                <a href="<?php echo $dashboard_url; ?>">
                    <i class="fas fa-home"></i>
                    <span>Accueil</span>
                </a>
                <a href="/Projet_Transport_Interrubain/agent/manage_company.php">
                    <i class="fas fa-building"></i>
                    <span>Gestion de Compagnie</span>
                </a>
                <a href="/Projet_Transport_Interrubain/agent/manage_employees.php">
                    <i class="fas fa-users"></i>
                    <span>Gestion des Employés</span>
                </a>
                <a href="/Projet_Transport_Interrubain/agent/assign_bus.php">
                    <i class="fas fa-route"></i>
                    <span>Affectations</span>
                </a>
                <a href="/Projet_Transport_Interrubain/agent/search_trips.php">
                    <i class="fas fa-search"></i>
                    <span>Rechercher</span>
                </a>
                <a href="/Projet_Transport_Interrubain/agent/reports.php">
                    <i class="fas fa-chart-bar"></i>
                    <span>Rapports</span>
                </a>
                <a href="/Projet_Transport_Interrubain/agent/manage_reservations.php" class="active">
                    <i class="fas fa-ticket-alt"></i>
                    <span>Réservations</span>
                </a>
                
                <!-- Welcome message -->
                <div class="sidebar-welcome">
                    <div class="user-name">Bienvenue, <?php echo $nom; ?></div>
                    <div class="company-name"><?php echo $companyName; ?></div>
                </div>
                
                <!-- Action links at bottom -->
                <a href="/Projet_Transport_Interrubain/logout.php" class="sidebar-action-link">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Déconnexion</span>
                </a>
            </nav>
        </aside>

        <main class="dashboard-main">
            <div class="admin-container">
                <div class="admin-card">
                    <div class="admin-card-header">
                        <h2><i class="fas fa-ticket-alt"></i> Gestion des Réservations</h2>
                    </div>
                    
                    <?php if ($message): ?>
                        <div class="alert alert-<?php echo $messageType; ?>">
                            <?php echo $message; ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($_SESSION['user_role'] === 'secretaire' || $_SESSION['user_role'] === 'secrétaire'): ?>
                    <div class="admin-card">
                        <div class="admin-card-header">
                            <h2><i class="fas fa-plus-circle"></i> Nouvelle Réservation pour Passager</h2>
                        </div>
                        <p>En tant que secrétaire, vous pouvez créer une réservation pour un passager. Le système créera automatiquement un compte temporaire pour le passager.</p>
                        <form method="POST">
                            <input type="hidden" name="make_reservation" value="1">
                            <div class="form-group">
                                <label for="id_trajet">Trajet :</label>
                                <select id="id_trajet" name="id_trajet" class="form-control" required>
                                    <option value="">Sélectionnez un trajet</option>
                                    <?php foreach ($routes as $route): ?>
                                        <option value="<?php echo $route['id_trajet']; ?>">
                                            <?php 
                                            echo htmlspecialchars($route['ville_depart'] . ' → ' . $route['ville_arrivee']);
                                            if (!empty($route['bus_type'] && !empty($route['immatriculation']))) {
                                                echo ' (' . $route['bus_type'] . ' - ' . $route['immatriculation'] . ')';
                                            } else {
                                                echo ' (Aucun bus assigné)';
                                            }
                                            ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="id_horaire">Horaire :</label>
                                <select id="id_horaire" name="id_horaire" class="form-control" required disabled>
                                    <option value="">Sélectionnez d'abord un trajet</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="passenger_name">Nom du Passager :</label>
                                <input type="text" id="passenger_name" name="passenger_name" class="form-control" required placeholder="Entrez le nom complet du passager" minlength="2" maxlength="100">
                            </div>
                            
                            <div class="form-group">
                                <label for="passenger_email">Email du Passager :</label>
                                <input type="email" id="passenger_email" name="passenger_email" class="form-control" required placeholder="exemple@domaine.com" pattern="[a-z0-9._%+-]+@[a-z0-9.-]+\.[a-z]{2,}$">
                            </div>
                            
                            <div class="form-group">
                                <label for="id_siege">Siège :</label>
                                <select id="id_siege" name="id_siege" class="form-control" required disabled>
                                    <option value="">Sélectionnez d'abord un horaire</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-ticket-alt"></i> Réserver pour le Passager
                                </button>
                            </div>
                        </form>
                    </div>
                    <?php else: ?>
                    <div class="admin-card">
                        <div class="admin-card-header">
                            <h2><i class="fas fa-eye"></i> Consultation des Réservations</h2>
                        </div>
                        <p>En tant qu'agent de compagnie, vous pouvez consulter toutes les réservations effectuées par votre compagnie, y compris celles faites par les secrétaires.</p>
                    </div>
                    <?php endif; ?>
                    
                    <div class="admin-card">
                        <div class="admin-card-header">
                            <h2><i class="fas fa-list"></i> Réservations Récentes</h2>
                        </div>
                        <p>Liste de toutes les réservations effectuées par votre compagnie, y compris celles faites par les secrétaires.</p>
                        <?php if (count($reservations) > 0): ?>
                            <div class="table-responsive">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Passager</th>
                                            <th>Trajet</th>
                                            <th>Bus</th>
                                            <th>Siège</th>
                                            <th>Secrétaire</th>
                                            <th>Date</th>
                                            <?php if ($_SESSION['user_role'] === 'secretaire' || $_SESSION['user_role'] === 'secrétaire'): ?>
                                            <th>Actions</th>
                                            <?php endif; ?>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($reservations as $reservation): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($reservation['id_reservation']); ?></td>
                                                <td><?php echo htmlspecialchars($reservation['passenger_name']); ?></td>
                                                <td><?php echo htmlspecialchars($reservation['ville_depart'] . ' → ' . $reservation['ville_arrivee']); ?></td>
                                                <td><?php echo htmlspecialchars($reservation['immatriculation']); ?></td>
                                                <td><?php echo htmlspecialchars($reservation['numero_siege']); ?></td>
                                                <td><?php echo htmlspecialchars($reservation['secretary_name'] ?? 'N/A'); ?></td>
                                                <td><?php echo htmlspecialchars($reservation['date_reservation']); ?></td>
                                                <?php if ($_SESSION['user_role'] === 'secretaire' || $_SESSION['user_role'] === 'secrétaire'): ?>
                                                <td>
                                                    <button class="btn btn-warning btn-sm" onclick="openModifyForm(<?php echo $reservation['id_reservation']; ?>, <?php echo $reservation['id_siege']; ?>)">
                                                        <i class="fas fa-edit"></i> Modifier
                                                    </button>
                                                </td>
                                                <?php endif; ?>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <p>Aucune réservation enregistrée.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <!-- Modification Form (Hidden by default) -->
    <?php if ($_SESSION['user_role'] === 'secretaire' || $_SESSION['user_role'] === 'secrétaire'): ?>
    <div id="modifyForm" class="admin-card" style="display: none;">
        <div class="admin-card-header">
            <h2><i class="fas fa-edit"></i> Modifier une Réservation</h2>
        </div>
        <form method="POST" id="modifyReservationForm">
            <input type="hidden" name="modify_reservation" value="1">
            <input type="hidden" name="reservation_id" id="reservation_id">
            
            <div class="form-group">
                <label for="current_seat">Siège Actuel :</label>
                <input type="text" id="current_seat" class="form-control" readonly>
            </div>
            
            <div class="form-group">
                <label for="new_seat_id">Nouveau Siège :</label>
                <select id="new_seat_id" name="new_seat_id" class="form-control" required>
                    <option value="">Sélectionnez un siège</option>
                </select>
            </div>
            
            <div class="form-group">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Modifier la Réservation
                </button>
                <button type="button" class="btn btn-secondary" onclick="closeModifyForm()">
                    <i class="fas fa-times"></i> Annuler
                </button>
            </div>
        </form>
    </div>
    <?php endif; ?>
    
    <script>
        // Script pour le menu mobile
        document.addEventListener('DOMContentLoaded', function() {
            const menuToggle = document.getElementById('menuToggle');
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('overlay');
            
            if (menuToggle && sidebar && overlay) {
                menuToggle.addEventListener('click', function() {
                    sidebar.classList.toggle('active');
                    overlay.classList.toggle('active');
                });
                
                overlay.addEventListener('click', function() {
                    sidebar.classList.remove('active');
                    overlay.classList.remove('active');
                });
            }
            
            // Script pour charger les horaires disponibles selon le trajet sélectionné
            document.getElementById('id_trajet').addEventListener('change', function() {
                const trajetId = this.value;
                const horaireSelect = document.getElementById('id_horaire');
                const seatSelect = document.getElementById('id_siege');
                
                // Réinitialiser les sélections suivantes
                horaireSelect.innerHTML = '<option value="">Chargement des horaires...</option>';
                horaireSelect.disabled = false;
                seatSelect.innerHTML = '<option value="">Sélectionnez d\'abord un horaire</option>';
                seatSelect.disabled = true;
                
                if (trajetId) {
                    // Faire un appel AJAX pour récupérer les horaires disponibles
                    fetch('get_horaires.php?trajet_id=' + trajetId)
                        .then(response => response.json())
                        .then(data => {
                            if (data.error) {
                                horaireSelect.innerHTML = '<option value="">Erreur de chargement</option>';
                                return;
                            }
                            
                            if (data.horaires && data.horaires.length > 0) {
                                let options = '<option value="">Sélectionnez un horaire</option>';
                                data.horaires.forEach(horaire => {
                                    options += `<option value="${horaire.id_horaire}">${horaire.date} ${horaire.heure_depart} - ${horaire.heure_arrivee} (${horaire.immatriculation})</option>`;
                                });
                                horaireSelect.innerHTML = options;
                            } else {
                                horaireSelect.innerHTML = '<option value="">Aucun horaire disponible</option>';
                            }
                        })
                        .catch(error => {
                            horaireSelect.innerHTML = '<option value="">Erreur de chargement</option>';
                            console.error('Error:', error);
                        });
                } else {
                    horaireSelect.innerHTML = '<option value="">Sélectionnez d\'abord un trajet</option>';
                    horaireSelect.disabled = true;
                }
            });
            
            // Script pour charger les sièges disponibles selon l'horaire sélectionné
            document.getElementById('id_horaire').addEventListener('change', function() {
                const horaireId = this.value;
                const seatSelect = document.getElementById('id_siege');
                
                if (horaireId) {
                    seatSelect.innerHTML = '<option value="">Chargement des sièges...</option>';
                    seatSelect.disabled = false;
                    
                    // Faire un appel AJAX pour récupérer les sièges disponibles
                    fetch('get_seats.php?horaire_id=' + horaireId)
                        .then(response => response.json())
                        .then(data => {
                            if (data.error) {
                                seatSelect.innerHTML = '<option value="">Erreur de chargement</option>';
                                return;
                            }
                            
                            if (data.seats && data.seats.length > 0) {
                                let options = `<option value="">Sélectionnez un siège (${data.seats.length} disponibles)</option>`;
                                data.seats.forEach(seat => {
                                    options += `<option value="${seat.id_siege}">Siège ${seat.numero_siege} (Libre)</option>`;
                                });
                                seatSelect.innerHTML = options;
                                
                                // Show warning if few seats left
                                if (data.seats.length <= 5) {
                                    const warningDiv = document.createElement('div');
                                    warningDiv.className = 'alert alert-warning';
                                    warningDiv.innerHTML = `<strong>⚠️ Attention:</strong> Plus que ${data.seats.length} places disponibles!`;
                                    seatSelect.parentNode.insertBefore(warningDiv, seatSelect.nextSibling);
                                    
                                    // Remove warning when seat is selected or another schedule is chosen
                                    seatSelect.addEventListener('change', function() {
                                        if (warningDiv.parentNode) {
                                            warningDiv.parentNode.removeChild(warningDiv);
                                        }
                                    });
                                }
                            } else {
                                seatSelect.innerHTML = '<option value="">❌ AUCUN SIÈGE DISPONIBLE</option>';
                                
                                // Show error message
                                const errorDiv = document.createElement('div');
                                errorDiv.className = 'alert alert-danger';
                                errorDiv.innerHTML = '<strong>❌ Complet:</strong> Tous les sièges sont réservés pour cet horaire. Veuillez sélectionner un autre horaire.';
                                seatSelect.parentNode.insertBefore(errorDiv, seatSelect.nextSibling);
                            }
                        })
                        .catch(error => {
                            seatSelect.innerHTML = '<option value="">Erreur de chargement</option>';
                            console.error('Error:', error);
                        });
                } else {
                    seatSelect.innerHTML = '<option value="">Sélectionnez d\'abord un horaire</option>';
                    seatSelect.disabled = true;
                }
            });
            
            // Function to open the modification form
            function openModifyForm(reservationId, currentSeatId) {
                // Set the reservation ID in the hidden field
                document.getElementById('reservation_id').value = reservationId;
                
                // Set the current seat information
                document.getElementById('current_seat').value = 'Siège ' + currentSeatId;
                
                // Show the modification form
                document.getElementById('modifyForm').style.display = 'block';
                
                // Load available seats for this reservation
                loadSeatsForReservation(reservationId);
                
                // Scroll to the form
                document.getElementById('modifyForm').scrollIntoView({behavior: 'smooth'});
            }
            
            // Function to load available seats for a reservation
            function loadSeatsForReservation(reservationId) {
                const seatSelect = document.getElementById('new_seat_id');
                seatSelect.innerHTML = '<option value="">Chargement des sièges...</option>';
                
                // Make AJAX request to fetch seats for this reservation
                fetch('get_seats_for_reservation.php?reservation_id=' + reservationId)
                    .then(response => response.json())
                    .then(data => {
                        if (data.error) {
                            seatSelect.innerHTML = '<option value="">Erreur de chargement</option>';
                            return;
                        }
                        
                        if (data.seats && data.seats.length > 0) {
                            let options = '<option value="">Sélectionnez un siège</option>';
                            data.seats.forEach(seat => {
                                const statusText = seat.statut === 'libre' ? '(Libre)' : '(Actuel)';
                                options += `<option value="${seat.id_siege}">Siège ${seat.numero_siege} ${statusText}</option>`;
                            });
                            seatSelect.innerHTML = options;
                        } else {
                            seatSelect.innerHTML = '<option value="">Aucun siège disponible</option>';
                        }
                    })
                    .catch(error => {
                        seatSelect.innerHTML = '<option value="">Erreur de chargement</option>';
                        console.error('Error:', error);
                    });
            }
            
            // Function to close the modification form
            function closeModifyForm() {
                document.getElementById('modifyForm').style.display = 'none';
                document.getElementById('modifyReservationForm').reset();
            }
        });
    </script>
</body>
</html>
