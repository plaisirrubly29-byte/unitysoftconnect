<?php
session_start();

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: /Projet_Transport_Interrubain/');
    exit;
}

$user_role = $_SESSION['user_role'];
$user_name = htmlspecialchars($_SESSION['user_nom'] ?? 'Utilisateur');
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Exemple de Menu Responsive - TransInter</title>
    <link rel="stylesheet" href="/Projet_Transport_Interrubain/public/assets/css/responsive.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* Exemple de menu responsive pour dashboard */
        :root {
            --primary-color: #2c3e50;
            --secondary-color: #3498db;
            --accent-color: #e74c3c;
            --light-color: #ecf0f1;
            --dark-color: #34495e;
            --sidebar-width: 250px;
            --header-height: 70px;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f5f7fa;
            color: #333;
        }

        /* Header avec menu responsive */
        .dashboard-header {
            background: linear-gradient(135deg, var(--primary-color), var(--dark-color));
            color: white;
            padding: 1rem 2rem;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 1000;
            height: var(--header-height);
        }

        .dashboard-header h1 {
            margin: 0;
            font-size: 1.5rem;
        }

        /* Navigation principale */
        .dashboard-nav {
            display: flex;
            gap: 1rem;
            align-items: center;
        }

        .dashboard-nav a {
            color: white;
            text-decoration: none;
            padding: 0.5rem 1rem;
            border-radius: 4px;
            transition: background-color 0.3s;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .dashboard-nav a:hover,
        .dashboard-nav a.active {
            background-color: rgba(255, 255, 255, 0.2);
        }

        /* Bouton hamburger pour mobile */
        .menu-toggle {
            display: none;
            background: none;
            border: none;
            color: white;
            font-size: 1.5rem;
            cursor: pointer;
            padding: 0.5rem;
        }

        /* Sidebar pour grand écrans */
        .dashboard-sidebar {
            width: var(--sidebar-width);
            background: white;
            height: calc(100vh - var(--header-height));
            position: fixed;
            top: var(--header-height);
            left: 0;
            overflow-y: auto;
            box-shadow: 2px 0 10px rgba(0, 0, 0, 0.1);
            z-index: 999;
            transition: transform 0.3s ease;
        }

        .sidebar-nav {
            padding: 1rem 0;
        }

        .sidebar-nav a {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem 1.5rem;
            text-decoration: none;
            color: var(--dark-color);
            transition: all 0.3s;
            border-left: 4px solid transparent;
        }

        .sidebar-nav a:hover,
        .sidebar-nav a.active {
            background-color: #f8f9fa;
            border-left-color: var(--secondary-color);
            color: var(--secondary-color);
        }

        .sidebar-nav i {
            width: 24px;
            text-align: center;
        }

        /* Contenu principal */
        .dashboard-main {
            margin-left: var(--sidebar-width);
            margin-top: var(--header-height);
            padding: 2rem;
            transition: margin-left 0.3s ease;
        }

        .dashboard-content {
            background: white;
            border-radius: 8px;
            padding: 2rem;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        /* Overlay pour mobile */
        .overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 998;
        }

        /* Styles responsives */
        @media (max-width: 992px) {
            .dashboard-sidebar {
                transform: translateX(-100%);
            }
            
            .dashboard-sidebar.active {
                transform: translateX(0);
            }
            
            .dashboard-main {
                margin-left: 0;
            }
            
            .menu-toggle {
                display: block;
            }
            
            .overlay.active {
                display: block;
            }
        }

        @media (max-width: 768px) {
            .dashboard-header {
                padding: 1rem;
            }
            
            .dashboard-main {
                padding: 1rem;
            }
            
            .dashboard-content {
                padding: 1rem;
            }
        }

        @media (max-width: 576px) {
            .dashboard-nav {
                display: none;
            }
        }
    </style>
</head>
<body>
    <!-- Header avec menu toggle -->
    <header class="dashboard-header">
        <h1><i class="fas fa-tachometer-alt"></i> Tableau de bord</h1>
        <button class="menu-toggle" id="menuToggle">
            <i class="fas fa-bars"></i>
        </button>
        <nav class="dashboard-nav">
            <a href="#" class="active">
                <i class="fas fa-home"></i> Accueil
            </a>
            <a href="#">
                <i class="fas fa-chart-bar"></i> Statistiques
            </a>
            <a href="#">
                <i class="fas fa-cog"></i> Paramètres
            </a>
            <a href="/Projet_Transport_Interrubain/logout.php" class="btn btn-danger">
                <i class="fas fa-sign-out-alt"></i> Déconnexion
            </a>
        </nav>
    </header>

    <!-- Overlay pour mobile -->
    <div class="overlay" id="overlay"></div>

    <!-- Sidebar pour navigation -->
    <aside class="dashboard-sidebar" id="sidebar">
        <nav class="sidebar-nav">
            <a href="#" class="active">
                <i class="fas fa-home"></i>
                <span>Accueil</span>
            </a>
            <a href="#">
                <i class="fas fa-users"></i>
                <span>Utilisateurs</span>
            </a>
            <a href="#">
                <i class="fas fa-building"></i>
                <span>Compagnies</span>
            </a>
            <a href="#">
                <i class="fas fa-route"></i>
                <span>Trajets</span>
            </a>
            <a href="#">
                <i class="fas fa-ticket-alt"></i>
                <span>Réservations</span>
            </a>
            <a href="#">
                <i class="fas fa-chart-bar"></i>
                <span>Statistiques</span>
            </a>
            <a href="#">
                <i class="fas fa-cog"></i>
                <span>Paramètres</span>
            </a>
            <a href="/Projet_Transport_Interrubain/logout.php">
                <i class="fas fa-sign-out-alt"></i>
                <span>Déconnexion</span>
            </a>
        </nav>
    </aside>

    <!-- Contenu principal -->
    <main class="dashboard-main">
        <div class="dashboard-content">
            <h2>Bienvenue, <?php echo $user_name; ?>!</h2>
            <p>Ceci est un exemple de menu responsive pour un tableau de bord.</p>
            
            <div class="instructions">
                <h3>Comment créer un menu responsive pour un tableau de bord :</h3>
                <ol>
                    <li><strong>Structure HTML :</strong> Utilisez une structure claire avec header, sidebar et contenu principal</li>
                    <li><strong>Media Queries :</strong> Appliquez des breakpoints pour différents écrans (mobile, tablette, desktop)</li>
                    <li><strong>Flexibilité :</strong> Assurez-vous que le menu s'adapte aux différentes tailles d'écran</li>
                    <li><strong>Navigation tactile :</strong> Pour mobile, utilisez un bouton hamburger pour afficher/cacher le menu</li>
                    <li><strong>Performance :</strong> Optimisez les transitions et animations pour une bonne expérience utilisateur</li>
                </ol>
                
                <h3>Points clés pour la responsivité :</h3>
                <ul>
                    <li>Utilisez des unités relatives (%, em, rem) plutôt que des valeurs fixes</li>
                    <li>Appliquez des flexbox ou grid pour des mises en page adaptables</li>
                    <li>Masquez/montrez les éléments selon la taille de l'écran</li>
                    <li>Assurez-vous que les éléments tactiles ont une taille suffisante sur mobile</li>
                    <li>Testez sur plusieurs appareils et orientations</li>
                </ul>
            </div>
        </div>
    </main>

    <script>
        // Script pour le menu mobile
        document.addEventListener('DOMContentLoaded', function() {
            const menuToggle = document.getElementById('menuToggle');
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('overlay');
            
            menuToggle.addEventListener('click', function() {
                sidebar.classList.toggle('active');
                overlay.classList.toggle('active');
            });
            
            overlay.addEventListener('click', function() {
                sidebar.classList.remove('active');
                overlay.classList.remove('active');
            });
        });
    </script>
</body>
</html>