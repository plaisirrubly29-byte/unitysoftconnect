<?php
// Initialize variables to prevent undefined variable warnings
$popular_destinations = [];
$companies = [];
$error_message = '';
$register_error = '';
$success_message = '';

// Check if session is already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Check if this is an AJAX request
$isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';

// Process login if form is submitted
if (isset($_POST['login'])) {
    $username = trim($_POST['email']); // Using 'email' field for username as in the form
    $password = $_POST['password'];
    
    if (empty($username) || empty($password)) {
        $error_message = 'Veuillez remplir tous les champs.';
    } else {
        try {
            // Include database connection
            require_once __DIR__ . '/../config/Database.php';
            $db = getPDO();
            
            // Log successful database connection for debugging
            error_log("Connexion à la base de données réussie");
            
            // Query to find user by nom (name) or email - both can be used for login
            $query = "SELECT id_utilisateur, nom, email, mot_de_passe, rôle, statut FROM utilisateur WHERE nom = ? OR email = ?";
            $stmt = $db->prepare($query);
            $stmt->execute([$username, $username]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user) {
                // Check if account is deactivated
                if (isset($user['statut']) && $user['statut'] == 0) {
                    $error_message = 'Votre compte a été désactivé. Veuillez contacter l\'administrateur.';
                } elseif (password_verify($password, $user['mot_de_passe'])) {
                    // Login successful
                    $_SESSION['user_id'] = $user['id_utilisateur'];
                    $_SESSION['user_nom'] = $user['nom'];
                    $_SESSION['user_email'] = $user['email'];
                    $_SESSION['user_role'] = $user['rôle'];
                    
                    // Redirect based on role
                    $redirect_url = '/Projet_Transport_Interrubain/user/dashboard.php'; // Default to passenger
                    switch ($user['rôle']) {
                        case 'admin':
                            $redirect_url = '/Projet_Transport_Interrubain/admin/';
                            break;
                        case 'agent':
                            $redirect_url = '/Projet_Transport_Interrubain/agent/agent_dashboard.php';
                            break;
                        case 'secretaire':
                        case 'secrétaire':
                            $redirect_url = '/Projet_Transport_Interrubain/agent/secretary_dashboard.php';
                            break;
                        case 'compagnie':
                            $redirect_url = '/Projet_Transport_Interrubain/compagnie/dashboard.php';
                            break;
                        case 'passager':
                        default:
                            $redirect_url = '/Projet_Transport_Interrubain/user/dashboard.php';
                            break;
                    }
                    
                    // For AJAX requests, return JSON response
                    if ($isAjax) {
                        header('Content-Type: application/json');
                        echo json_encode(['success' => true, 'redirect' => $redirect_url]);
                        exit();
                    }
                    
                    header("Location: $redirect_url");
                    exit();
                } else {
                    // Invalid password
                    $error_message = 'Nom d\'utilisateur ou mot de passe incorrect.';
                }
            } else {
                // User not found
                $error_message = 'Nom d\'utilisateur ou mot de passe incorrect.';
            }
        } catch (Exception $e) {
            // Journaliser l'erreur pour le débogage (uniquement en développement)
            $isDevelopment = !defined('ENVIRONMENT') || constant('ENVIRONMENT') !== 'production';
            if ($isDevelopment) {
                error_log("Erreur de connexion : " . $e->getMessage() . ' dans ' . $e->getFile() . ' à la ligne ' . $e->getLine());
                
                // Pour le débogage, stocker l'erreur dans une variable de session
                if (session_status() == PHP_SESSION_ACTIVE) {
                    $_SESSION['debug_error'] = [
                        'message' => $e->getMessage(),
                        'file' => $e->getFile(),
                        'line' => $e->getLine(),
                        'time' => date('Y-m-d H:i:s')
                    ];
                }
            }
            
            $error_message = 'Une erreur est survenue lors de la connexion. Veuillez réessayer plus tard.';
        }
    }
    
    // For AJAX requests with errors, return JSON response
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => $error_message]);
        exit();
    }
}

