<?php
session_start();

// Vérifier si l'utilisateur est connecté et est admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: /Projet_Transport_Interrubain/');
    exit;
}

require_once __DIR__ . '/../app/config/config.php';
require_once __DIR__ . '/../app/config/Database.php';

// Initialiser la connexion à la base de données
$conn = getPDO();

// Variables pour les messages
$message = '';
$messageType = '';

// Récupération des paramètres actuels
$settings = [];
try {
    // Pour l'instant, nous simulons quelques paramètres de configuration
    $settings = [
        'site_name' => 'TransInter',
        'site_status' => 'online', // online, maintenance
        'max_reservations_per_user' => 5,
        'reservation_cancel_deadline' => 24, // heures
        'email_notifications' => true,
        'last_updated' => date('Y-m-d H:i:s')
    ];
} catch (Exception $e) {
    $message = 'Erreur lors de la récupération des paramètres : ' . $e->getMessage();
    $messageType = 'error';
}

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Dans une vraie application, vous sauvegarderiez ces paramètres dans une table de configuration
        $settings['site_name'] = trim($_POST['site_name']);
        $settings['site_status'] = $_POST['site_status'];
        $settings['max_reservations_per_user'] = (int)$_POST['max_reservations_per_user'];
        $settings['reservation_cancel_deadline'] = (int)$_POST['reservation_cancel_deadline'];
        $settings['email_notifications'] = isset($_POST['email_notifications']);
        $settings['last_updated'] = date('Y-m-d H:i:s');
        
        // Simulation de sauvegarde
        $message = 'Paramètres mis à jour avec succès.';
        $messageType = 'success';
    } catch (Exception $e) {
        $message = 'Erreur lors de la mise à jour des paramètres : ' . $e->getMessage();
        $messageType = 'error';
    }
}

$nom = htmlspecialchars($_SESSION['user_nom'] ?? 'Administrateur');
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TransInter - Configuration</title>
    <!-- Load admin CSS first, then responsive CSS to ensure admin styles take precedence -->
    <link rel="stylesheet" href="/Projet_Transport_Interrubain/public/assets/css/admin.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="/Projet_Transport_Interrubain/public/assets/css/responsive.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="/Projet_Transport_Interrubain/public/assets/css/high-dpi.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="/Projet_Transport_Interrubain/public/assets/css/overflow-fix.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="dashboard-wrapper">
        <?php include 'includes/navbar.php'; ?>
        
        <main class="dashboard-main">
        <div class="admin-container">
            <div class="admin-card">
                <div class="admin-card-header">
                    <h2><i class="fas fa-cog"></i> Configuration du Système</h2>
                </div>
                
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $messageType; ?>">
                        <?php echo $message; ?>
                    </div>
                <?php endif; ?>
                
                <div class="two-column-layout">
                    <!-- Left Column: Paramètres Généraux -->
                    <div class="form-column">
                        <div class="admin-card">
                            <h3>Paramètres Généraux</h3>
                            <form method="POST">
                                <div class="form-group">
                                    <label for="site_name">Nom du site :</label>
                                    <input type="text" id="site_name" name="site_name" class="form-control" value="<?php echo htmlspecialchars($settings['site_name']); ?>" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="site_status">Statut du site :</label>
                                    <select id="site_status" name="site_status" class="form-control">
                                        <option value="online" <?php echo ($settings['site_status'] === 'online') ? 'selected' : ''; ?>>En ligne</option>
                                        <option value="maintenance" <?php echo ($settings['site_status'] === 'maintenance') ? 'selected' : ''; ?>>Maintenance</option>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <label for="max_reservations_per_user">Nombre maximum de réservations par utilisateur :</label>
                                    <input type="number" id="max_reservations_per_user" name="max_reservations_per_user" class="form-control" value="<?php echo $settings['max_reservations_per_user']; ?>" min="1" max="20" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="reservation_cancel_deadline">Délai d'annulation de réservation (heures) :</label>
                                    <input type="number" id="reservation_cancel_deadline" name="reservation_cancel_deadline" class="form-control" value="<?php echo $settings['reservation_cancel_deadline']; ?>" min="1" max="168" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="email_notifications">
                                        <input type="checkbox" id="email_notifications" name="email_notifications" value="1" <?php echo $settings['email_notifications'] ? 'checked' : ''; ?>>
                                        Activer les notifications par email
                                    </label>
                                </div>
                                
                                <button type="submit" class="btn btn-primary">Enregistrer les paramètres</button>
                            </form>
                        </div>
                    </div>
                    
                    <!-- Right Column: Informations du Système -->
                    <div class="list-column">
                        <div class="admin-card">
                            <h3>Informations du Système</h3>
                            <div class="setting-row">
                                <span class="setting-label">Dernière mise à jour :</span>
                                <span class="setting-value"><?php echo $settings['last_updated']; ?></span>
                            </div>
                            <div class="setting-row">
                                <span class="setting-label">Version de PHP :</span>
                                <span class="setting-value"><?php echo phpversion(); ?></span>
                            </div>
                            
                            <div class="setting-row">
                                <span class="setting-label">Serveur Web :</span>
                                <span class="setting-value"><?php echo $_SERVER['SERVER_SOFTWARE'] ?? 'Inconnu'; ?></span>
                            </div>
                            
                            <div class="setting-row">
                                <span class="setting-label">Système d'exploitation :</span>
                                <span class="setting-value"><?php echo php_uname('s'); ?></span>
                            </div>
                        </div>
                        
                        <div class="admin-card">
                            <h3>Actions de Maintenance</h3>
                            <p>Les actions de maintenance peuvent être effectuées ici.</p>
                            <button class="btn btn-secondary" onclick="alert('Fonctionnalité de maintenance à implémenter')">
                                <i class="fas fa-sync-alt"></i> Rafraîchir le Cache
                            </button>
                            <button class="btn btn-warning" onclick="alert('Fonctionnalité de sauvegarde à implémenter')">
                                <i class="fas fa-download"></i> Sauvegarder la Base de Données
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
    </div>
    

</body>
</html>
