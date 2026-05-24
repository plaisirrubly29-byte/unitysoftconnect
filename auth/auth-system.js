// Système d'authentification UnitySoftConnect - Version PHP/MySQL
class AuthSystem {
    constructor() {
        this.init();
    }

    init() {
        // Initialiser les événements selon la page
        if (document.getElementById('loginForm')) {
            this.initLogin();
        }
        if (document.getElementById('registerForm')) {
            this.initRegister();
        }
    }

    // Initialisation de la page de connexion
    initLogin() {
        const form = document.getElementById('loginForm');
        form.addEventListener('submit', (e) => this.handleLogin(e));
    }

    // Initialisation de la page d'inscription
    initRegister() {
        const form = document.getElementById('registerForm');
        const passwordInput = document.getElementById('password');
        
        form.addEventListener('submit', (e) => this.handleRegister(e));
        if (passwordInput) {
            passwordInput.addEventListener('input', () => this.checkPasswordStrength());
        }
    }

    // Gestion de la connexion
    async handleLogin(e) {
        e.preventDefault();
        
        const formData = new FormData(e.target);
        const email = formData.get('email');
        const password = formData.get('password');

        // Validation basique
        if (!email || !password) {
            this.showAlert('Veuillez remplir tous les champs', 'error');
            return;
        }

        // Afficher le chargement
        this.showLoading(e.target.querySelector('button[type="submit"]'));

        try {
            const response = await fetch('login_process.php', {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.showAlert(data.message, 'success');
                setTimeout(() => {
                    window.location.href = data.redirect;
                }, 1500);
            } else {
                this.showAlert(data.message, 'error');
            }
        } catch (error) {
            this.showAlert('Une erreur est survenue. Veuillez réessayer.', 'error');
        } finally {
            this.hideLoading(e.target.querySelector('button[type="submit"]'));
        }
    }

    // Gestion de l'inscription
    async handleRegister(e) {
        e.preventDefault();
        
        const formData = new FormData(e.target);
        const fullName = formData.get('full_name');
        const email = formData.get('email');
        const password = formData.get('password');
        const confirmPassword = formData.get('confirm_password');

        // Validation
        if (!fullName || !email || !password || !confirmPassword) {
            this.showAlert('Veuillez remplir tous les champs obligatoires', 'error');
            return;
        }

        if (password !== confirmPassword) {
            this.showAlert('Les mots de passe ne correspondent pas', 'error');
            return;
        }

        // Afficher le chargement
        this.showLoading(e.target.querySelector('button[type="submit"]'));

        try {
            const response = await fetch('register_process.php', {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.showAlert(data.message, 'success');
                setTimeout(() => {
                    window.location.href = data.redirect;
                }, 1500);
            } else {
                this.showAlert(data.message, 'error');
            }
        } catch (error) {
            this.showAlert('Une erreur est survenue. Veuillez réessayer.', 'error');
        } finally {
            this.hideLoading(e.target.querySelector('button[type="submit"]'));
        }
    }

    // Vérification de la force du mot de passe
    checkPasswordStrength() {
        const password = document.getElementById('password').value;
        const strengthFill = document.getElementById('strengthFill');
        const strengthText = document.getElementById('strengthText');
        
        if (!strengthFill || !strengthText) return;

        let strength = 0;
        let strengthLabel = 'Faible';
        let color = '#ef4444';

        if (password.length >= 8) strength += 25;
        if (/[a-z]/.test(password)) strength += 25;
        if (/[A-Z]/.test(password)) strength += 25;
        if (/[0-9]/.test(password)) strength += 25;
        if (/[^A-Za-z0-9]/.test(password)) strength += 25;

        if (strength >= 100) {
            strengthLabel = 'Très fort';
            color = '#10b981';
        } else if (strength >= 75) {
            strengthLabel = 'Fort';
            color = '#f59e0b';
        } else if (strength >= 50) {
            strengthLabel = 'Moyen';
            color = '#f59e0b';
        } else if (strength >= 25) {
            strengthLabel = 'Faible';
            color = '#ef4444';
        }

        strengthFill.style.width = `${Math.min(strength, 100)}%`;
        strengthFill.style.backgroundColor = color;
        strengthText.textContent = strengthLabel;
        strengthText.style.color = color;
    }

    // Afficher/masquer le mot de passe
    togglePassword(inputId = 'password') {
        const input = document.getElementById(inputId);
        const icon = document.getElementById(inputId + 'Icon');
        
        if (input && icon) {
            if (input.type === 'password') {
                input.type = 'text';
                icon.className = 'fas fa-eye-slash';
            } else {
                input.type = 'password';
                icon.className = 'fas fa-eye';
            }
        }
    }

    // Afficher une alerte
    showAlert(message, type = 'info') {
        // Créer le conteneur d'alertes s'il n'existe pas
        let container = document.getElementById('alertContainer');
        if (!container) {
            container = document.createElement('div');
            container.id = 'alertContainer';
            container.style.position = 'fixed';
            container.style.top = '20px';
            container.style.right = '20px';
            container.style.zIndex = '9999';
            document.body.appendChild(container);
        }
        
        const alert = document.createElement('div');
        
        const icons = {
            success: 'fas fa-check-circle',
            error: 'fas fa-exclamation-circle',
            warning: 'fas fa-exclamation-triangle',
            info: 'fas fa-info-circle'
        };

        alert.className = `alert alert-${type} alert-dismissible fade show`;
        alert.style.minWidth = '300px';
        alert.style.marginBottom = '10px';
        alert.innerHTML = `
            <i class="${icons[type]}"></i>
            <span>${message}</span>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        `;

        container.appendChild(alert);

        // Supprimer l'alerte après 5 secondes
        setTimeout(() => {
            if (alert.parentNode) {
                alert.parentNode.removeChild(alert);
            }
        }, 5000);
    }

    // Afficher le loading sur un bouton
    showLoading(button) {
        if (button) {
            button.disabled = true;
            const originalContent = button.innerHTML;
            button.setAttribute('data-original-content', originalContent);
            button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> <span>Chargement...</span>';
        }
    }

    // Masquer le loading
    hideLoading(button) {
        if (button) {
            button.disabled = false;
            const originalContent = button.getAttribute('data-original-content');
            if (originalContent) {
                button.innerHTML = originalContent;
            }
        }
    }

    // Déconnexion
    logout() {
        window.location.href = 'logout.php';
    }
}

// Fonctions globales
function togglePassword(inputId = 'password') {
    if (typeof authSystem !== 'undefined') {
        authSystem.togglePassword(inputId);
    }
}

// Initialiser le système d'authentification
const authSystem = new AuthSystem();

// Gestion des boutons sociaux
document.addEventListener('DOMContentLoaded', function() {
    const socialButtons = document.querySelectorAll('.btn-social');
    
    socialButtons.forEach(button => {
        button.addEventListener('click', function() {
            const provider = this.dataset.provider || 'social';
            authSystem.showAlert(`Connexion avec ${provider} sera bientôt disponible`, 'info');
        });
    });
});