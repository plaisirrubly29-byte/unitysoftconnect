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

// Check for blocked user redirect message
$blocked_message = '';
if (isset($_GET['error']) && $_GET['error'] === 'blocked') {
    $blocked_message = urldecode($_GET['message'] ?? 'Votre compte a été désactivé. Veuillez contacter l\'administrateur.');
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#2563eb">
    <title><?php echo SITE_NAME; ?> - Plateforme de Transport Interurbain Moderne</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="/Projet_Transport_Interrubain/public/assets/css/main.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="/Projet_Transport_Interrubain/public/assets/css/home.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="/Projet_Transport_Interrubain/public/assets/css/home_slider.css?v=<?php echo time(); ?>">
</head>
<body>
    <?php if (!empty($blocked_message)): ?>
    <div class="alert-banner blocked-alert">
        <div class="container">
            <div class="alert-content">
                <i class="fas fa-exclamation-triangle"></i>
                <span><?php echo htmlspecialchars($blocked_message); ?></span>
                <button class="alert-close" onclick="this.parentElement.parentElement.style.display='none'">&times;</button>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Navbar -->
    <nav class="navbar">
        <div class="container navbar-container">
            <a href="#" class="navbar-brand" onclick="location.reload(); return false;">
                <img src="/Projet_Transport_Interrubain/app/core/Images/logo1.png" alt="<?php echo SITE_NAME; ?> Logo" class="logo-img" />
            </a>
            
            <ul class="navbar-nav" id="navbarNav">
                <li><a href="#features" class="nav-link">Fonctionnalités</a></li>
                <li><a href="#search" class="nav-link">Recherche</a></li>
                <li><a href="#contact" class="nav-link">Contact</a></li>
                <?php if (isset($_SESSION['user_id']) && !empty($_SESSION['user_id']) && isset($_SESSION['user_nom'])): ?>
                    <?php 
                    // Redirect to role-specific dashboard
                    $dashboard_url = SITE_URL . '/user/dashboard.php'; // Default to passenger
                    if (isset($_SESSION['user_role'])) {
                        switch ($_SESSION['user_role']) {
                            case 'admin':
                                $dashboard_url = SITE_URL . '/admin/';
                                break;
                            case 'agent':
                                $dashboard_url = SITE_URL . '/agent/agent_dashboard.php';
                                break;
                            case 'secretaire':
                            case 'secrétaire':
                                $dashboard_url = SITE_URL . '/agent/secretary_dashboard.php';
                                break;
                            case 'compagnie':
                                $dashboard_url = SITE_URL . '/compagnie/dashboard.php';
                                break;
                            case 'passager':
                            default:
                                $dashboard_url = SITE_URL . '/user/dashboard.php';
                                break;
                        }
                    }
                    ?>
                    <li><a href="<?php echo $dashboard_url; ?>" class="nav-link btn btn-primary">
                        <i class="fas fa-user"></i> Mon Compte
                    </a></li>
                <?php else: ?>
                    <li><button class="nav-link btn btn-outline" onclick="openModal('loginModal')">
                        <i class="fas fa-sign-in-alt"></i> Connexion
                    </button></li>
                    <li><a href="/Projet_Transport_Interrubain/register.php" class="nav-link btn btn-primary">
                        <i class="fas fa-user-plus"></i> Inscription
                    </a></li>
                <?php endif; ?>
            </ul>
            
            <button class="navbar-toggler" id="navbarToggler">
                <i class="fas fa-bars"></i>
            </button>
        </div>
    </nav>

    <!-- Professional Hero Section -->
    <section class="hero-professional">
        <div class="hero-container">
            <div class="container">
                <div class="hero-grid">
                    <!-- Main Content -->
                    <div class="hero-main-content">
                        <div class="hero-badge">
                            <i class="fas fa-rocket"></i>
                            <span>PLATEFORME MODERNE</span>
                        </div>
                        
                        <h1 class="hero-title">Transformez vos déplacements <span class="highlight">interurbains</span></h1>
                        
                        <p class="hero-description">
                            La solution complète pour vos voyages en Haïti. Réservez, gérez et suivez vos trajets 
                            en temps réel avec notre plateforme innovante.
                        </p>
                        
                        <div class="hero-stats">
                            <div class="stat-item">
                                <div class="stat-number"><?php echo $stats['companies']; ?>+</div>
                                <div class="stat-label">Compagnies</div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-number"><?php echo $stats['destinations']; ?>+</div>
                                <div class="stat-label">Destinations</div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-number">24/7</div>
                                <div class="stat-label">Support</div>
                            </div>
                        </div>
                        
                        <div class="hero-actions">
                            <a href="#search" class="btn btn-primary btn-lg">
                                <i class="fas fa-search"></i>
                                Trouver un voyage
                            </a>
                            <a href="#features" class="btn btn-outline btn-lg">
                                <i class="fas fa-info-circle"></i>
                                Découvrir nos services
                            </a>
                        </div>
                    </div>
                    
                    <!-- Visual Element for Right Side -->
                    <div class="hero-visual-element">
                        <div class="visual-placeholder">
                            <div class="visual-graphic">
                                <i class="fas fa-route visual-icon"></i>
                            </div>
                            <div class="visual-text">Connectez-vous aux meilleures compagnies de transport du pays</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Bottom Feature Cards Section -->
    <section class="section bg-light bottom-features">
        <div class="container">
            <div class="feature-grid bottom-features-grid">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    <h3 class="feature-title">Sécurité Garantie</h3>
                    <p>Voyagez en toute tranquillité avec nos partenaires certifiés</p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-bolt"></i>
                    </div>
                    <h3 class="feature-title">Réservation Rapide</h3>
                    <p>Réservez votre trajet en quelques secondes seulement</p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-mobile-alt"></i>
                    </div>
                    <h3 class="feature-title">Application Mobile</h3>
                    <p>Gérez vos voyages depuis votre smartphone</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Compact Search Form -->

    <section class="section bg-white search-section" id="search">
        <div class="container">
            <div class="compact-search-container">
                <div class="search-header" onclick="toggleSearchForm()">
                    <div class="search-title-wrapper">
                        <h2 class="search-title">
                            <i class="fas fa-search-location"></i>
                            Trouvez votre prochain voyage
                        </h2>
                        <div class="search-summary" id="searchSummary">
                            Cliquez pour rechercher des vols entre villes
                        </div>
                    </div>
                    <i class="fas fa-chevron-down search-toggle-icon" id="searchToggleIcon"></i>
                </div>
                
                <div class="search-form-wrapper" id="searchFormWrapper">
                    <form method="POST" class="search-form-compact">
                        <input type="hidden" name="search" value="1">
                        <div class="form-fields-row">
                            <div class="form-field-compact">
                                <label for="depart" class="field-label-compact">
                                    <i class="fas fa-plane-departure"></i>
                                    Départ
                                </label>
                                <input type="text" id="depart" name="depart" class="field-input-compact" placeholder="Ville de départ" required>
                            </div>
                            
                            <div class="form-field-compact">
                                <label for="destination" class="field-label-compact">
                                    <i class="fas fa-plane-arrival"></i>
                                    Destination
                                </label>
                                <input type="text" id="destination" name="destination" class="field-input-compact" placeholder="Ville de destination" required>
                            </div>
                            
                            <div class="form-field-compact">
                                <label for="date_voyage" class="field-label-compact">
                                    <i class="fas fa-calendar-day"></i>
                                    Date
                                </label>
                                <input type="date" id="date_voyage" name="date_voyage" class="field-input-compact" value="<?php echo date('Y-m-d'); ?>" required>
                            </div>
                            
                            <div class="form-field-compact submit-field">
                                <button type="submit" class="btn-search-compact">
                                    <i class="fas fa-search"></i>
                                    Rechercher
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="section features" id="features">
        <div class="container">
            <h2 class="section-title">Pourquoi choisir <?php echo SITE_NAME; ?> ?</h2>
            <div class="feature-grid">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-ticket-alt"></i>
                    </div>
                    <h3 class="feature-title">Réservation Simplifiée</h3>
                    <p>Réservez votre trajet en quelques clics avec notre système intuitif et sécurisé. Choisissez parmi des centaines de destinations.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    <h3 class="feature-title">Sécurité Garantie</h3>
                    <p>Voyagez en toute sécurité avec nos partenaires certifiés et notre système de suivi en temps réel de vos trajets.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-tags"></i>
                    </div>
                    <h3 class="feature-title">Meilleurs Tarifs</h3>
                    <p>Profitez des meilleurs prix du marché grâce à notre système de comparaison et nos offres exclusives.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-mobile-alt"></i>
                    </div>
                    <h3 class="feature-title">Application Mobile</h3>
                    <p>Gérez vos voyages depuis votre smartphone avec notre application moderne et intuitive.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-bell"></i>
                    </div>
                    <h3 class="feature-title">Notifications Instantanées</h3>
                    <p>Restez informé en temps réel de l'état de votre voyage grâce à notre système de notification.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-headset"></i>
                    </div>
                    <h3 class="feature-title">Support 24/7</h3>
                    <p>Notre équipe de support est disponible à tout moment pour répondre à vos questions.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Stats Section -->
    <section class="section bg-light">
        <div class="container">
            <h2 class="section-title">Nos chiffres</h2>
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['companies']; ?></div>
                    <div class="stat-label">Compagnies partenaires</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['destinations']; ?></div>
                    <div class="stat-label">Destinations</div>
                </div>
            </div>
        </div>
    </section>

    <!-- Company carousel section -->
    <section class="section bg-white company-carousel-section">
        <div class="container">
            <h2 class="section-title">Nos Compagnies Partenaires</h2>
            <div class="company-carousel">
                <div class="carousel-container">
                    <?php if (!empty($companies)): ?>
                        <?php foreach ($companies as $company): ?>
                            <div class="carousel-item">
                                <span class="company-name"><?php echo htmlspecialchars($company['nom']); ?></span>
                            </div>
                        <?php endforeach; ?>
                        <!-- Duplicate items for continuous scrolling -->
                        <?php foreach ($companies as $company): ?>
                            <div class="carousel-item">
                                <span class="company-name"><?php echo htmlspecialchars($company['nom']); ?></span>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="carousel-item">
                            <span class="company-name">Aucune compagnie enregistrée</span>
                        </div>
                        <div class="carousel-item">
                            <span class="company-name">Aucune compagnie enregistrée</span>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer" id="contact">
        <div class="container footer-content">
            <div class="footer-column">
                <h3 class="footer-heading"><?php echo SITE_NAME; ?></h3>
                <p>La solution moderne pour vos déplacements interurbains en Haïti. Connectez-vous aux meilleures compagnies de transport du pays.</p>
                <p class="mt-3"><i class="fas fa-map-marker-alt"></i> Port-au-Prince, Haïti</p>
                <p><i class="fas fa-phone"></i> +509 23 45 67 89</p>
                <p><i class="fas fa-envelope"></i> info@transinter.ht</p>
            </div>
            <div class="footer-column">
                <h3 class="footer-heading">Liens Rapides</h3>
                <ul class="footer-links">
                    <li><a href="#features" class="footer-link"><i class="fas fa-chevron-right"></i> Fonctionnalités</a></li>
                    <li><a href="#search" class="footer-link"><i class="fas fa-chevron-right"></i> Recherche</a></li>
                    <li><a href="/Projet_Transport_Interrubain/register.php" class="footer-link"><i class="fas fa-chevron-right"></i> Inscription</a></li>
                </ul>
            </div>
            <div class="footer-column">
                <h3 class="footer-heading">Services</h3>
                <ul class="footer-links">
                    <li><a href="#" class="footer-link"><i class="fas fa-chevron-right"></i> Réservation en ligne</a></li>
                    <li><a href="#" class="footer-link"><i class="fas fa-chevron-right"></i> Support client</a></li>
                    <li><a href="#" class="footer-link"><i class="fas fa-chevron-right"></i> Conditions d'utilisation</a></li>
                    <li><a href="#" class="footer-link"><i class="fas fa-chevron-right"></i> Politique de confidentialité</a></li>
                </ul>
            </div>
            <div class="footer-column">
                <h3 class="footer-heading">Suivez-nous</h3>
                <div class="d-flex gap-3 mt-3">
                    <a href="#" class="btn btn-outline text-white"><i class="fab fa-facebook-f"></i></a>
                    <a href="#" class="btn btn-outline text-white"><i class="fab fa-twitter"></i></a>
                    <a href="#" class="btn btn-outline text-white"><i class="fab fa-instagram"></i></a>
                    <a href="#" class="btn btn-outline text-white"><i class="fab fa-linkedin-in"></i></a>
                </div>
                <p class="mt-3">Téléchargez notre application</p>
                <div class="d-flex gap-2 mt-2">
                    <a href="#" class="btn btn-outline text-white btn-sm">
                        <i class="fab fa-apple"></i> App Store
                    </a>
                    <a href="#" class="btn btn-outline text-white btn-sm">
                        <i class="fab fa-google-play"></i> Google Play
                    </a>
                </div>
            </div>
        </div>
        
        <div class="copyright">
            <div class="container">
                <p>&copy; 2023-2025 <?php echo SITE_NAME; ?>. Tous droits réservés. Une solution innovante pour les transports interurbains en Haïti.</p>
            </div>
        </div>
    </footer>

    <!-- Login Modal -->
    <div id="loginModal" class="modal">
        <div class="modal-content card">
            <div class="modal-header">
                <h2>Connexion à votre compte</h2>
                <button class="close-modal" onclick="closeModal('loginModal')">&times;</button>
            </div>
            <div class="modal-body">
                <?php if ($loginResult && !$loginResult['success']): ?>
                <div class="alert alert-danger">
                    <?php echo htmlspecialchars($loginResult['error']); ?>
                </div>
                <?php endif; ?>
                
                <form id="loginForm" method="POST">
                    <!-- CSRF Token Protection -->
                    <?php 
                    require_once __DIR__ . '/../../app/core/CSRFTokenManager.php';
                    echo CSRFTokenManager::getTokenField();
                    ?>
                    <div id="loginErrorMessage" class="alert alert-danger" style="display: none;"></div>
                    <div class="form-group">
                        <label for="username" class="form-label"><i class="fas fa-user"></i> Nom d'utilisateur</label>
                        <input type="text" id="username" name="email" class="form-control" placeholder="Entrez votre nom d'utilisateur" required>
                    </div>
                    <div class="form-group">
                        <label for="password" class="form-label"><i class="fas fa-lock"></i> Mot de passe</label>
                        <div style="position: relative;">
                            <input type="password" id="password" name="password" class="form-control" placeholder="Entrez votre mot de passe" required autocomplete="current-password">
                            <button type="button" onclick="togglePasswordSecure('password')" style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); background: none; border: none; cursor: pointer;" aria-label="Afficher le mot de passe">
                                <i class="fas fa-eye" id="togglePasswordIcon"></i>
                            </button>
                        </div>
                    </div>
                    <div class="form-check mb-3">
                        <input type="checkbox" id="remember" class="form-check-input">
                        <label for="remember" class="form-check-label">Se souvenir de moi</label>
                    </div>
                    <input type="hidden" name="login" value="1">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-sign-in-alt"></i> Se connecter
                    </button>
                </form>
                <p class="text-center mt-3">
                    <a href="/Projet_Transport_Interrubain/forgot_password.php">Mot de passe oublié ?</a> | 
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
            const nav = document.getElementById('navbarNav');
            nav.classList.toggle('active');
        }
        
        // Toggle search form
        function toggleSearchForm() {
            const formWrapper = document.getElementById('searchFormWrapper');
            const toggleIcon = document.getElementById('searchToggleIcon');
            const searchSummary = document.getElementById('searchSummary');
            
            if (formWrapper.classList.contains('active')) {
                // Close the form
                formWrapper.classList.remove('active');
                toggleIcon.classList.remove('rotated');
                searchSummary.textContent = 'Cliquez pour rechercher des vols entre villes';
            } else {
                // Open the form
                formWrapper.classList.add('active');
                toggleIcon.classList.add('rotated');
                searchSummary.textContent = 'Remplissez les champs pour rechercher';
            }
        }

        // Close mobile menu when clicking outside
        function closeMobileMenu(event) {
            const nav = document.getElementById('navbarNav');
            const toggler = document.getElementById('navbarToggler');
            if (nav.classList.contains('active') && 
                !nav.contains(event.target) && 
                !toggler.contains(event.target)) {
                nav.classList.remove('active');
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
                const menuToggler = document.getElementById('navbarToggler');
                if (menuToggler) {
                    menuToggler.addEventListener('click', toggleMobileMenu);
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
                    const nav = document.getElementById('navbarNav');
                    const navStyle = window.getComputedStyle(nav);
                    if (window.innerWidth >= 768 && nav.classList.contains('active')) {
                        nav.classList.remove('active');
                    }
                });
            } catch (e) {
                console.log('Error setting resize event: ', e);
            }
            
            // Close mobile menu when clicking on a link
            try {
                document.querySelectorAll('.navbar-nav a').forEach(link => {
                    link.addEventListener('click', function() {
                        const nav = document.getElementById('navbarNav');
                        if (nav.classList.contains('active')) {
                            nav.classList.remove('active');
                        }
                    });
                });
            } catch (e) {
                console.log('Error setting nav link events: ', e);
            }
            
            // Handle login form submission via AJAX
            try {
                document.addEventListener('DOMContentLoaded', function() {
                    const loginForm = document.getElementById('loginForm');
                    
                    if (loginForm) {
                        loginForm.addEventListener('submit', function(e) {
                            e.preventDefault();
                            
                            // Show loading indicator
                            const submitButton = loginForm.querySelector('button[type="submit"]');
                            const originalText = submitButton.innerHTML;
                            submitButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Connexion...';
                            submitButton.disabled = true;
                            
                            const formData = new FormData(loginForm);
                            
                            // Use fetch API instead of XMLHttpRequest for better error handling
                            fetch('', {
                                method: 'POST',
                                body: formData,
                                headers: {
                                    'X-Requested-With': 'XMLHttpRequest'
                                }
                            })
                            .then(response => {
                                // Check if response is OK
                                if (!response.ok) {
                                    throw new Error('HTTP error ' + response.status);
                                }
                                return response.text(); // Get raw text first to handle parsing errors
                            })
                            .then(text => {
                                try {
                                    // Try to parse JSON
                                    const response = JSON.parse(text);
                                    
                                    if (response.success) {
                                        // Login successful - close modal and redirect
                                        closeModal('loginModal');
                                        // Debug information
                                        console.log('Redirecting to:', response.redirect);
                                        window.location.href = response.redirect;
                                    } else {
                                        // Login failed - display error message
                                        loginErrorMessage.textContent = response.error;
                                        loginErrorMessage.style.display = 'block';
                                        
                                        // Keep form data intact on validation error
                                    }
                                } catch (e) {
                                    // Handle parsing error - show raw response for debugging
                                    console.error('Erreur de parsing JSON:', e);
                                    console.error('Réponse brute:', text);
                                    loginErrorMessage.textContent = 'Une erreur est survenue lors de la connexion. Réponse invalide du serveur.';
                                    loginErrorMessage.style.display = 'block';
                                }
                            })
                            .catch(error => {
                                // Handle network or HTTP errors
                                console.error('Erreur réseau:', error);
                                loginErrorMessage.textContent = 'Une erreur est survenue lors de la connexion. Veuillez vérifier votre connexion.';
                                loginErrorMessage.style.display = 'block';
                            })
                            .finally(() => {
                                // Restore button state
                                submitButton.innerHTML = originalText;
                                submitButton.disabled = false;
                            });
                        });
                    }
                });
            } catch (e) {
                console.log('Error setting up AJAX login: ', e);
            }
        })();
        
// Professional hero section - no carousel functionality needed
    </script>
</body>
</html>