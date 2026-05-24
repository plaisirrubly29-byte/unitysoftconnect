<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle ?? 'HospiNet - Gestion Hospitalière') ?></title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?= htmlspecialchars($basePath ?? '') ?>/assets/css/footer_header.css?v=<?= time() ?>">
    <link rel="stylesheet" href="<?= htmlspecialchars($basePath ?? '') ?>/assets/css/auth.css?v=<?= time() ?>">
</head>
<body>

<style>
            * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html, body {
            height: 100%;
            background-color: #f8f9fa;
        }

        body {
            display: flex;
            flex-direction: column;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: #333;
        }

        :root {
            --primary: #066a6a;
            --primary-light: #0ac2a6;
            --secondary: #004c4c;
            --danger: #dc3545;
            --success: #28a745;
            --warning: #ffc107;
            --light-bg: #f8f9fa;
            --white: #ffffff;
            --shadow-sm: 0 2px 8px rgba(0, 0, 0, 0.1);
            --shadow-md: 0 4px 16px rgba(0, 0, 0, 0.12);
        }

        /* ========== HEADER ========== */
        .navbar {
            background: var(--white);
            border-bottom: 1px solid #e9ecef;
            box-shadow: var(--shadow-sm);
            padding: 1rem 0;
        }

        .navbar-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 700;
            color: var(--primary) !important;
            font-size: 20px;
        }

        .navbar-brand i {
            font-size: 28px;
            color: var(--primary-light);
        }

        .navbar-brand:hover {
            color: var(--primary-light) !important;
        }

        .nav-link {
            color: #666 !important;
            font-weight: 500;
            margin-left: 10px;
            transition: all 0.3s ease;
            position: relative;
        }

        .nav-link:hover {
            color: var(--primary) !important;
        }

        .nav-link::after {
            content: '';
            position: absolute;
            bottom: -3px;
            left: 0;
            width: 0;
            height: 2px;
            background: var(--primary-light);
            transition: width 0.3s ease;
        }

        .nav-link:hover::after {
            width: 100%;
        }

        /* ========== MAIN CONTENT ========== */
        main {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
        }

        .auth-wrapper {
            width: 100%;
            max-width: 950px;
        }

        .auth-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: var(--shadow-md);
            background: var(--white);
            animation: slideUp 0.5s ease-out;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .auth-left {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
            padding: 60px 40px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            color: white;
        }

        .auth-left h2 {
            font-size: 32px;
            font-weight: 700;
            margin-bottom: 20px;
            line-height: 1.3;
        }

        .auth-left p {
            font-size: 16px;
            opacity: 0.95;
            margin-bottom: 30px;
            line-height: 1.6;
        }

        .auth-features {
            list-style: none;
        }

        .auth-features li {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 16px;
            font-size: 15px;
        }

        .auth-features i {
            font-size: 20px;
            width: 24px;
            text-align: center;
            color: var(--primary-light);
            flex-shrink: 0;
        }

        .auth-right {
            padding: 60px 40px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .auth-right h3 {
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 10px;
            color: var(--secondary);
        }

        .auth-subtitle {
            color: #999;
            font-size: 14px;
            margin-bottom: 30px;
        }

        /* ========== FORM STYLING ========== */
        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
            font-weight: 600;
            color: var(--secondary);
            margin-bottom: 8px;
            font-size: 14px;
            display: block;
        }

        .form-control {
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            padding: 12px 16px;
            font-size: 15px;
            transition: all 0.3s ease;
            height: auto;
            background-color: #f8f9fa;
        }

        .form-control:focus {
            border-color: var(--primary-light);
            box-shadow: 0 0 0 0.2rem rgba(10, 194, 166, 0.15);
            background-color: white;
        }

        .form-control::placeholder {
            color: #bbb;
        }

        .form-check {
            margin-bottom: 15px;
        }

        .form-check-input {
            border-color: #ddd;
            cursor: pointer;
        }

        .form-check-input:checked {
            background-color: var(--primary-light);
            border-color: var(--primary-light);
        }

        .form-check-label {
            color: #666;
            font-size: 14px;
            cursor: pointer;
            margin-left: 6px;
        }

        .password-wrapper {
            position: relative;
        }

        .password-toggle {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #999;
            background: none;
            border: none;
            padding: 0;
            font-size: 18px;
            transition: color 0.3s ease;
            margin-top: 6px;
        }

        .password-toggle:hover {
            color: var(--primary);
        }

        /* ========== BUTTONS ========== */
        .btn-login {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
            border: none;
            padding: 12px 24px;
            font-weight: 600;
            border-radius: 8px;
            transition: all 0.3s ease;
            width: 100%;
            margin-top: 20px;
            color: white;
            font-size: 16px;
            cursor: pointer;
        }

        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(6, 106, 106, 0.3);
            color: white;
        }

        .btn-login:active {
            transform: translateY(0);
        }

        .btn-link-auth {
            color: var(--primary);
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s ease;
            background: none;
            border: none;
            padding: 0;
            cursor: pointer;
            font-size: 14px;
        }

        .btn-link-auth:hover {
            color: var(--primary-light);
            text-decoration: underline;
        }

        .divider {
            display: flex;
            align-items: center;
            gap: 12px;
            margin: 25px 0;
            color: #ccc;
        }

        .divider::before,
        .divider::after {
            content: '';
            flex: 1;
            height: 1px;
            background: #e0e0e0;
        }

        .divider span {
            font-size: 13px;
            color: #999;
        }

        /* ========== USER TYPE SELECTOR ========== */
        .user-type-selector {
            display: flex;
            gap: 12px;
            margin-bottom: 30px;
        }

        .user-type-option {
            flex: 1;
        }

        .user-type-option input[type="radio"] {
            display: none;
        }

        .user-type-label {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 12px 16px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: 500;
            color: #666;
            background-color: #f8f9fa;
        }

        .user-type-option input[type="radio"]:checked + .user-type-label {
            border-color: var(--primary-light);
            background-color: rgba(10, 194, 166, 0.1);
            color: var(--primary);
        }

        .user-type-label:hover {
            border-color: var(--primary-light);
        }

        /* ========== ALERTS ========== */
        .alert {
            border-radius: 8px;
            border: none;
            margin-bottom: 20px;
        }

        .alert-danger {
            background-color: #fff5f5;
            color: #d32f2f;
        }

        .alert-success {
            background-color: #f1f8f6;
            color: #028a38;
        }

        .alert-info {
            background-color: #f0f7ff;
            color: #0066cc;
        }

        /* ========== FOOTER ========== */
        footer {
            background: var(--white);
            border-top: 1px solid #e9ecef;
            padding: 40px 20px;
            margin-top: auto;
        }

        .footer-content {
            max-width: 1200px;
            margin: 0 auto;
        }

        .footer-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 30px;
            margin-bottom: 30px;
        }

        .footer-section h5 {
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 16px;
            font-size: 15px;
        }

        .footer-section ul {
            list-style: none;
        }

        .footer-section li {
            margin-bottom: 10px;
        }

        .footer-section a {
            color: #666;
            text-decoration: none;
            font-size: 14px;
            transition: color 0.3s ease;
        }

        .footer-section a:hover {
            color: var(--primary-light);
        }

        .footer-bottom {
            border-top: 1px solid #e9ecef;
            padding-top: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
        }

        .footer-copyright {
            color: #999;
            font-size: 14px;
        }

        .footer-social {
            display: flex;
            gap: 16px;
        }

        .footer-social a {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            border-radius: 8px;
            background-color: #f0f0f0;
            color: var(--primary);
            transition: all 0.3s ease;
        }

        .footer-social a:hover {
            background-color: var(--primary);
            color: white;
        }

        /* ========== RESPONSIVE ========== */
        @media (max-width: 768px) {
            main {
                padding: 20px;
            }

            .auth-container {
                grid-template-columns: 1fr;
            }

            .auth-left {
                padding: 40px 30px;
                text-align: center;
            }

            .auth-left h2 {
                font-size: 24px;
            }

            .auth-right {
                padding: 40px 30px;
            }

            .footer-grid {
                grid-template-columns: 1fr;
                gap: 20px;
            }

            .footer-bottom {
                flex-direction: column;
                text-align: center;
            }
        }

        @media (max-width: 576px) {
            .navbar-brand {
                font-size: 18px;
            }

            .auth-left {
                padding: 30px 20px;
            }

            .auth-left h2 {
                font-size: 20px;
            }

            .auth-right {
                padding: 30px 20px;
            }

            .auth-right h3 {
                font-size: 20px;
            }
        }
