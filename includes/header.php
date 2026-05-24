<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="description" content="UnitySoftConnect propose des solutions numériques innovantes, formations IT et accompagnement en transformation digitale.">
  <meta name="keywords" content="UnitySoftConnect, transformation digitale, IT, formation, solutions numériques, développement web">
  <meta name="author" content="UnitySoftConnect">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Google Site Verification -->
    <meta name="google-site-verification" content="UnitySoftConnect" />

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php if (isset($page_description)): ?>
    <meta name="description" content="<?php echo htmlspecialchars($page_description); ?>">
    <?php endif; ?>
    <title><?php echo isset($page_title) ? $page_title : 'UnitySoftConnect - Solutions numériques et formation IT'; ?></title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Space+Grotesk:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?php echo isset($path_prefix) ? $path_prefix : ''; ?>src/styles/styles.css">
    <!-- Blog CSS -->
    <link rel="stylesheet" href="<?php echo isset($path_prefix) ? $path_prefix : ''; ?>src/styles/blog.css">
    <!-- Blog Admin CSS -->
    <link rel="stylesheet" href="<?php echo isset($path_prefix) ? $path_prefix : ''; ?>src/styles/blog_admin.css">
    <!-- Theme Toggle Script -->
    <script src="<?php echo isset($path_prefix) ? $path_prefix : ''; ?>src/scripts/theme-toggle.js"></script>
    
    <!-- Text-to-Speech Script -->
    <script>
        // Fonction pour lire le texte à haute voix
        function speakText(text) {
            if ('speechSynthesis' in window) {
                const utterance = new SpeechSynthesisUtterance(text);
                utterance.lang = 'fr-FR';
                utterance.rate = 1.0;
                utterance.pitch = 1.0;
                speechSynthesis.speak(utterance);
            } else {
                alert('Votre navigateur ne supporte pas la synthèse vocale.');
            }
        }
        
        // Fonction pour lire le contenu PDF (titre pour l'instant)
        function speakPDFText(title) {
            speakText("Document PDF : " + title + ". Veuillez télécharger le document pour accéder au contenu complet.");
        }
    </script>
<!-- Google tag (gtag.js) -->
<script async src="https://www.googletagmanager.com/gtag/js?id=G-VM030XSL8Y"></script>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('js', new Date());

  gtag('config', 'G-VM030XSL8Y');
</script>
<script id="Cookiebot" src="https://consent.cookiebot.com/uc.js" data-cbid="29c706fd-2553-4486-b0bc-b9e7d5da1ffe" type="text/javascript" async></script>
     <style>
        /* Modern Auth Modal Design 2025 */
        .modal-backdrop.show {
            backdrop-filter: blur(8px);
            background-color: rgba(15, 23, 42, 0.6);
        }

        .auth-card {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 24px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
            border: 1px solid rgba(255, 255, 255, 0.5);
            overflow: hidden;
            position: relative;
        }

        /* Decorative Background Elements */
        .auth-card::before {
            content: '';
            position: absolute;
            top: -50px;
            right: -50px;
            width: 150px;
            height: 150px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            border-radius: 50%;
            opacity: 0.1;
            z-index: 0;
        }

        .auth-card::after {
            content: '';
            position: absolute;
            bottom: -50px;
            left: -50px;
            width: 150px;
            height: 150px;
            background: linear-gradient(135deg, var(--accent), var(--warning));
            border-radius: 50%;
            opacity: 0.1;
            z-index: 0;
        }

        .auth-header {
            background: transparent;
            padding: 30px 30px 10px;
            border-bottom: none;
            text-align: center;
            position: relative;
            z-index: 1;
        }

        .auth-header .modal-title {
            font-family: 'Space Grotesk', sans-serif;
            font-weight: 700;
            font-size: 1.75rem;
            background: linear-gradient(to right, var(--primary), var(--secondary));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 0.5rem;
        }

        .auth-subtitle {
            color: var(--gray-500);
            font-size: 0.95rem;
        }

        .auth-body {
            padding: 20px 30px 40px;
            position: relative;
            z-index: 1;
        }

        .form-floating > .form-control {
            border-radius: 12px;
            border: 2px solid var(--gray-100);
            background-color: rgba(249, 250, 251, 0.8);
            padding: 1rem 0.75rem;
            height: 3.5rem;
            font-size: 1rem;
            transition: all 0.3s ease;
        }

        .form-floating > .form-control:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.1);
            background-color: #fff;
        }

        .form-floating > label {
            padding: 1rem 0.75rem;
            color: var(--gray-500);
        }

        .btn-auth {
            padding: 14px;
            font-weight: 600;
            border-radius: 12px;
            width: 100%;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            font-size: 0.9rem;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            border: none;
            color: white;
            box-shadow: 0 4px 6px -1px rgba(99, 102, 241, 0.3);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .btn-auth:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 15px -3px rgba(99, 102, 241, 0.4);
            color: white;
        }

        .btn-close-custom {
            position: absolute;
            top: 20px;
            right: 20px;
            background: rgba(0, 0, 0, 0.05);
            border-radius: 50%;
            padding: 8px;
            transition: all 0.2s;
            z-index: 10;
        }

        .btn-close-custom:hover {
            background: rgba(0, 0, 0, 0.1);
            transform: rotate(90deg);
        }

        /* Dark Mode Support for Modal */
        [data-theme="dark"] .auth-card {
            background: rgba(31, 41, 55, 0.95);
            border-color: rgba(255, 255, 255, 0.1);
        }

        [data-theme="dark"] .form-control {
            background-color: rgba(17, 24, 39, 0.8);
            border-color: var(--gray-700);
            color: white;
        }

        [data-theme="dark"] .form-floating > label {
            color: var(--gray-400);
        }
        
        [data-theme="dark"] .auth-subtitle {
            color: var(--gray-400);
        }

        #loginModal .modal-dialog, #signupModal .modal-dialog {
            max-width: 450px;
        }

        @media (max-width: 576px) {
            #loginModal .modal-dialog, #signupModal .modal-dialog {
                max-width: 95vw;
                margin: 10px auto;
            }
        }
     </style>

    <script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-pub-9976456733692397"
     crossorigin="anonymous"></script>

