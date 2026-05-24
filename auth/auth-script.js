// Système d'authentification UnitySoftConnect
class AuthSystem {
    constructor() {
        this.users = JSON.parse(localStorage.getItem('usc_users') || '[]');
        this.currentUser = JSON.parse(localStorage.getItem('usc_current_user') || 'null');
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
        passwordInput.addEventListener('input', () => this.checkPasswordStrength());
    }

    // Gestion de la connexion
    async handleLogin(e) {
        e.preventDefault();
        
        const formData = new FormData(e.target);
        const email = formData.get('email');
        const password = formData.get('password');
        const remember = formData.get('remember');

        // Validation basique
        if (!email || !password) {
            this.showAlert('Veuillez remplir tous les champs', 'error');
            return;
        }

        // Simulation d'une requête API
        this.showLoading(e.target.querySelector('button[type="submit"]'));
        
        setTimeout(() => {
            const user = this.users.find(u => u.email === email && u.password === password);
            
            if (user) {
                // Connexion réussie
                this.currentUser = user;
                localStorage.setItem('usc_current_user', JSON.stringify(user));
                
                if (remember) {
                    localStorage.setItem('usc_remember', 'true');
                }
                
                this.showAlert('Connexion réussie ! Redirection...', 'success');
                
                setTimeout(() => {
                    window.location.href = '../index.html';
                }, 1500);
            } else {
                this.showAlert('Email ou mot de passe incorrect', 'error');
            }
            
            this.hideLoading(e.target.querySelector('button[type="submit"]'));
        }, 1000);
    }

    // Gestion de l'inscription
    async handleRegister(e) {
        e.preventDefault();
        
        const formData = new FormData(e.target);
        const userData = {
            firstName: formData.get('firstName'),
            lastName: formData.get('lastName'),
            email: formData.get('email'),
            phone: formData.get('phone'),
            password: formData.get('password'),
            confirmPassword: formData.get('confirmPassword'),
            interests: formData.get('interests'),
            terms: formData.get('terms'),
            newsletter: formData.get('newsletter'),
            createdAt: new Date().toISOString(),
            id: Date.now().toString()
        };

        // Validation
        if (!this.validateRegistration(userData)) {
            return;
        }

        // Vérifier si l'email existe déjà
        if (this.users.find(u => u.email === userData.email)) {
            this.showAlert('Cet email est déjà utilisé', 'error');
            return;
        }

        // Simulation d'une requête API
        this.showLoading(e.target.querySelector('button[type="submit"]'));
        
        setTimeout(() => {
            // Ajouter l'utilisateur
            delete userData.confirmPassword;
            this.users.push(userData);
            localStorage.setItem('usc_users', JSON.stringify(this.users));
            
            this.showAlert('Compte créé avec succès ! Redirection vers la connexion...', 'success');
            
            setTimeout(() => {
                window.location.href = 'login.html';
            }, 2000);
            
            this.hideLoading(e.target.querySelector('button[type="submit"]'));
        }, 1500);
    }

    // Validation de l'inscription
    validateRegistration(data) {
        // Vérifier les champs requis
        if (!data.firstName || !data.lastName || !data.email || !data.password) {
            this.showAlert('Veuillez remplir tous les champs obligatoires', 'error');
            return false;
        }

        // Vérifier l'email
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailRegex.test(data.email)) {
            this.showAlert('Veuillez entrer un email valide', 'error');
            return false;
        }

        // Vérifier le mot de passe
        if (data.password.length < 8) {
            this.showAlert('Le mot de passe doit contenir au moins 8 caractères', 'error');
            return false;
        }

        // Vérifier la confirmation du mot de passe
        if (data.password !== data.confirmPassword) {
            this.showAlert('Les mots de passe ne correspondent pas', 'error');
            return false;
        }

        // Vérifier l'acceptation des conditions
        if (!data.terms) {
            this.showAlert('Veuillez accepter les conditions d\'utilisation', 'error');
            return false;
        }

        return true;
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
        
        if (input.type === 'password') {
            input.type = 'text';
            icon.className = 'fas fa-eye-slash';
        } else {
            input.type = 'password';
            icon.className = 'fas fa-eye';
        }
    }

    // Afficher une alerte
    showAlert(message, type = 'info') {
        const container = document.getElementById('alertContainer');
        const alert = document.createElement('div');
        
        const icons = {
            success: 'fas fa-check-circle',
            error: 'fas fa-exclamation-circle',
            warning: 'fas fa-exclamation-triangle',
            info: 'fas fa-info-circle'
        };

        alert.className = `alert alert-${type}`;
        alert.innerHTML = `
            <i class="${icons[type]}"></i>
            <span>${message}</span>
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
        button.disabled = true;
        const originalContent = button.innerHTML;
        button.setAttribute('data-original-content', originalContent);
        button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> <span>Chargement...</span>';
    }

    // Masquer le loading
    hideLoading(button) {
        button.disabled = false;
        const originalContent = button.getAttribute('data-original-content');
        button.innerHTML = originalContent;
    }

    // Déconnexion
    logout() {
        localStorage.removeItem('usc_current_user');
        localStorage.removeItem('usc_remember');
        window.location.href = 'auth/login.html';
    }

    // Vérifier si l'utilisateur est connecté
    isLoggedIn() {
        return this.currentUser !== null;
    }

    // Obtenir l'utilisateur actuel
    getCurrentUser() {
        return this.currentUser;
    }
}

// Fonctions globales
function togglePassword(inputId = 'password') {
    authSystem.togglePassword(inputId);
}

// Initialiser le système d'authentification
const authSystem = new AuthSystem();

// Gestion des boutons sociaux (simulation)
document.addEventListener('DOMContentLoaded', function() {
    const socialButtons = document.querySelectorAll('.btn-social');
    
    socialButtons.forEach(button => {
        button.addEventListener('click', function() {
            const provider = this.classList.contains('google') ? 'Google' : 'Facebook';
            authSystem.showAlert(`Connexion avec ${provider} sera bientôt disponible`, 'info');
        });
    });
});

// Export pour utilisation dans d'autres fichiers
if (typeof module !== 'undefined' && module.exports) {
    module.exports = AuthSystem;
}