// Process registration if form is submitted
if (isset($_POST['register'])) {
    $nom = trim($_POST['nom']);
    $email = trim($_POST['email']);
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validate input
    if (empty($nom) || empty($email) || empty($username) || empty($password) || empty($confirm_password)) {
        $register_error = 'Veuillez remplir tous les champs.';
    } elseif ($password !== $confirm_password) {
        $register_error = 'Les mots de passe ne correspondent pas.';
    } elseif (strlen($password) < 8) {
        $register_error = 'Le mot de passe doit contenir au moins 8 caractères.';
    } elseif (!preg_match('/[a-zA-Z]/', $password)) {
        $register_error = 'Le mot de passe doit contenir au moins 1 lettre.';
    } elseif (!preg_match('/\d/', $password)) {
        $register_error = 'Le mot de passe doit contenir au moins 1 chiffre.';
    } elseif (strtolower($password) === strtolower($email)) {
        $register_error = 'Le mot de passe ne doit pas être identique à l\'email.';
    } else {
        try {
            // Include database connection
            require_once __DIR__ . '/../config/Database.php';
            $db = getPDO();
            
            // Log successful database connection for debugging
            error_log("Connexion à la base de données pour inscription réussie");
            
            // Check if email or nom already exists
            $query = "SELECT id_utilisateur FROM utilisateur WHERE email = ? OR nom = ?";
            $stmt = $db->prepare($query);
            $stmt->execute([$email, $nom]);
            if ($stmt->fetch()) {
                $register_error = 'Cet email ou nom d\'utilisateur est déjà utilisé.';
            } else {
                // Insert new user
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $query = "INSERT INTO utilisateur (nom, email, mot_de_passe, rôle) VALUES (?, ?, ?, 'passager')";
                $stmt = $db->prepare($query);
                $stmt->execute([$nom, $email, $hashed_password]);
                
                $success_message = 'Compte créé avec succès ! Vous pouvez maintenant vous connecter.';
            }
        } catch (Exception $e) {
            // Journaliser l'erreur pour le débogage
            error_log("Erreur d'inscription : " . $e->getMessage() . ' dans ' . $e->getFile() . ' a la ligne ' . $e->getLine());
            
            // Pour le débogage, stocker l'erreur dans une variable de session
            if (session_status() == PHP_SESSION_ACTIVE) {
                $_SESSION['debug_register_error'] = [
                    'message' => $e->getMessage(),
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                    'time' => date('Y-m-d H:i:s')
                ];
            }
            
            $register_error = 'Une erreur est survenue lors de l\'inscription. Veuillez reessayer plus tard.';
        }
    }
}

// Function to get real statistics from the database
function getRealStats() {
    try {
        // Use a more robust way to include the Database class
        $databasePath = __DIR__ . '/../config/Database.php';
        if (file_exists($databasePath)) {
            require_once $databasePath;
            $conn = getPDO();
                
            // Get real statistics
            $stats = [];
            
            // 1. Number of active companies
            $stmt = $conn->prepare("SELECT COUNT(*) as count FROM compagnie WHERE statut = 1");
            $stmt->execute();
            $stats['companies'] = $stmt->fetchColumn();
            
            // 2. Number of distinct destinations (unique arrival cities)
            $stmt = $conn->prepare("SELECT COUNT(DISTINCT ville_arrivee) as count FROM trajet");
            $stmt->execute();
            $stats['destinations'] = $stmt->fetchColumn();
            
            return $stats;
        } else {
            // If database file doesn't exist, throw exception
            throw new Exception('Database class could not be loaded');
        }
    } catch (Exception $e) {
        // Return default values if there's an error
        return [
            'companies' => 50,
            'destinations' => 100
        ];
    }
}

// Get real statistics
$realStats = getRealStats();

// You can add database queries here to populate these arrays with actual data
// For example:
// $popular_destinations = getPopularDestinations();
// $companies = getCompanies();