</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark fixed-top modern-nav">
        <div class="container">
            <a class="navbar-brand modern-logo" href="<?php echo isset($path_prefix) ? $path_prefix : ''; ?>index.php">
                <span class="logo-icon"></span>
                <span class="logo-text">UnitySoftConnect</span>
            </a>
            <button class="navbar-toggler modern-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span></span>
                <span></span>
                <span></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto align-items-center">
                    <li class="nav-item">
                        <a class="nav-link modern-nav-link" href="<?php echo isset($path_prefix) ? $path_prefix : ''; ?>index.php#accueil">Accueil</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link modern-nav-link" href="<?php echo isset($path_prefix) ? $path_prefix : ''; ?>index.php#services">Services</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link modern-nav-link" href="<?php echo isset($path_prefix) ? $path_prefix : ''; ?>index.php#portfolio">Portfolio</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link modern-nav-link" href="<?php echo isset($path_prefix) ? $path_prefix : ''; ?>index.php#apropos">À propos</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link modern-nav-link" href="<?php echo isset($path_prefix) ? $path_prefix : ''; ?>pages/courses.php">Cours en ligne</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link modern-nav-link" href="<?php echo isset($path_prefix) ? $path_prefix : ''; ?>blog/index.php">
                            <i class="fas fa-blog"></i> Blog
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link modern-nav-link" href="<?php echo isset($path_prefix) ? $path_prefix : ''; ?>index.php#contact">Contact</a>
                    </li>

                    <li class="nav-item ms-3">
                        <button id="themeToggle" class="theme-toggle modern-theme-btn">
                            <i class="fas fa-moon"></i>
                        </button>
                    </li>
                    <li class="nav-item ms-2">
                        <?php if(isset($_SESSION['user_id'])): ?>
                            <div class="dropdown">
                                <button class="btn btn-modern-cta dropdown-toggle" type="button" id="dropdownMenuButton1" data-bs-toggle="dropdown" aria-expanded="false">
                                    <i class="fas fa-user"></i> <?php echo htmlspecialchars($_SESSION['first_name'] ?? 'Utilisateur'); ?>
                                </button>
                                <ul class="dropdown-menu" aria-labelledby="dropdownMenuButton1">
                                    <?php if (isset($_SESSION['is_admin']) && $_SESSION['is_admin'] == 1): ?>
                                        <li><a class="dropdown-item" href="<?php echo isset($path_prefix) ? $path_prefix : ''; ?>admin/dashboard.php">Dashboard Admin</a></li>
                                        <li><a class="dropdown-item" href="<?php echo isset($path_prefix) ? $path_prefix : ''; ?>blog/admin_pro.php">Admin Blog Pro</a></li>
                                        <li><hr class="dropdown-divider"></li>
                                    <?php endif; ?>
                                    <li><a class="dropdown-item" href="<?php echo isset($path_prefix) ? $path_prefix : ''; ?>dashboard/user_dashboard.php">Tableau de bord</a></li>
                                    <li><a class="dropdown-item" href="<?php echo isset($path_prefix) ? $path_prefix : ''; ?>logout.php">Déconnexion</a></li>
                                </ul>
                            </div>
                        <?php else: ?>
                            <button id="navLoginButton" class="btn btn-modern-cta" data-bs-toggle="modal" data-bs-target="#loginModal">Connexion</button>
                        <?php endif; ?>
                    </li>
                </ul>
            </div>
        </div>
    </nav>
    
    <!-- Script pour ouvrir automatiquement le modal de connexion si requis -->
    <script>
        // Vérifier si le paramètre login_required est présent dans l'URL
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.has('login_required')) {
            // Attendre que le DOM soit prêt
            document.addEventListener('DOMContentLoaded', function() {
                // Ouvrir le modal de connexion
                const loginModal = new bootstrap.Modal(document.getElementById('loginModal'));
                loginModal.show();
            });
        }
    </script>
