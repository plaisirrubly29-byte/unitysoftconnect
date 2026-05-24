    <!-- Footer -->
    <footer>
        <div class="container">
            <div class="row">
                <div class="col-lg-4 mb-4 mb-lg-0">
                    <h3 class="mb-3">UnitySoftConnect</h3>
                    <p>Votre partenaire de confiance pour toutes vos solutions digitales. Innovation, qualité et résultats garantis.</p>
                    <div class="social-icons mt-4">
                        <a href="<?php echo isset($path_prefix) ? $path_prefix : ''; ?>pages/coming-soon.php"><i class="fab fa-facebook-f"></i></a>
                        <a href="<?php echo isset($path_prefix) ? $path_prefix : ''; ?>pages/coming-soon.php"><i class="fab fa-twitter"></i></a>
                        <a href="<?php echo isset($path_prefix) ? $path_prefix : ''; ?>pages/coming-soon.php"><i class="fab fa-instagram"></i></a>
                        <a href="<?php echo isset($path_prefix) ? $path_prefix : ''; ?>pages/coming-soon.php"><i class="fab fa-linkedin-in"></i></a>
                    </div>
                </div>
                <div class="col-lg-2 col-md-6 mb-4 mb-md-0">
                    <div class="footer-links">
                        <h5>Liens rapides</h5>
                        <ul>
                            <li><a href="<?php echo isset($path_prefix) ? $path_prefix : ''; ?>index.php#accueil">Accueil</a></li>
                            <li><a href="<?php echo isset($path_prefix) ? $path_prefix : ''; ?>index.php#services">Services</a></li>
                            <li><a href="<?php echo isset($path_prefix) ? $path_prefix : ''; ?>index.php#portfolio">Portfolio</a></li>
                            <li><a href="<?php echo isset($path_prefix) ? $path_prefix : ''; ?>index.php#apropos">À propos</a></li>
                            <li><a href="<?php echo isset($path_prefix) ? $path_prefix : ''; ?>index.php#cours">Cours</a></li>
                            <li><a href="<?php echo isset($path_prefix) ? $path_prefix : ''; ?>index.php#temoignages">Témoignages</a></li>
                        </ul>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 mb-4 mb-md-0">
                    <div class="footer-links">
                        <h5>Services</h5>
                        <ul>
                            <li><a href="<?php echo isset($path_prefix) ? $path_prefix : ''; ?>pages/coming-soon.php">Développement Web</a></li>
                            <li><a href="<?php echo isset($path_prefix) ? $path_prefix : ''; ?>pages/coming-soon.php">Design Graphique</a></li>
                            <li><a href="<?php echo isset($path_prefix) ? $path_prefix : ''; ?>pages/coming-soon.php">Montage Vidéo</a></li>
                            <li><a href="<?php echo isset($path_prefix) ? $path_prefix : ''; ?>pages/coming-soon.php">Marketing Digital</a></li>
                            <li><a href="<?php echo isset($path_prefix) ? $path_prefix : ''; ?>pages/coming-soon.php">Cours en Ligne</a></li>
                        </ul>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="footer-links">
                        <h5>Contact</h5>
                        <ul>
                            <li><i class="fas fa-map-marker-alt me-2"></i> 9, Imp Doyen, Rue Bercy, Av. Maïs Gate 5, Tabarre, Ouest, HT</li>
                            <li><i class="fas fa-phone me-2"></i> +509 41 30 07 27</li>
                            <li><i class="fas fa-envelope me-2"></i> adminunitysc@gmail.com</li>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="copyright">
                <p>&copy; 2025 UnitySoftConnect. Tous droits réservés.</p>
            </div>
        </div>
    </footer>

    <!-- Auth Modals -->
    <div class="modal fade" id="loginModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content auth-card">
                <div class="modal-header auth-header d-flex flex-column align-items-center justify-content-center border-0 pb-0">
                    <button type="button" class="btn-close-custom" data-bs-dismiss="modal" aria-label="Close"></button>
                    <h5 class="modal-title mb-1">Bon retour !</h5>
                    <p class="auth-subtitle mb-0">Connectez-vous pour accéder à votre espace</p>
                </div>
                <div class="modal-body auth-body pt-4">
                    <form id="indexLoginForm" action="<?php echo isset($path_prefix) ? $path_prefix : ''; ?>auth/login_process.php" method="POST">
                        <div id="indexLoginError" class="alert alert-danger d-none"></div>
                        
                        <div class="form-floating mb-3">
                            <input type="email" name="email" class="form-control" id="indexLoginEmail" required placeholder="nom@exemple.com">
                            <label for="indexLoginEmail">Adresse Email</label>
                        </div>
                        
                        <div class="form-floating mb-4">
                            <input type="password" name="password" class="form-control" id="indexLoginPassword" required placeholder="Votre mot de passe">
                            <label for="indexLoginPassword">Mot de passe</label>
                        </div>
                        
                        <button type="submit" class="btn btn-modern-cta btn-auth mb-4">Se connecter</button>
                        
                        <div class="position-relative text-center mb-4">
                            <hr class="position-absolute w-100 top-50 translate-middle-y my-0" style="opacity: 0.1;">
                            <span class="position-relative bg-white px-3 text-muted small text-uppercase fw-bold">Ou continuer avec</span>
                        </div>
                        
                        <div class="d-flex justify-content-center gap-3 mb-4">
                            <a href="<?php echo isset($path_prefix) ? $path_prefix : ''; ?>auth/google_login.php" class="btn btn-outline-danger rounded-circle d-flex align-items-center justify-content-center border-2" style="width: 50px; height: 50px; transition: all 0.2s;" title="Google">
                                <i class="fab fa-google fa-lg"></i>
                            </a>
                            <a href="<?php echo isset($path_prefix) ? $path_prefix : ''; ?>auth/facebook_login.php" class="btn btn-outline-primary rounded-circle d-flex align-items-center justify-content-center border-2" style="width: 50px; height: 50px; transition: all 0.2s;" title="Facebook">
                                <i class="fab fa-facebook-f fa-lg"></i>
                            </a>
                            <a href="<?php echo isset($path_prefix) ? $path_prefix : ''; ?>auth/apple_login.php" class="btn btn-outline-dark rounded-circle d-flex align-items-center justify-content-center border-2" style="width: 50px; height: 50px; transition: all 0.2s;" title="Apple">
                                <i class="fab fa-apple fa-lg"></i>
                            </a>
                        </div>
                        
                        <div class="text-center">
                            <p class="mb-0 text-muted">Pas encore de compte ? <a href="#" class="fw-bold text-decoration-none" style="color: var(--primary);" data-bs-toggle="modal" data-bs-target="#signupModal" data-bs-dismiss="modal">Créer un compte</a></p>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="signupModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content auth-card">
                <div class="modal-header auth-header d-flex flex-column align-items-center justify-content-center border-0 pb-0">
                    <button type="button" class="btn-close-custom" data-bs-dismiss="modal" aria-label="Close"></button>
                    <h5 class="modal-title mb-1">Rejoignez-nous</h5>
                    <p class="auth-subtitle mb-0">Créez votre compte en quelques secondes</p>
                </div>
                <div class="modal-body auth-body pt-4">
                    <form id="indexSignupForm" action="<?php echo isset($path_prefix) ? $path_prefix : ''; ?>auth/register_process.php" method="POST">
                        <div id="indexSignupError" class="alert alert-danger d-none"></div>
                        <div id="indexSignupSuccess" class="alert alert-success d-none"></div>
                        
                        <div class="form-floating mb-3">
                            <input type="text" name="full_name" class="form-control" id="indexSignupFullName" required placeholder="John Doe">
                            <label for="indexSignupFullName">Nom complet</label>
                        </div>
                        
                        <div class="form-floating mb-3">
                            <input type="email" name="email" class="form-control" id="indexSignupEmail" required placeholder="nom@exemple.com">
                            <label for="indexSignupEmail">Adresse Email</label>
                        </div>
                        
                        <div class="form-floating mb-3">
                            <input type="password" name="password" class="form-control" id="indexSignupPassword" required placeholder="8 caractères minimum">
                            <label for="indexSignupPassword">Mot de passe</label>
                        </div>
                        
                        <div class="form-floating mb-4">
                            <input type="password" name="confirm_password" class="form-control" id="indexSignupConfirmPassword" required placeholder="Répétez le mot de passe">
                            <label for="indexSignupConfirmPassword">Confirmer le mot de passe</label>
                        </div>
                        
                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" id="indexSignupTerms" required>
                            <label class="form-check-label small" for="indexSignupTerms">J'accepte les Conditions d'utilisation et la Politique de confidentialité</label>
                        </div>
                        
                        <button type="submit" class="btn btn-modern-cta btn-auth mb-4">S'inscrire</button>
                        
                        <div class="position-relative text-center mb-4">
                            <hr class="position-absolute w-100 top-50 translate-middle-y my-0" style="opacity: 0.1;">
                            <span class="position-relative bg-white px-3 text-muted small text-uppercase fw-bold">Ou s'inscrire avec</span>
                        </div>
                        
                        <div class="d-flex justify-content-center gap-3 mb-4">
                            <a href="<?php echo isset($path_prefix) ? $path_prefix : ''; ?>auth/google_login.php" class="btn btn-outline-danger rounded-circle d-flex align-items-center justify-content-center border-2" style="width: 50px; height: 50px; transition: all 0.2s;" title="Google">
                                <i class="fab fa-google fa-lg"></i>
                            </a>
                            <a href="<?php echo isset($path_prefix) ? $path_prefix : ''; ?>auth/facebook_login.php" class="btn btn-outline-primary rounded-circle d-flex align-items-center justify-content-center border-2" style="width: 50px; height: 50px; transition: all 0.2s;" title="Facebook">
                                <i class="fab fa-facebook-f fa-lg"></i>
                            </a>
                            <a href="<?php echo isset($path_prefix) ? $path_prefix : ''; ?>auth/apple_login.php" class="btn btn-outline-dark rounded-circle d-flex align-items-center justify-content-center border-2" style="width: 50px; height: 50px; transition: all 0.2s;" title="Apple">
                                <i class="fab fa-apple fa-lg"></i>
                            </a>
                        </div>
                        
                        <div class="text-center">
                            <p class="mb-0 text-muted">Déjà un compte ? <a href="#" class="fw-bold text-decoration-none" style="color: var(--primary);" data-bs-toggle="modal" data-bs-target="#loginModal" data-bs-dismiss="modal">Se connecter</a></p>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Custom JS -->
    <script>
        // Navbar scroll effect
        window.addEventListener('scroll', function() {
            const navbar = document.querySelector('.navbar');
            const scrolled = window.scrollY > 10;
            
            if (scrolled) {
                navbar.classList.add('scrolled');
            } else {
                navbar.classList.remove('scrolled');
            }
        });

        // Fermer le menu mobile lors du clic sur un lien
        document.querySelectorAll('.navbar-nav .nav-link').forEach(link => {
            link.addEventListener('click', () => {
                const navbarCollapse = document.querySelector('.navbar-collapse');
                if (navbarCollapse.classList.contains('show')) {
                    const bsCollapse = new bootstrap.Collapse(navbarCollapse);
                    bsCollapse.hide();
                }
            });
        });

        // Smooth scrolling for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const targetId = this.getAttribute('href');
                const target = document.querySelector(targetId);
                if (target) {
                    const navbarHeight = document.querySelector('.navbar').offsetHeight;
                    const targetPosition = target.offsetTop - navbarHeight - 20;
                    
                    window.scrollTo({
                        top: targetPosition,
                        behavior: 'smooth'
                    });
                }
            });
        });

        // Counter animation for stats
        let counterAnimated = false;
        function animateCounter() {
            if (counterAnimated) return;
            
            const counters = document.querySelectorAll('.stat-number');
            
            counters.forEach(counter => {
                let targetText = counter.innerText;
                let target = parseFloat(targetText.replace(/[^0-9.]/g, ''));
                if (isNaN(target)) target = parseFloat(counter.getAttribute('data-count'));
                if (isNaN(target)) return;
                
                let count = 0;
                const increment = target / 100;
                
                const updateCounter = () => {
                    if (count < target) {
                        count += increment;
                        counter.innerText = Math.ceil(count) + (targetText.includes('+') ? '+' : '') + (targetText.includes('%') ? '%' : '');
                        requestAnimationFrame(updateCounter);
                    } else {
                        counter.innerText = targetText || target;
                    }
                };
                
                updateCounter();
            });
            
            counterAnimated = true;
        }

        // Intersection Observer for animations
        const observerOptions = {
            threshold: 0.3,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    if (entry.target.classList.contains('stats') && !counterAnimated) {
                        animateCounter();
                        counterAnimated = true;
                    } else if (entry.target.classList.contains('hero-stats') && !counterAnimated) {
                        animateCounter(); // Fallback if hero stats is the trigger
                    }
                    entry.target.style.opacity = 1;
                    entry.target.style.transform = 'translateY(0)';
                }
            });
        }, observerOptions);

        document.querySelectorAll('.animate-fadeInUp').forEach(el => {
            el.style.opacity = 0;
            el.style.transform = 'translateY(30px)';
            el.style.transition = 'opacity 0.8s ease, transform 0.8s ease';
            observer.observe(el);
        });
        
        const statsSection = document.querySelector('.stats');
        if (statsSection) {
            observer.observe(statsSection);
        }

        // Filters and Theme Toggle
        document.addEventListener('DOMContentLoaded', function() {
            // Theme Toggle
            const themeToggle = document.getElementById('themeToggle');
            if (themeToggle) {
                const currentTheme = localStorage.getItem('theme');
                if (currentTheme === 'dark') {
                    document.documentElement.setAttribute('data-theme', 'dark');
                    themeToggle.innerHTML = '<i class="fas fa-sun"></i>';
                }
                themeToggle.addEventListener('click', function() {
                    const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
                    if (isDark) {
                        document.documentElement.removeAttribute('data-theme');
                        localStorage.removeItem('theme');
                        this.innerHTML = '<i class="fas fa-moon"></i>';
                    } else {
                        document.documentElement.setAttribute('data-theme', 'dark');
                        localStorage.setItem('theme', 'dark');
                        this.innerHTML = '<i class="fas fa-sun"></i>';
                    }
                });
            }

            // Course Filters
            const filterButtons = document.querySelectorAll('.filter-btn');
            const courseItems = document.querySelectorAll('.course-item');
            if (filterButtons.length > 0) {
                filterButtons.forEach(button => {
                    button.addEventListener('click', () => {
                        filterButtons.forEach(btn => btn.classList.remove('active'));
                        button.classList.add('active');
                        const filterValue = button.getAttribute('data-filter');
                        courseItems.forEach(item => {
                            const itemCategory = item.getAttribute('data-category');
                            if (filterValue === 'all' || itemCategory === filterValue) {
                                item.style.display = 'block';
                                item.classList.remove('hidden');
                            } else {
                                item.classList.add('hidden');
                                setTimeout(() => {
                                    if (item.classList.contains('hidden')) {
                                        item.style.display = 'none';
                                    }
                                }, 300);
                            }
                        });
                    });
                });
            }

            // Portfolio Filters
            const portfolioFilterButtons = document.querySelectorAll('.portfolio-filter-btn');
            const portfolioItems = document.querySelectorAll('.portfolio-item');
            if (portfolioFilterButtons.length > 0) {
                portfolioFilterButtons.forEach(button => {
                    button.addEventListener('click', () => {
                        portfolioFilterButtons.forEach(btn => btn.classList.remove('active'));
                        button.classList.add('active');
                        const filterValue = button.getAttribute('data-filter');
                        portfolioItems.forEach(item => {
                            const itemCategory = item.getAttribute('data-category');
                            if (filterValue === 'all' || itemCategory === filterValue) {
                                item.style.display = 'block';
                                item.classList.remove('hidden');
                            } else {
                                item.classList.add('hidden');
                                setTimeout(() => {
                                    if (item.classList.contains('hidden')) {
                                        item.style.display = 'none';
                                    }
                                }, 300);
                            }
                        });
                    });
                });
            }

            // Auth Forms
            const loginForm = document.getElementById('indexLoginForm');
            if (loginForm) {
                loginForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    const formData = new FormData(this);
                    const errorDiv = document.getElementById('indexLoginError');
                    errorDiv.classList.add('d-none');
                    
                    fetch(this.action, {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            // Rediriger vers l'URL fournie par le serveur ou recharger la page
                            if (data.redirect) {
                                window.location.href = data.redirect;
                            } else {
                                window.location.reload();
                            }
                        } else {
                            errorDiv.textContent = data.message;
                            errorDiv.classList.remove('d-none');
                        }
                    })
                    .catch(error => {
                        errorDiv.textContent = "Une erreur est survenue.";
                        errorDiv.classList.remove('d-none');
                    });
                });
            }
            
            const signupForm = document.getElementById('indexSignupForm');
            if (signupForm) {
                signupForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    const formData = new FormData(this);
                    const errorDiv = document.getElementById('indexSignupError');
                    const successDiv = document.getElementById('indexSignupSuccess');
                    errorDiv.classList.add('d-none');
                    successDiv.classList.add('d-none');
                    
                    const password = formData.get('password');
                    const confirmPassword = formData.get('confirm_password');
                    
                    if (password !== confirmPassword) {
                         errorDiv.textContent = "Les mots de passe ne correspondent pas.";
                         errorDiv.classList.remove('d-none');
                         return;
                    }
                    
                    fetch(this.action, {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            successDiv.textContent = data.message;
                            successDiv.classList.remove('d-none');
                            // Rediriger vers l'URL fournie par le serveur ou recharger la page
                            setTimeout(() => {
                                if (data.redirect) {
                                    window.location.href = data.redirect;
                                } else {
                                    window.location.reload();
                                }
                            }, 1500);
                        } else {
                            errorDiv.textContent = data.message;
                            errorDiv.classList.remove('d-none');
                        }
                    })
                    .catch(error => {
                        errorDiv.textContent = "Une erreur est survenue.";
                        errorDiv.classList.remove('d-none');
                    });
                });
            }
        });

        // Portfolio Modal Redirection
        function openPortfolioModal(projectId) {
            const pathPrefix = "<?php echo isset($path_prefix) ? $path_prefix : ''; ?>";
            const projectPages = {
                'hospinet': pathPrefix + 'portfolio/hospinet.php',
                'transinter': pathPrefix + 'portfolio/transinter.php',
                'rvlauture': pathPrefix + 'portfolio/rvproject/responsive-portfolio-website/index.html',
                'soniclab': pathPrefix + 'portfolio/soniclab/index.html'
            };
            
            const page = projectPages[projectId];
            if (page) {
                window.location.href = page;
            } else {
                window.location.href = pathPrefix + 'pages/coming-soon.php';
            }
        }
        
        // Fonction pour ouvrir le modal de connexion et enregistrer le cours cible
        function openLoginModal(courseId) {
            // Enregistrer le cours cible dans la session via une requête AJAX
            fetch('<?php echo isset($path_prefix) ? $path_prefix : ''; ?>auth/save_course_redirect.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'course_id=' + encodeURIComponent(courseId)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Ouvrir le modal de connexion
                    const loginModal = new bootstrap.Modal(document.getElementById('loginModal'));
                    loginModal.show();
                } else {
                    console.error('Erreur lors de l\'enregistrement du cours cible:', data.message);
                    // Même en cas d'erreur, on ouvre le modal
                    const loginModal = new bootstrap.Modal(document.getElementById('loginModal'));
                    loginModal.show();
                }
            })
            .catch(error => {
                console.error('Erreur:', error);
                // En cas d'erreur, on ouvre quand même le modal
                const loginModal = new bootstrap.Modal(document.getElementById('loginModal'));
                loginModal.show();
            });
        }
        
        // Fonction globale pour gérer l'ouverture du modal de connexion
        window.openLoginModal = openLoginModal;
    </script>
    <script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-pub-9976456733692397"
     crossorigin="anonymous"></script>
<!-- Test -->
<ins class="adsbygoogle"
     style="display:block"
     data-ad-client="ca-pub-9976456733692397"
     data-ad-slot="9180456562"
     data-ad-format="auto"
     data-full-width-responsive="true"></ins>
<script>
     (adsbygoogle = window.adsbygoogle || []).push({});
</script>
</body>
</html>
