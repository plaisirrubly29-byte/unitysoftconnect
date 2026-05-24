<?php
// Script d'installation pour UnitySoftConnect
// Ce fichier initialise la base de données et crée les tables nécessaires

require_once 'config/database.php';

echo "<!DOCTYPE html>
<html lang='fr'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Installation - UnitySoftConnect</title>
    <link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css' rel='stylesheet'>
    <style>
        body { background: linear-gradient(135deg, #6366f1, #8b5cf6); min-height: 100vh; }
        .install-card { background: white; border-radius: 20px; box-shadow: 0 25px 50px rgba(0,0,0,0.25); }
    </style>
</head>
<body class='d-flex align-items-center justify-content-center'>
    <div class='container'>
        <div class='row justify-content-center'>
            <div class='col-md-8 col-lg-6'>
                <div class='install-card p-5'>
                    <div class='text-center mb-4'>
                        <h1 class='h3 mb-3'>⚡ UnitySoftConnect</h1>
                        <h2 class='h4 text-muted'>Installation du système</h2>
                    </div>";

try {
    $database = new Database();
    
    echo "<div class='alert alert-info'>
            <i class='fas fa-info-circle me-2'></i>
            Initialisation de la base de données...
          </div>";
    
    if ($database->createDatabase()) {
        echo "<div class='alert alert-success'>
                <i class='fas fa-check-circle me-2'></i>
                ✅ Base de données créée avec succès !
              </div>";
        
        echo "<div class='alert alert-success'>
                <i class='fas fa-check-circle me-2'></i>
                ✅ Tables créées avec succès !
              </div>";
        
        // Créer un utilisateur administrateur par défaut
        require_once 'classes/User.php';
        $db = $database->getConnection();
        $admin = new User($db);
        
        $admin->first_name = "Admin";
        $admin->last_name = "UnitySoftConnect";
        $admin->email = "admin@unitysoftconnect.com";
        $admin->phone = "+509 41 30 07 27";
        $admin->password = "admin123456"; // Mot de passe temporaire
        $admin->interests = "web-dev";
        $admin->newsletter = 1;
        
        // Vérifier si l'admin existe déjà
        if (!$admin->emailExists()) {
            if ($admin->create()) {
                echo "<div class='alert alert-success'>
                        <i class='fas fa-user-shield me-2'></i>
                        ✅ Compte administrateur créé !<br>
                        <small>Email: admin@unitysoftconnect.com<br>
                        Mot de passe: admin123456</small>
                      </div>";
            }
        } else {
            echo "<div class='alert alert-info'>
                    <i class='fas fa-info-circle me-2'></i>
                    ℹ️ Compte administrateur déjà existant
                  </div>";
        }
        
        echo "<div class='alert alert-warning'>
                <i class='fas fa-exclamation-triangle me-2'></i>
                <strong>Important :</strong> Supprimez ce fichier install.php après l'installation pour des raisons de sécurité.
              </div>";
        
        echo "<div class='text-center mt-4'>
                <a href='index.php' class='btn btn-primary btn-lg'>
                    <i class='fas fa-home me-2'></i>
                    Accéder au site
                </a>
                <a href='dashboard.php' class='btn btn-outline-primary btn-lg ms-2'>
                    <i class='fas fa-tachometer-alt me-2'></i>
                    Dashboard Admin
                </a>
              </div>";
        
    } else {
        echo "<div class='alert alert-danger'>
                <i class='fas fa-times-circle me-2'></i>
                ❌ Erreur lors de la création de la base de données
              </div>";
    }
    
} catch (Exception $e) {
    echo "<div class='alert alert-danger'>
            <i class='fas fa-times-circle me-2'></i>
            ❌ Erreur : " . htmlspecialchars($e->getMessage()) . "
          </div>";
    
    echo "<div class='alert alert-info'>
            <h5>Configuration requise :</h5>
            <ul class='mb-0'>
                <li>PHP 7.4 ou supérieur</li>
                <li>Extension PDO MySQL</li>
                <li>MySQL 5.7 ou supérieur</li>
                <li>Serveur web (Apache/Nginx)</li>
            </ul>
          </div>";
    
    echo "<div class='alert alert-warning'>
            <h5>Vérifiez votre configuration :</h5>
            <ul class='mb-0'>
                <li>Serveur MySQL démarré</li>
                <li>Identifiants de connexion corrects dans config/database.php</li>
                <li>Permissions d'écriture sur le dossier</li>
            </ul>
          </div>";
}

echo "                </div>
            </div>
        </div>
    </div>
    <script src='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js'></script>
    <script src='https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/js/all.min.js'></script>
</body>
</html>";
?>