// Get list of active companies for carousel
try {
    // Use a more robust way to include the Database class
    $databasePath = __DIR__ . '/../config/Database.php';
    if (file_exists($databasePath)) {
        require_once $databasePath;
        $conn = getPDO();
        
        $stmt = $conn->prepare("SELECT nom FROM compagnie WHERE statut = 1 ORDER BY nom");
        $stmt->execute();
        $companies = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (Exception $e) {
    $companies = [];
}

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="theme-color" content="#2c3e50">
    <title>TransInter - Plateforme de Transport Interurbain Moderne</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="/Projet_Transport_Interrubain/public/assets/css/responsive.css">
    <link rel="stylesheet" href="/Projet_Transport_Interrubain/public/assets/css/high-dpi.css">
    <link rel="stylesheet" href="/Projet_Transport_Interrubain/public/assets/css/overflow-fix.css">
    <style>
        /* Enhanced professional styles */
        .hero {
            background: linear-gradient(rgba(44, 62, 80, 0.85), rgba(44, 62, 80, 0.9));
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            color: white;
            padding: 0 20px;
        }
        
        .hero-content {
            max-width: 800px;
            background: rgba(0, 0, 0, 0.4);
            border-radius: 15px;
            padding: 40px;
            backdrop-filter: blur(10px);
        }
        
        .hero h1 {
            font-size: 3rem;
            margin-bottom: 20px;
            font-weight: 700;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.5);
        }
        
        .hero p {
            font-size: 1.3rem;
            margin-bottom: 30px;
            opacity: 0.95;
        }
        
        .hero-buttons {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            justify-content: center;
            margin-top: 30px;
        }
        
        .hero-buttons .btn {
            min-width: 200px;
            padding: 15px 25px;
            font-size: 1.1rem;
            border-radius: 30px;
        }
        
        .stats-section {
            background: linear-gradient(135deg, #2c3e50, #1a2530);
            color: white;
            padding: 60px 20px;
            text-align: center;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 30px;
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .stat-item {
            padding: 20px;
        }
        
        .stat-number {
            font-size: 3rem;
            font-weight: 700;
            color: #e74c3c;
            margin-bottom: 10px;
        }
        
        .stat-label {
            font-size: 1.1rem;
            opacity: 0.9;
        }
        
        /* Footer Statistics Styles */
        .footer-stats {
            background: rgba(0, 0, 0, 0.2);
            padding: 20px 0;
            margin-top: 30px;
        }
        
        .stats-container {
            display: flex;
            justify-content: center;
            gap: 40px;
            max-width: 1200px;
            margin: 0 auto;
            flex-wrap: wrap;
        }
        
        .footer-stat-item {
            text-align: center;
            color: white;
        }
        
        .stat-value {
            font-size: 1.8rem;
            font-weight: 700;
            color: #e74c3c;
            display: block;
        }
        
        .stat-label {
            font-size: 1rem;
            opacity: 0.9;
        }
        
        .section {
            padding: 80px 20px;
        }
        
        .section-title {
            text-align: center;
            margin-bottom: 50px;
            color: #2c3e50;
            font-size: 2.5rem;
            font-weight: 700;
            position: relative;
        }
        
        .section-title:after {
            content: '';
            display: block;
            width: 80px;
            height: 4px;
            background: #e74c3c;
            margin: 15px auto;
            border-radius: 2px;
        }
        
        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 40px;
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .feature-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            text-align: center;
            transition: transform 0.3s, box-shadow 0.3s;
        }
        
        .feature-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 40px rgba(0,0,0,0.15);
        }
        
        .feature-icon {
            font-size: 3rem;
            color: #2c3e50;
            margin-bottom: 20px;
        }
        
        .feature-card h3 {
            font-size: 1.5rem;
            margin-bottom: 15px;
            color: #2c3e50;
        }
        
        .app-section {
            background: linear-gradient(to right, #f8f9fa, #e9ecef);
        }
        
        .company-section {
            background: white;
        }
        
        .testimonial-section {
            background: linear-gradient(135deg, #2c3e50, #1a2530);
            color: white;
            text-align: center;
            padding: 80px 20px;
        }
        
        .testimonial-card {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 15px;
            padding: 30px;
            max-width: 800px;
            margin: 0 auto;
            backdrop-filter: blur(10px);
        }
        
        .testimonial-text {
            font-size: 1.2rem;
            font-style: italic;
            margin-bottom: 20px;
            line-height: 1.6;
        }
        
        .testimonial-author {
            font-weight: 600;
            font-size: 1.1rem;
        }
        
        .cta-section {
            background: #e74c3c;
            color: white;
            text-align: center;
            padding: 80px 20px;
        }
        
        .cta-section h2 {
            font-size: 2.5rem;
            margin-bottom: 20px;
        }
        
        .cta-section p {
            font-size: 1.2rem;
            margin-bottom: 30px;
            max-width: 800px;
            margin-left: auto;
            margin-right: auto;
        }
        
        /* Company Carousel */
        .company-carousel {
            margin: 30px 0;
            padding: 20px 0;
            overflow: hidden;
            position: relative;
        }
        
        .carousel-container {
            display: flex;
            animation: scroll 30s linear infinite;
        }
        
        .carousel-item {
            flex: 0 0 auto;
            margin: 0 15px;
            padding: 10px 20px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 20px;
            backdrop-filter: blur(10px);
            color: #ffffff; /* Changed to pure white for better readability */
            font-weight: bold;
            white-space: nowrap;
            transition: transform 0.3s ease, background 0.3s ease;
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.5); /* Added text shadow for better contrast */
        }
        
        .carousel-item:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: scale(1.05);
        }
        
        @keyframes scroll {
            0% { transform: translateX(0); }
            100% { transform: translateX(-50%); }
        }
        
        /* Pause animation on hover */
        .carousel-container:hover {
            animation-play-state: paused;
        }
        
        /* Improved responsive behavior */
        @media (max-width: 768px) {
            .carousel-item {
                padding: 8px 15px;
                font-size: 0.9rem;
                margin: 0 10px;
            }
        }
        
        @media (max-width: 480px) {
            .carousel-item {
                padding: 6px 12px;
                font-size: 0.8rem;
                margin: 0 8px;
            }
        }
        
        /* Company Blocks */
        .company-blocks-container {
            display: flex;
            flex-wrap: nowrap; /* Prevent wrapping to ensure slider behavior */
            overflow-x: auto;
            gap: 20px;
            margin-top: 20px;
            padding: 10px 0;
            scroll-behavior: smooth;
            -ms-overflow-style: none; /* Hide scrollbar IE and Edge */
            scrollbar-width: none; /* Hide scrollbar Firefox */
        }
        
        /* Hide scrollbar for WebKit browsers */
        .company-blocks-container::-webkit-scrollbar {
            display: none;
        }
        
        /* Slider container for company blocks */
        .company-slider-container {
            position: relative;
            overflow: hidden;
            padding: 10px 0;
        }
        
        /* Company blocks */
        .company-block {
            display: flex;
            flex: 0 0 auto; /* Don't grow or shrink, maintain intrinsic size */
            background: rgba(0, 0, 0, 0.3); /* Darker background for better contrast */
            border-radius: 15px;
            padding: 30px 20px;
            min-width: 250px;
            width: 250px; /* Fixed width for consistent sizing */
            height: 120px;
            text-align: center;
            text-decoration: none;
            color: #ffffff; /* Changed to pure white for better readability */
            transition: all 0.3s ease;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            margin: 0;
            align-items: center;
            justify-content: center;
        }
        
        .company-block:hover {
            background: rgba(0, 0, 0, 0.5); /* Darker background on hover for better contrast */
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.2);
        }
        
        .company-name {
            font-weight: bold;
            font-size: 1.3rem;
            margin-bottom: 0;
            color: #ffffff; /* Changed to pure white for better readability */
            text-align: center;
            width: 100%;
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.5); /* Added text shadow for better contrast */
        }
        
        /* Slider controls */
        .slider-controls {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            width: 100%;
            display: flex;
            justify-content: space-between;
            pointer-events: none;
            z-index: 10;
        }
        
        .slider-btn {
            background: rgba(255, 255, 255, 0.3);
            border: none;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
            cursor: pointer;
            pointer-events: auto;
            backdrop-filter: blur(5px);
            transition: background 0.3s ease;
        }
        
        .slider-btn:hover {
            background: rgba(255, 255, 255, 0.5);
        }
        
        .prev-btn {
            margin-left: 10px;
        }
        
        .next-btn {
            margin-right: 10px;
        }
        
        /* Responsive adjustments for slider controls */
        @media (max-width: 768px) {
            .slider-btn {
                width: 30px;
                height: 30px;
                font-size: 1.2rem;
            }
            
            .prev-btn {
                margin-left: 5px;
            }
            
            .next-btn {
                margin-right: 5px;
            }
        }
        
        @media (max-width: 576px) {
            .slider-controls {
                display: none !important; /* Hide controls on very small screens */
            }
        }
        
        /* Responsive adjustments for company blocks */
        @media (max-width: 1200px) {
            .company-block {
                min-width: 200px;
                width: 200px;
                padding: 20px 15px;
            }
        }
        
        @media (max-width: 768px) {
            .company-block {
                min-width: 180px;
                width: 180px;
                padding: 20px 15px;
            }
            
            .company-name {
                font-size: 1.1rem;
            }
        }
        
        @media (max-width: 576px) {
            .company-block {
                min-width: 150px;
                width: 150px;
            }
            
            .company-name {
                font-size: 1rem;
            }
        }
        
        .company-blocks-section {
            margin-top: 40px;
        }
        
        .company-blocks-section h3 {
            color: white;
            text-align: center;
            margin-bottom: 20px;
        }
        
        .search-section {
            margin: -80px auto 80px;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 15px 50px rgba(0,0,0,0.2);
            position: relative;
            z-index: 10;
        }
        
        .search-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }
        
        @media (max-width: 768px) {
            .hero h1 {
                font-size: 2rem;
            }
            
            .hero p {
                font-size: 1.1rem;
            }
            
            .hero-content {
                padding: 20px;
            }
            
            .section-title {
                font-size: 2rem;
            }
            
            .stat-number {
                font-size: 2rem;
            }
            
            .hero-buttons {
                flex-direction: column;
                align-items: center;
            }
            
            .hero-buttons .btn {
                width: 100%;
                max-width: 300px;
            }
            
            /* Responsive styles for footer statistics */
            .stats-container {
                gap: 20px;
            }
            
            .stat-value {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="header-content">
            <div class="logo">
                <img src="./app/core/Images/logo1.png" alt="TransInter Logo">
            </div>
            
            <!-- Navigation links removed as per user request -->
            <div class="nav-links">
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
                    <a href="register.php" class="btn btn-primary">
                        <i class="fas fa-user-plus"></i> Inscription
                    </a>
                <?php endif; ?>
            </div>
            <!-- Menu button for mobile -->
            <button class="menu-toggle" id="menuToggle">
                <i class="fas fa-bars"></i>
            </button>
            <!-- Mobile menu -->
            <div class="mobile-menu" id="mobileMenu">
                <!-- Mobile menu links removed as per user request -->
                <div class="mobile-menu-divider"></div>
                <?php if (isset($_SESSION['user_id']) && !empty($_SESSION['user_id']) && isset($_SESSION['user_nom'])): ?>
                    <a href="<?php echo $dashboard_url; ?>" class="btn btn-primary w-100 mb-10">
                        <i class="fas fa-user"></i> Mon Compte
                    </a>
                <?php else: ?>
                    <button class="btn btn-outline w-100 mb-10" onclick="openModal('loginModal')">
                        <i class="fas fa-sign-in-alt"></i> Connexion
                    </button>
                    <a href="register.php" class="btn btn-primary w-100">
                        <i class="fas fa-user-plus"></i> Inscription
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <!-- Hero Section with Image Slider -->
    <section class="hero">
        <div class="hero-slider-container">
            <div class="hero-slider">
                <div class="slide active">
                    <img src="./app/core/Images/Slide2.jpg" alt="Transport Interurbain Haïti" class="slide-image">
                    <div class="slide-overlay">
                        <div class="hero-content">
                            <h1>Transformez vos déplacements interurbains</h1>
                            <p>La plateforme moderne qui révolutionne vos voyages en Haïti. Réservez, voyagez et suivez vos trajets en temps réel avec TransInter.</p>
                        </div>
                    </div>
                </div>
                <div class="slide">
                    <img src="./app/core/Images/Slide3.jpg" alt="Bus moderne TransInter" class="slide-image">
                    <div class="slide-overlay">
                        <div class="hero-content">
                            <h1>Transport fiable et sécurisé</h1>
                            <p>Découvrez une nouvelle façon de voyager avec nos bus modernes et confortables.</p>
                        </div>
                    </div>
                </div>
                <div class="slide">
                    <img src="./app/core/Images/slide4.jpg" alt="Réservation en ligne TransInter" class="slide-image">
                    <div class="slide-overlay">
                        <div class="hero-content">
                            <h1>Réservez en quelques clics</h1>
                            <p>Notre système de réservation en ligne vous permet de choisir votre siège et votre trajet facilement.</p>
                        </div>
                    </div>
                </div>
                <div class="slide">
                    <img src="./app/core/Images/slide6.jpeg" alt="Compagnies partenaires TransInter" class="slide-image">
                    <div class="slide-overlay">
                        <div class="hero-content">
                            <h1>Nos partenaires de confiance</h1>
                            <p>Travaillez avec les meilleures compagnies de transport du pays.</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Slider Navigation -->
            <div class="slider-nav">
                <button class="slider-btn prev-btn" onclick="changeSlide(-1)">&#10094;</button>
                <button class="slider-btn next-btn" onclick="changeSlide(1)">&#10095;</button>
            </div>
            
            <!-- Slide Indicators -->
            <div class="slide-indicators">
                <span class="indicator active" onclick="currentSlide(1)"></span>
                <span class="indicator" onclick="currentSlide(2)"></span>
                <span class="indicator" onclick="currentSlide(3)"></span>
                <span class="indicator" onclick="currentSlide(4)"></span>
            </div>
        </div>
        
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
        <h2 class="section-title">Pourquoi choisir TransInter ?</h2>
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
        <!-- Company blocks container with slider controls for overflow -->
        <div class="company-slider-container">
            <div class="slider-controls" id="sliderControls" style="display: none;">
                <button class="slider-btn prev-btn" id="prevBtn">&#8249;</button>
                <button class="slider-btn next-btn" id="nextBtn">&#8250;</button>
            </div>
            <div class="company-blocks-container" id="companyBlocksContainer">
                <?php foreach ($companies as $company): ?>
                    <a href="browse_trips.php?company=<?php echo urlencode($company['nom']); ?>" class="company-block">
                        <div class="company-name"><?php echo htmlspecialchars($company['nom']); ?></div>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- Mobile App Section -->
    <section class="section app-section" id="mobile-app">
        <h2 class="section-title">Application Mobile pour Passagers</h2>
        <div class="features-grid">
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-ticket-alt"></i>
                </div>
                <h3>Réserver un voyage facilement</h3>
                <p>Planifiez et réservez vos voyages en quelques clics depuis votre smartphone. Accédez à des centaines de destinations.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-chair"></i>
                </div>
                <h3>Choisir son siège</h3>
                <p>Sélectionnez votre siège préféré lors de la réservation pour un confort optimal pendant votre voyage.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-route"></i>
                </div>
                <h3>Suivre l'évolution du voyage</h3>
                <p>Restez informé en temps réel de l'état de votre voyage, y compris les retards et les changements d'itinéraire.</p>
            </div>
        </div>
    </section>

    <!-- Company System Section -->
    <section class="section company-section" id="company-space">
        <h2 class="section-title">Système Centralisé pour Compagnies</h2>
        <div class="features-grid">
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-bus"></i>
                </div>
                <h3>Gestion complète des bus et du personnel</h3>
                <p>Centralisez la gestion de votre flotte et de vos équipes avec notre interface intuitive et complète.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-calendar-alt"></i>
                </div>
                <h3>Planification organisée des voyages</h3>
                <p>Organisez et planifiez vos trajets efficacement avec notre système de planification avancé.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-chart-line"></i>
                </div>
                <h3>Suivi en temps réel des opérations</h3>
                <p>Surveillez vos opérations en temps réel avec nos outils d'analyse et de reporting.</p>
            </div>
        </div>
        <div class="cta-button text-center mt-40">
            <a href="request_company_registration.php" class="btn btn-primary"><i class="fas fa-sign-in-alt"></i> Demander l'accès compagnie</a>
        </div>
    </section>

    <!-- Testimonials Section -->
    <section class="testimonial-section">
        <h2 class="section-title" style="color: white;">Ce que disent nos clients</h2>
        <div class="testimonial-card">
            <p class="testimonial-text">"TransInter a complètement transformé ma façon de voyager entre les villes. La réservation est simple, les bus sont confortables et le suivi en temps réel me rassure."</p>
            <p class="testimonial-author">- Marie Pierre, Port-au-Prince</p>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="cta-section">
        <h2>Prêt à commencer votre prochaine aventure ?</h2>
        <p>Rejoignez des milliers de passagers qui ont déjà découvert une nouvelle façon de voyager avec TransInter.</p>
        <a href="register.php" class="btn btn-primary">
            <i class="fas fa-user-plus"></i> Créer un compte gratuitement
        </a>
    </section>

    <!-- About TransInter -->
    <section class="section about-section" id="about">
        <div class="container">
            <h2 class="section-title">À propos de TransInter</h2>
            <div class="about-content">
                <p>TransInter est une solution technologique innovante conçue pour transformer l'expérience de voyage interurbain en Haïti. Depuis 2023, nous nous engageons à moderniser le secteur des transports en offrant une plateforme complète qui connecte les passagers aux compagnies de transport de manière efficace et fiable.</p>
                <p>Notre mission est de simplifier les déplacements pour tous les citoyens haïtiens en proposant une solution numérique qui améliore l'organisation, la transparence et la sécurité des voyages interurbains.</p>
                <div class="features-grid mt-40">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-bullseye"></i>
                        </div>
                        <h3>Notre Vision</h3>
                        <p>Devenir la référence incontournable pour les déplacements interurbains en Haïti, en connectant efficacement passagers et compagnies de transport.</p>
                    </div>
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-lightbulb"></i>
                        </div>
                        <h3>Notre Mission</h3>
                        <p>Fournir une plateforme technologique fiable et intuitive qui améliore l'expérience de voyage pour tous les usagers du transport interurbain.</p>
                    </div>
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-handshake"></i>
                        </div>
                        <h3>Nos Valeurs</h3>
                        <p>Innovation, Transparence, Sécurité, Fiabilité et Excellence dans le service client.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer id="contact">
        <div class="footer-content">
            <div class="footer-column">
                <h3>TransInter</h3>
                <p>La solution moderne pour vos déplacements interurbains en Haïti. Connectez-vous aux meilleures compagnies de transport du pays.</p>
                <p style="margin-top: 15px;"><i class="fas fa-map-marker-alt"></i> Port-au-Prince, Haïti</p>
                <p><i class="fas fa-phone"></i> +509 23 45 67 89</p>
                <p><i class="fas fa-envelope"></i> info@transinter.ht</p>
            </div>
            <div class="footer-column">
                <h3>Liens Rapides</h3>
                <ul>
                    <!-- Links removed as per user request -->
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
        
        <!-- Statistics in Footer -->
        <div class="footer-stats">
            <div class="stats-container">
                <div class="footer-stat-item">
                    <span class="stat-value"><?php echo $realStats['companies']; ?></span>
                    <span class="stat-label">Compagnies partenaires</span>
                </div>
                <div class="footer-stat-item">
                    <span class="stat-value"><?php echo $realStats['destinations']; ?></span>
                    <span class="stat-label">Destinations</span>
                </div>
            </div>
        </div>
        
        <div class="copyright">
            <p>&copy; 2023-2025 TransInter. Tous droits réservés. Une solution innovante pour les transports interurbains en Haïti.</p>
        </div>
    </footer>

    <!-- Debug Section -->
    <?php if (isset($_SESSION['debug_error']) || isset($_SESSION['debug_register_error'])): ?>
    <div style="position: fixed; bottom: 0; right: 0; background-color: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; padding: 15px; margin: 10px; border-radius: 5px; max-width: 400px; z-index: 9999;">
        <h3 style="color: #721c24; margin-top: 0;">Debug Info</h3>
        
        <?php if (isset($_SESSION['debug_error'])): ?>
        <div style="margin-bottom: 10px;">
            <strong>Connexion Error:</strong><br>
            <small><?php echo htmlspecialchars($_SESSION['debug_error']['message']); ?></small><br>
            <small>File: <?php echo htmlspecialchars($_SESSION['debug_error']['file']); ?></small><br>
            <small>Line: <?php echo htmlspecialchars($_SESSION['debug_error']['line']); ?></small>
        </div>
        <?php unset($_SESSION['debug_error']); ?>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['debug_register_error'])): ?>
        <div>
            <strong>Register Error:</strong><br>
            <small><?php echo htmlspecialchars($_SESSION['debug_register_error']['message']); ?></small><br>
            <small>File: <?php echo htmlspecialchars($_SESSION['debug_register_error']['file']); ?></small><br>
            <small>Line: <?php echo htmlspecialchars($_SESSION['debug_register_error']['line']); ?></small>
        </div>
        <?php unset($_SESSION['debug_register_error']); ?>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <!-- Login Modal -->
    <div id="loginModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Connexion à votre compte</h2>
                <button class="close-modal" onclick="closeModal('loginModal')">&times;</button>
            </div>
            <div class="modal-body">
                <div id="loginErrorMessage" class="alert alert-error" style="display: none;">
                    <!-- Error message will be populated by JavaScript -->
                </div>
                <form id="loginForm" method="POST" action="/Projet_Transport_Interrubain/app/core/App.php">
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
                    Pas encore de compte ? <a href="register.php">Inscrivez-vous</a>
                </p>
            </div>
        </div>
    </div>

    <!-- Registration Modal -->
    <div id="registerModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Créer un compte</h2>
                <button class="close-modal" onclick="closeModal('registerModal')">&times;</button>
            </div>
            <div class="modal-body">
                <?php if (isset($register_error)): ?>
                <div class="alert alert-error">
                    <?php echo htmlspecialchars($register_error); ?>
                </div>
                <?php endif; ?>
                <?php if (isset($success_message)): ?>
                <div class="alert alert-success">
                    <?php echo htmlspecialchars($success_message); ?>
                </div>
                <?php endif; ?>
                <form method="POST">
                    <div class="form-group">
                        <label for="nom"><i class="fas fa-user"></i> Nom complet</label>
                        <input type="text" id="nom" name="nom" placeholder="Entrez votre nom complet" required>
                    </div>
                    <div class="form-group">
                        <label for="reg_email"><i class="fas fa-envelope"></i> Adresse email</label>
                        <input type="email" id="reg_email" name="email" placeholder="Entrez votre adresse email" required>
                    </div>
                    <div class="form-group">
                        <label for="reg_username"><i class="fas fa-user-tag"></i> Nom d'utilisateur</label>
                        <input type="text" id="reg_username" name="username" placeholder="Choisissez un nom d'utilisateur" required>
                    </div>
                    <div class="form-group">
                        <label for="reg_password"><i class="fas fa-lock"></i> Mot de passe</label>
                        <div style="position: relative;">
                            <input type="password" id="reg_password" name="password" placeholder="Créez un mot de passe" required autocomplete="new-password">
                            <button type="button" onclick="togglePasswordSecure('reg_password')" style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); background: none; border: none; cursor: pointer;" aria-label="Afficher le mot de passe">
                                <i class="fas fa-eye" id="toggleRegPasswordIcon"></i>
                            </button>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="confirm_password"><i class="fas fa-lock"></i> Confirmer le mot de passe</label>
                        <div style="position: relative;">
                            <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirmez votre mot de passe" required autocomplete="new-password">
                            <button type="button" onclick="togglePasswordSecure('confirm_password')" style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); background: none; border: none; cursor: pointer;" aria-label="Afficher le mot de passe">
                                <i class="fas fa-eye" id="toggleConfirmPasswordIcon"></i>
                            </button>
                        </div>
                    </div>
                    <button type="submit" name="register" class="btn btn-primary" style="width: 100%; margin-top: 20px;">
                        <i class="fas fa-user-plus"></i> Créer un compte
                    </button>
                </form>
                <p style="text-align: center; margin-top: 20px;">
                    Déjà inscrit ? <a href="#" onclick="openModal('loginModal')">Connectez-vous</a>
                </p>
            </div>
        </div>
    </div>

    <script>
        // Modal functions (in global scope)
        function openModal(modalId) {
            try {
                console.log('Opening modal: ' + modalId);
                const modal = document.getElementById(modalId);
                if (modal) {
                    modal.style.display = 'flex';
                } else {
                    console.log('Modal not found: ' + modalId);
                }
            } catch (e) {
                console.log('Error opening modal: ', e);
            }
        }

        function closeModal(modalId) {
            try {
                console.log('Closing modal: ' + modalId);
                const modal = document.getElementById(modalId);
                if (modal) {
                    modal.style.display = 'none';
                } else {
                    console.log('Modal not found: ' + modalId);
                }
            } catch (e) {
                console.log('Error closing modal: ', e);
            }
        }

        function switchModal(closeModalId, openModalId) {
            try {
                console.log('Switching from ' + closeModalId + ' to ' + openModalId);
                closeModal(closeModalId);
                openModal(openModalId);
            } catch (e) {
                console.log('Error switching modals: ', e);
            }
        }

        function togglePassword(fieldId) {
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
                
                // Add a temporary attribute to indicate visibility state
                passwordField.setAttribute('data-visible', passwordField.type === 'text');
            } catch (e) {
                console.log('Error toggling password visibility: ', e);
            }
        }

        // Auto-hide password after 5 seconds if visible
        function autoHidePassword(fieldId) {
            const passwordField = document.getElementById(fieldId);
            if (passwordField && passwordField.type === 'text') {
                setTimeout(() => {
                    if (passwordField.getAttribute('data-visible') === 'true') {
                        passwordField.type = 'password';
                        const icon = passwordField.nextElementSibling.querySelector('i');
                        if (icon) {
                            icon.classList.remove('fa-eye-slash');
                            icon.classList.add('fa-eye');
                        }
                        passwordField.setAttribute('data-visible', 'false');
                    }
                }, 5000); // 5 seconds
            }
        }

        // Enhanced toggle function that also sets auto-hide
        function togglePasswordSecure(fieldId) {
            togglePassword(fieldId);
            autoHidePassword(fieldId);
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
        
        // Handle browser back/forward navigation to prevent automatic logout
        window.addEventListener('pageshow', function(event) {
            // If the page is loaded from cache (back/forward navigation)
            if (event.persisted) {
                // Refresh the page to ensure correct session state
                window.location.reload();
            }
        });
        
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
        
        // Company blocks slider functionality
        try {
            document.addEventListener('DOMContentLoaded', function() {
                const companyContainer = document.getElementById('companyBlocksContainer');
                const sliderControls = document.getElementById('sliderControls');
                const prevBtn = document.getElementById('prevBtn');
                const nextBtn = document.getElementById('nextBtn');
                
                if (companyContainer) {
                    // Always enable slider functionality for company blocks
                    companyContainer.style.display = 'flex';
                    companyContainer.style.overflowX = 'auto';
                    companyContainer.style.scrollBehavior = 'smooth';
                    companyContainer.style.padding = '10px';
                    companyContainer.style.gap = '20px';
                    
                    // Show slider controls
                    if (sliderControls) {
                        sliderControls.style.display = 'flex';
                    }
                    
                    // Hide scrollbar but keep functionality
                    companyContainer.style.msOverflowStyle = 'none';
                    companyContainer.style.scrollbarWidth = 'none';
                    
                    // Add CSS for WebKit browsers
                    const style = document.createElement('style');
                    style.innerHTML = `
                        #companyBlocksContainer::-webkit-scrollbar {
                            display: none;
                        }
                        
                        #companyBlocksContainer {
                            -webkit-overflow-scrolling: touch;
                        }
                    `;
                    document.head.appendChild(style);
                    
                    // Add event listeners for slider controls
                    if (prevBtn) {
                        prevBtn.addEventListener('click', function() {
                            companyContainer.scrollBy({
                                left: -300,
                                behavior: 'smooth'
                            });
                        });
                    }
                    
                    if (nextBtn) {
                        nextBtn.addEventListener('click', function() {
                            companyContainer.scrollBy({
                                left: 300,
                                behavior: 'smooth'
                            });
                        });
                    }
                }
            });
        } catch (e) {
            console.log('Error setting up company slider: ', e);
        }
        
        // Handle login form submission via AJAX
        try {
            document.addEventListener('DOMContentLoaded', function() {
                const loginForm = document.getElementById('loginForm');
                const loginErrorMessage = document.getElementById('loginErrorMessage');
                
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
                                    window.location.href = response.redirect;
                                } else {
                                    // Login failed - display error message
                                    loginErrorMessage.textContent = response.error;
                                    loginErrorMessage.style.display = 'block';
                                    
                                    // Clear password field for security
                                    document.getElementById('password').value = '';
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

        // End of main script function
    })();
    
    // Slider functionality
    let currentSlide = 0;
    const slides = document.querySelectorAll('.slide');
    const indicators = document.querySelectorAll('.indicator');
    
    function showSlide(n) {
        // Hide all slides and remove active class from indicators
        slides.forEach(slide => slide.classList.remove('active'));
        indicators.forEach(indicator => indicator.classList.remove('active'));
        
        // Calculate current slide
        currentSlide = (n + slides.length) % slides.length;
        
        // Show current slide and set active indicator
        slides[currentSlide].classList.add('active');
        indicators[currentSlide].classList.add('active');
    }
    
    function changeSlide(n) {
        showSlide(currentSlide + n);
    }
    
    function currentSlide(n) {
        showSlide(n - 1);
    }
    
    // Initialize slider
    if (slides.length > 0) {
        showSlide(0);
        
        // Auto slide every 5 seconds
        setInterval(() => {
            changeSlide(1);
        }, 5000);
    }
    </script>
</body>
</html>