<?php
$path_prefix = '../';
$page_title = 'Page en Préparation | UnitySoftConnect';
include $path_prefix . 'includes/header.php';
?>

<style>
    .coming-soon-container {
        text-align: center;
        max-width: 600px;
        padding: 3rem 2rem;
        background: var(--surface);
        border-radius: var(--radius-xl);
        box-shadow: var(--shadow-xl);
        margin: 2rem auto;
    }

    .logo {
        font-size: 2rem;
        font-weight: 700;
        color: var(--primary);
        margin-bottom: 2rem;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
    }

    .icon-container {
        width: 120px;
        height: 120px;
        background: linear-gradient(135deg, var(--primary), var(--secondary));
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 2rem;
        animation: pulse 2s infinite;
    }

    .icon-container i {
        font-size: 3rem;
        color: white;
    }

    @keyframes pulse {
        0%, 100% { transform: scale(1); }
        50% { transform: scale(1.05); }
    }

    h1 {
        font-family: 'Space Grotesk', sans-serif;
        font-size: 2.5rem;
        font-weight: 700;
        color: var(--text-primary);
        margin-bottom: 1rem;
    }

    .subtitle {
        font-size: 1.25rem;
        color: var(--text-secondary);
        margin-bottom: 2rem;
        line-height: 1.6;
    }

    .features {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1.5rem;
        margin: 2rem 0;
    }

    .feature {
        padding: 1.5rem;
        background: rgba(99, 102, 241, 0.05);
        border-radius: 1rem;
        border: 1px solid rgba(99, 102, 241, 0.1);
    }

    .feature i {
        font-size: 2rem;
        color: var(--primary);
        margin-bottom: 1rem;
    }

    .feature h3 {
        font-size: 1.1rem;
        font-weight: 600;
        color: var(--text-primary);
        margin-bottom: 0.5rem;
    }

    .feature p {
        font-size: 0.9rem;
        color: var(--text-secondary);
        margin: 0;
    }

    .btn-home {
        background: linear-gradient(135deg, var(--primary), var(--secondary));
        color: white;
        padding: 1rem 2rem;
        border-radius: 50px;
        text-decoration: none;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        transition: all 0.3s ease;
        margin-top: 2rem;
    }

    .btn-home:hover {
        transform: translateY(-2px);
        box-shadow: var(--shadow-xl);
        color: white;
    }

    .countdown {
        background: rgba(99, 102, 241, 0.1);
        padding: 1.5rem;
        border-radius: 1rem;
        margin: 2rem 0;
    }

    .countdown h3 {
        color: var(--primary);
        margin-bottom: 1rem;
    }

    .social-links {
        display: flex;
        justify-content: center;
        gap: 1rem;
        margin-top: 2rem;
    }

    .social-links a {
        width: 50px;
        height: 50px;
        background: rgba(99, 102, 241, 0.1);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--primary);
        text-decoration: none;
        transition: all 0.3s ease;
    }

    .social-links a:hover {
        background: var(--primary);
        color: white;
        transform: translateY(-2px);
    }

    @media (max-width: 768px) {
        .coming-soon-container {
            padding: 2rem 1.5rem;
            margin: 1rem;
        }

        h1 {
            font-size: 2rem;
        }

        .features {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="container py-5 mt-5">
    <div class="coming-soon-container">
        <div class="logo">
            <span>⚡</span>
            UnitySoftConnect
        </div>

        <div class="icon-container">
            <i class="fas fa-rocket"></i>
        </div>

        <h1>Page en Préparation</h1>
        <p class="subtitle">
            Nous travaillons dur pour vous offrir une expérience exceptionnelle. 
            Cette page sera bientôt disponible avec des fonctionnalités incroyables !
        </p>

        <div class="features">
            <div class="feature">
                <i class="fas fa-design"></i>
                <h3>Design Moderne</h3>
                <p>Interface utilisateur intuitive et élégante</p>
            </div>
            <div class="feature">
                <i class="fas fa-mobile-alt"></i>
                <h3>Responsive</h3>
                <p>Optimisé pour tous les appareils</p>
            </div>
            <div class="feature">
                <i class="fas fa-bolt"></i>
                <h3>Performance</h3>
                <p>Chargement ultra-rapide</p>
            </div>
        </div>

        <div class="countdown">
            <h3><i class="fas fa-clock"></i> Lancement Prévu</h3>
            <p>Nous finalisons les derniers détails pour vous offrir la meilleure expérience possible.</p>
        </div>

        <a href="<?php echo $path_prefix; ?>index.php" class="btn-home">
            <i class="fas fa-home"></i>
            Retour à l'accueil
        </a>

        <div class="social-links">
            <a href="#" title="Facebook">
                <i class="fab fa-facebook-f"></i>
            </a>
            <a href="#" title="Twitter">
                <i class="fab fa-twitter"></i>
            </a>
            <a href="#" title="Instagram">
                <i class="fab fa-instagram"></i>
            </a>
            <a href="#" title="LinkedIn">
                <i class="fab fa-linkedin-in"></i>
            </a>
        </div>
    </div>
</div>

<?php include $path_prefix . 'includes/footer.php'; ?>