<?php
// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Check if this is a login request
$loginResult = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    // Handle login (this would normally be done in a controller)
    // For now, we'll simulate the response
    $loginResult = ['success' => false, 'error' => 'Service temporairement indisponible'];
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="theme-color" content="#2c3e50">
    <title><?php echo SITE_NAME; ?> - Plateforme de Transport Interurbain Moderne</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="/Projet_Transport_Interrubain/public/assets/css/main.css">
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="header-content">
            <div class="logo">
                <img src="/Projet_Transport_Interrubain/app/core/Images/logo1.png" alt="<?php echo SITE_NAME; ?> Logo">
            </div>
            
            <div class="nav-links">
                <!-- Navigation links can be added here -->
            </div>
            
            <div class="auth-buttons">
                <?php if (isset($_SESSION['user_id']) && !empty($_SESSION['user_id']) && isset($_SESSION['user_nom'])): ?>
                    <?php 
                    // Redirect to role-specific dashboard
                    $dashboard_url = '/Projet_Transport_Interrubain/user/dashboard.php'; // Default to passenger
                    if (isset($_SESSION['user_role'])) {
                        switch ($_SESSION['user_role']) {
                            case 'admin':
                                $dashboard_url = '/Projet_Transport_Interrubain/admin/users.php';
                                break;
                            case 'agent':
                                $dashboard_url = '/Projet_Transport_Interrubain/agent/agent_dashboard.php';
                                break;
                            case 'secretaire':
                            case 'secrétaire':
                                $dashboard_url = '/Projet_Transport_Interrubain/agent/secretary_dashboard.php';
                                break;
                            case 'compagnie':
                                $dashboard_url = '/Projet_Transport_Interrubain/compagnie/dashboard.php';
                                break;
                            case 'passager':
                            default:
                                $dashboard_url = '/Projet_Transport_Interrubain/user/dashboard.php';
                                break;
                        }
                    }
                    ?>
                    <a href="<?php echo $dashboard_url; ?>" class="btn btn-primary">
                        <i class="fas fa-user"></i> Mon Compte
                    </a>
                <?php else: ?>
                    <button class="btn btn-outline" onclick="openModal('loginModal')">
                        <i class="fas fa-sign-in-alt"></i> Connexion
                    </button>
                    <a href="/Projet_Transport_Interrubain/register.php" class="btn btn-primary">
                        <i class="fas fa-user-plus"></i> Inscription
                    </a>
                <?php endif; ?>
            </div>
            
            <button class="menu-toggle" id="menuToggle">
                <i class="fas fa-bars"></i>
            </button>
            
            <div class="mobile-menu" id="mobileMenu">
                <div class="mobile-menu-divider"></div>
                <?php if (isset($_SESSION['user_id']) && !empty($_SESSION['user_id']) && isset($_SESSION['user_nom'])): ?>
                    <a href="<?php echo $dashboard_url; ?>" class="btn btn-primary w-100 mb-10">
                        <i class="fas fa-user"></i> Mon Compte
                    </a>
                <?php else: ?>
                    <button class="btn btn-outline w-100 mb-10" onclick="openModal('loginModal')">
                        <i class="fas fa-sign-in-alt"></i> Connexion
                    </button>
                    <a href="/Projet_Transport_Interrubain/register.php" class="btn btn-primary w-100">
                        <i class="fas fa-user-plus"></i> Inscription
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <!-- Hero Section -->
    <section class="hero">
        <div class="hero-content">
            <h1>Transformez vos déplacements interurbains</h1>
            <p>La plateforme moderne qui révolutionne vos voyages en Haïti. Réservez, voyagez et suivez vos trajets en temps réel avec <?php echo SITE_NAME; ?>.</p>
            
            <!-- Company Carousel -->
            <?php if (!empty($companies)): ?>
            <div class="company-carousel">
                <div class="carousel-container">
                    <?php foreach ($companies as $company): ?>
                        <div class="carousel-item"><?php echo htmlspecialchars($company['nom']); ?></div>
                    <?php endforeach; ?>
                    <!-- Duplicate items for seamless loop -->
                    <?php foreach ($companies as $company): ?>
                        <div class="carousel-item"><?php echo htmlspecialchars($company['nom']); ?></div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Search Form -->
    <section class="search-section" id="search">
        <h2 class="section-title">Trouvez votre prochain voyage</h2>
        <form method="POST" class="search-form">
            <input type="hidden" name="search" value="1">
            <div class="form-group">
                <label for="depart"><i class="fas fa-map-marker-alt"></i> Ville de départ</label>
                <input type="text" id="depart" name="depart" placeholder="Entrez la ville de départ" required>
            </div>
            <div class="form-group">
                <label for="destination"><i class="fas fa-map-pin"></i> Ville de destination</label>
                <input type="text" id="destination" name="destination" placeholder="Entrez la ville de destination" required>
            </div>
            <div class="form-group">
                <label for="date_voyage"><i class="fas fa-calendar"></i> Date de voyage</label>
                <input type="date" id="date_voyage" name="date_voyage" value="<?php echo date('Y-m-d'); ?>" required>
            </div>
            <div class="form-group">
                <label>&nbsp;</label>
                <button type="submit" class="search-btn">
                    <i class="fas fa-search"></i> Rechercher
                </button>
            </div>
        </form>
    </section>

    <!-- Features Section -->
    <section class="section" id="features">
        <h2 class="section-title">Pourquoi choisir <?php echo SITE_NAME; ?> ?</h2>
        <div class="features-grid">
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-ticket-alt"></i>
                </div>
                <h3>Réservation Simplifiée</h3>
                <p>Réservez votre trajet en quelques clics avec notre système intuitif et sécurisé. Choisissez parmi des centaines de destinations.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-shield-alt"></i>
                </div>
                <h3>Sécurité Garantie</h3>
                <p>Voyagez en toute sécurité avec nos partenaires certifiés et notre système de suivi en temps réel de vos trajets.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-tags"></i>
                </div>
                <h3>Meilleurs Tarifs</h3>
                <p>Profitez des meilleurs prix du marché grâce à notre système de comparaison et nos offres exclusives.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-mobile-alt"></i>
                </div>
                <h3>Application Mobile</h3>
                <p>Gérez vos voyages depuis votre smartphone avec notre application moderne et intuitive.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-bell"></i>
                </div>
                <h3>Notifications Instantanées</h3>
                <p>Restez informé en temps réel de l'état de votre voyage grâce à notre système de notification.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-headset"></i>
                </div>
                <h3>Support 24/7</h3>
                <p>Notre équipe de support est disponible à tout moment pour répondre à vos questions.</p>
            </div>
        </div>
    </section>

    <!-- Company Blocks Section -->
    <?php if (!empty($companies)): ?>
    <section class="section company-blocks-section">
        <h2 class="section-title">Nos Compagnies Partenaires</h2>
        <div class="company-slider-container">
            <div class="slider-controls" id="sliderControls" style="display: none;">
                <button class="slider-btn prev-btn" id="prevBtn">&#8249;</button>
                <button class="slider-btn next-btn" id="nextBtn">&#8250;</button>
            </div>
            <div class="company-blocks-container" id="companyBlocksContainer">
                <?php foreach ($companies as $company): ?>
                    <a href="/Projet_Transport_Interrubain/browse_trips.php?company=<?php echo urlencode($company['nom']); ?>" class="company-block">
                        <div class="company-name"><?php echo htmlspecialchars($company['nom']); ?></div>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- Stats Section -->
    <section class="section stats-section">
        <h2 class="section-title">Nos chiffres</h2>
        <div class="stats-grid">
            <div class="stat-item">
                <div class="stat-number"><?php echo $stats['companies']; ?></div>
                <div class="stat-label">Compagnies partenaires</div>
            </div>
            <div class="stat-item">
                <div class="stat-number"><?php echo $stats['destinations']; ?></div>
                <div class="stat-label">Destinations</div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer id="contact">
        <div class="footer-content">
            <div class="footer-column">
                <h3><?php echo SITE_NAME; ?></h3>
                <p>La solution moderne pour vos déplacements interurbains en Haïti. Connectez-vous aux meilleures compagnies de transport du pays.</p>
                <p style="margin-top: 15px;"><i class="fas fa-map-marker-alt"></i> Port-au-Prince, Haïti</p>
                <p><i class="fas fa-phone"></i> +509 23 45 67 89</p>
                <p><i class="fas fa-envelope"></i> info@transinter.ht</p>
            </div>
            <div class="footer-column">
                <h3>Liens Rapides</h3>
                <ul>
                    <!-- Links can be added here -->
                </ul>
            </div>
            <div class="footer-column">
                <h3>Services</h3>
                <ul>
                    <li><a href="#"><i class="fas fa-chevron-right"></i> Réservation en ligne</a></li>
                    <li><a href="#"><i class="fas fa-chevron-right"></i> Support client</a></li>
                    <li><a href="#"><i class="fas fa-chevron-right"></i> Conditions d'utilisation</a></li>
                    <li><a href="#"><i class="fas fa-chevron-right"></i> Politique de confidentialité</a></li>
                </ul>
            </div>
            <div class="footer-column">
                <h3>Suivez-nous</h3>
                <div style="display: flex; gap: 15px; margin-top: 20px;">
                    <a href="#" style="color: white; font-size: 1.5rem;"><i class="fab fa-facebook"></i></a>
                    <a href="#" style="color: white; font-size: 1.5rem;"><i class="fab fa-twitter"></i></a>
                    <a href="#" style="color: white; font-size: 1.5rem;"><i class="fab fa-instagram"></i></a>
                    <a href="#" style="color: white; font-size: 1.5rem;"><i class="fab fa-linkedin"></i></a>
                </div>
                <p style="margin-top: 20px;">Téléchargez notre application</p>
                <div style="display: flex; gap: 10px; margin-top: 10px;">
                    <a href="#" class="btn btn-outline" style="padding: 8px 15px; font-size: 0.9rem;">
                        <i class="fab fa-apple"></i> App Store
                    </a>
                    <a href="#" class="btn btn-outline" style="padding: 8px 15px; font-size: 0.9rem;">
                        <i class="fab fa-google-play"></i> Google Play
                    </a>
                </div>
            </div>
        </div>
        
        <div class="copyright">
            <p>&copy; 2023-2025 <?php echo SITE_NAME; ?>. Tous droits réservés. Une solution innovante pour les transports interurbains en Haïti.</p>
        </div>
    </footer>

    <!-- Login Modal -->
    <div id="loginModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Connexion à votre compte</h2>
                <button class="close-modal" onclick="closeModal('loginModal')">&times;</button>
            </div>
            <div class="modal-body">
                <?php if ($loginResult && !$loginResult['success']): ?>
                <div class="alert alert-error">
                    <?php echo htmlspecialchars($loginResult['error']); ?>
                </div>
                <?php endif; ?>
                
                <form id="loginForm" method="POST">
                    <div class="form-group">
                        <label for="username"><i class="fas fa-user"></i> Nom d'utilisateur ou Email</label>
                        <input type="text" id="username" name="email" placeholder="Entrez votre nom d'utilisateur ou email" required>
                    </div>
                    <div class="form-group">
                        <label for="password"><i class="fas fa-lock"></i> Mot de passe</label>
                        <div style="position: relative;">
                            <input type="password" id="password" name="password" placeholder="Entrez votre mot de passe" required autocomplete="current-password">
                            <button type="button" onclick="togglePasswordSecure('password')" style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); background: none; border: none; cursor: pointer;" aria-label="Afficher le mot de passe">
                                <i class="fas fa-eye" id="togglePasswordIcon"></i>
                            </button>
                        </div>
                    </div>
                    <div class="form-group-inline">
                        <input type="checkbox" id="remember">
                        <label for="remember">Se souvenir de moi</label>
                    </div>
                    <input type="hidden" name="login" value="1">
                    <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 20px;">
                        <i class="fas fa-sign-in-alt"></i> Se connecter
                    </button>
                </form>
                <p style="text-align: center; margin-top: 20px;">
                    Pas encore de compte ? <a href="/Projet_Transport_Interrubain/register.php">Inscrivez-vous</a>
                </p>
            </div>
        </div>
    </div>

    <script>
        // Modal functions
        function openModal(modalId) {
            try {
                const modal = document.getElementById(modalId);
                if (modal) {
                    modal.style.display = 'flex';
                }
            } catch (e) {
                console.log('Error opening modal: ', e);
            }
        }

        function closeModal(modalId) {
            try {
                const modal = document.getElementById(modalId);
                if (modal) {
                    modal.style.display = 'none';
                }
            } catch (e) {
                console.log('Error closing modal: ', e);
            }
        }

        function togglePasswordSecure(fieldId) {
            try {
                const passwordField = document.getElementById(fieldId);
                const icon = passwordField.nextElementSibling.querySelector('i');
                
                if (passwordField.type === 'password') {
                    passwordField.type = 'text';
                    icon.classList.remove('fa-eye');
                    icon.classList.add('fa-eye-slash');
                } else {
                    passwordField.type = 'password';
                    icon.classList.remove('fa-eye-slash');
                    icon.classList.add('fa-eye');
                }
                
                // Auto-hide after 5 seconds
                setTimeout(() => {
                    if (passwordField.type === 'text') {
                        passwordField.type = 'password';
                        icon.classList.remove('fa-eye-slash');
                        icon.classList.add('fa-eye');
                    }
                }, 5000);
            } catch (e) {
                console.log('Error toggling password visibility: ', e);
            }
        }

        // Toggle mobile menu
        function toggleMobileMenu() {
            const menu = document.getElementById('mobileMenu');
            if (menu.style.display === 'flex') {
                menu.style.display = 'none';
            } else {
                menu.style.display = 'flex';
            }
        }

        // Close mobile menu when clicking outside
        function closeMobileMenu(event) {
            const menu = document.getElementById('mobileMenu');
            const menuButton = document.getElementById('menuToggle');
            if (menu && menuButton && 
                !menu.contains(event.target) && 
                !menuButton.contains(event.target)) {
                menu.style.display = 'none';
            }
        }

        // Main script function
        (function() {
            // Set min date for travel date input
            try {
                document.addEventListener('DOMContentLoaded', function() {
                    const today = new Date().toISOString().split('T')[0];
                    document.getElementById('date_voyage').setAttribute('min', today);
                });
            } catch (e) {
                console.log('Error setting date min value: ', e);
            }

            // Close modal when clicking outside
            try {
                window.onclick = function(event) {
                    try {
                        if (event.target.classList.contains('modal')) {
                            event.target.style.display = 'none';
                        }
                    } catch (e) {
                        console.log('Error in window.onclick: ', e);
                    }
                }
            } catch (e) {
                console.log('Error setting window.onclick: ', e);
            }
            
            // Add event listener for menu toggle
            try {
                const menuToggle = document.getElementById('menuToggle');
                if (menuToggle) {
                    menuToggle.addEventListener('click', toggleMobileMenu);
                }
            } catch (e) {
                console.log('Error setting menu toggle event: ', e);
            }

            // Add event listener for closing menu when clicking outside
            try {
                document.addEventListener('click', closeMobileMenu);
            } catch (e) {
                console.log('Error setting click outside event: ', e);
            }

            // Add resize event listener to close mobile menu on larger screens
            try {
                window.addEventListener('resize', function() {
                    const menu = document.getElementById('mobileMenu');
                    const navLinksStyle = window.getComputedStyle(document.querySelector('.nav-links'));
                    if (navLinksStyle.display !== 'none' && menu) {
                        menu.style.display = 'none';
                    }
                });
            } catch (e) {
                console.log('Error setting resize event: ', e);
            }
        })();
    </script>
</body>
</html>