</style>
    <!-- ========== HEADER ========== -->
    <nav class="navbar navbar-expand-lg">
        <div class="container-fluid" style="max-width: 1200px; margin: 0 auto;">
            <a class="navbar-brand" href="<?= htmlspecialchars($basePath ?? '/') ?>">
                <i class="fas fa-hospital"></i>
                <span>HospiNet</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="<?= htmlspecialchars($basePath ?? '/') ?>">
                            <i class="fas fa-home"></i> Accueil
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= htmlspecialchars(($basePath ?? '/') . '/login') ?>">
                            <i class="fas fa-sign-in-alt"></i> Connexion
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= htmlspecialchars(($basePath ?? '/') . '/register') ?>">
                            <i class="fas fa-user-plus"></i> S'inscrire
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- ========== MAIN CONTENT ========== -->
    <main>
        <div class="auth-wrapper">
            <?php echo $pageContent ?? ''; ?>
        </div>
    </main>

    <!-- ========== FOOTER ========== -->
    <footer>
        <div class="footer-content">
            <div class="footer-grid">
                <div class="footer-section">
                    <h5><i class="fas fa-hospital"></i> HospiNet</h5>
                    <p style="color: #999; font-size: 14px;">Plateforme de gestion hospitalière moderne et sécurisée pour optimiser les services de santé.</p>
                </div>
                <div class="footer-section">
                    <h5>Navigation</h5>
                    <ul>
                        <li><a href="<?= htmlspecialchars($basePath ?? '/') ?>">Accueil</a></li>
                        <li><a href="<?= htmlspecialchars(($basePath ?? '/') . '/login') ?>">Connexion</a></li>
                        <li><a href="<?= htmlspecialchars(($basePath ?? '/') . '/register') ?>">S'inscrire</a></li>
                    </ul>
                </div>
                <div class="footer-section">
                    <h5>Support</h5>
                    <ul>
                        <li><a href="#">Contact</a></li>
                        <li><a href="#">FAQ</a></li>
                        <li><a href="#">Documentation</a></li>
                    </ul>
                </div>
                <div class="footer-section">
                    <h5>Légal</h5>
                    <ul>
                        <li><a href="#">Conditions d'utilisation</a></li>
                        <li><a href="#">Politique de confidentialité</a></li>
                        <li><a href="#">Mentions légales</a></li>
                    </ul>
                </div>
            </div>

            <div class="footer-bottom">
                <div class="footer-copyright">
                    &copy; 2025 HospiNet. Tous droits réservés.
                </div>
                <div class="footer-social">
                    <a href="#" title="Facebook"><i class="fab fa-facebook-f"></i></a>
                    <a href="#" title="Twitter"><i class="fab fa-twitter"></i></a>
                    <a href="#" title="LinkedIn"><i class="fab fa-linkedin-in"></i></a>
                    <a href="#" title="Instagram"><i class="fab fa-instagram"></i></a>
                </div>
            </div>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        // Password visibility toggle
        document.querySelectorAll('.password-toggle').forEach(btn => {
            btn.addEventListener('click', function() {
                const input = this.previousElementSibling;
                const icon = this.querySelector('i');
                if (input.type === 'password') {
                    input.type = 'text';
                    icon.classList.remove('fa-eye-slash');
                    icon.classList.add('fa-eye');
                } else {
                    input.type = 'password';
                    icon.classList.remove('fa-eye');
                    icon.classList.add('fa-eye-slash');
                }
            });
        });
    </script>
</body>
</html>
