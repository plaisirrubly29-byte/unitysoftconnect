<?php
// Navbar for admin panels
$currentPage = basename($_SERVER['PHP_SELF']);
// Get user name for welcome message
$nom = htmlspecialchars($_SESSION['user_nom'] ?? 'Administrateur');
?>
<!-- Header avec menu toggle -->
<header class="dashboard-header">
    <div class="header-logo">
        <a href="/Projet_Transport_Interrubain/admin/" title="Retour à l'accueil">
            <img src="/Projet_Transport_Interrubain/app/core/Images/logo1.png" alt="TransInter Logo" class="logo-img">
        </a>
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
        <a href="/Projet_Transport_Interrubain/admin/" class="<?php echo $currentPage === 'index.php' ? 'active' : ''; ?>">
            <i class="fas fa-home"></i>
            <span>Accueil</span>
        </a>
        <a href="/Projet_Transport_Interrubain/admin/users.php" class="<?php echo $currentPage === 'users.php' ? 'active' : ''; ?>">
            <i class="fas fa-users"></i>
            <span>Gestion des Utilisateurs</span>
        </a>
        <a href="/Projet_Transport_Interrubain/admin/companies.php" class="<?php echo $currentPage === 'companies.php' ? 'active' : ''; ?>">
            <i class="fas fa-building"></i>
            <span>Gestion des Compagnies</span>
        </a>
        <a href="/Projet_Transport_Interrubain/admin/reports.php" class="<?php echo $currentPage === 'reports.php' ? 'active' : ''; ?>">
            <i class="fas fa-chart-bar"></i>
            <span>Rapports et Statistiques</span>
        </a>
        <a href="/Projet_Transport_Interrubain/admin/settings.php" class="<?php echo $currentPage === 'settings.php' ? 'active' : ''; ?>">
            <i class="fas fa-cog"></i>
            <span>Paramètres</span>
        </a>
        
        <!-- Welcome message -->
        <div class="sidebar-welcome">
            <div class="user-name">Bienvenue, <?php echo $nom; ?></div>
        </div>
        
        <!-- Action links at bottom -->
        <a href="/Projet_Transport_Interrubain/logout.php" class="sidebar-action-link">
            <i class="fas fa-sign-out-alt"></i>
            <span>Déconnexion</span>
        </a>
    </nav>
</aside>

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
        
        // Ensure all sidebar links are properly clickable
        const sidebarLinks = document.querySelectorAll('.sidebar-nav a');
        sidebarLinks.forEach(function(link) {
            // Add click event listener to ensure navigation
            link.addEventListener('click', function(e) {
                // Allow the default behavior (navigation)
                // But also provide a fallback in case of issues
                var href = this.getAttribute('href');
                if (href && href !== '#') {
                    // If for some reason the default behavior is prevented, force navigation
                    if (e.defaultPrevented) {
                        window.location.href = href;
                    }
                }
            });
            
            // Ensure the link is focusable
            link.setAttribute('tabindex', '0');
            
            // Add keyboard support
            link.addEventListener('keydown', function(e) {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    this.click();
                }
            });
        });
        
        // Handle action links at bottom
        const actionLinks = document.querySelectorAll('.sidebar-action-link');
        actionLinks.forEach(function(link) {
            // Add tabindex to make links focusable
            link.setAttribute('tabindex', '0');
            
            link.addEventListener('click', function(e) {
                var href = this.getAttribute('href');
                if (href && href !== '#') {
                    window.location.href = href;
                }
            });
            
            // Add keyboard support
            link.addEventListener('keydown', function(e) {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    this.click();
                }
            });
        });
    });
</script>

<style>
/* Logo link styling */
.header-logo a {
    display: inline-block;
    text-decoration: none;
}

.header-logo a:hover {
    opacity: 0.8;
    transition: opacity 0.2s ease;
}

.logo-img {
    cursor: pointer;
    max-height: 40px;
    width: auto;
}
</style>