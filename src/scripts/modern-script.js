// Navigation mobile
const burger = document.querySelector('.burger');
const nav = document.querySelector('.nav-links');
const navLinks = document.querySelectorAll('.nav-links li');

burger.addEventListener('click', () => {
    // Toggle nav
    nav.classList.toggle('active');
    
    // Burger Animation
    burger.classList.toggle('toggle');
});

// Fermer le menu quand on clique sur un lien
navLinks.forEach(link => {
    link.addEventListener('click', () => {
        nav.classList.remove('active');
        burger.classList.remove('toggle');
    });
});

// Changement de style de la navbar au défilement
window.addEventListener('scroll', () => {
    const navbar = document.querySelector('.navbar');
    if (window.scrollY > 50) {
        navbar.classList.add('scrolled');
    } else {
        navbar.classList.remove('scrolled');
    }
});

// Smooth scrolling pour les ancres
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function(e) {
        e.preventDefault();
        
        const target = document.querySelector(this.getAttribute('href'));
        if (target) {
            window.scrollTo({
                top: target.offsetTop - 80,
                behavior: 'smooth'
            });
        }
    });
});

// Animation au scroll
const animateOnScroll = () => {
    const elements = document.querySelectorAll('.loading');
    
    elements.forEach(element => {
        const elementPosition = element.getBoundingClientRect().top;
        const screenPosition = window.innerHeight / 1.3;
        
        if (elementPosition < screenPosition) {
            element.classList.add('visible');
        }
    });
};

// Initialisation des animations
document.addEventListener('DOMContentLoaded', () => {
    // Ajout des styles de base pour les éléments loading
    const style = document.createElement('style');
    style.textContent = `
        .loading {
            opacity: 0;
            transform: translateY(20px);
            transition: opacity 0.6s ease, transform 0.6s ease;
        }
        .loading.visible {
            opacity: 1;
            transform: translateY(0);
        }
    `;
    document.head.appendChild(style);
    
    window.addEventListener('scroll', animateOnScroll);
    animateOnScroll(); // Vérifier les éléments déjà visibles
});

// Effet de parallaxe pour le hero
window.addEventListener('scroll', () => {
    const scrollPosition = window.pageYOffset;
    const hero = document.querySelector('.hero');
    
    if (hero) {
        hero.style.backgroundPositionY = `${scrollPosition * 0.5}px`;
    }
});

// Animation du texte dans le hero
const heroText = document.querySelector('.hero h1');
if (heroText) {
    const text = heroText.textContent;
    heroText.textContent = '';
    
    let i = 0;
    const typing = setInterval(() => {
        if (i < text.length) {
            heroText.textContent += text.charAt(i);
            i++;
        } else {
            clearInterval(typing);
        }
    }, 50);
}

// Animation des cartes au survol
const cards = document.querySelectorAll('.card');
cards.forEach(card => {
    card.addEventListener('mouseenter', () => {
        card.style.transform = 'translateY(-5px)';
    });
    
    card.addEventListener('mouseleave', () => {
        card.style.transform = 'translateY(0)';
    });
});

// Gestion du formulaire de contact (simulation)
const contactButtons = document.querySelectorAll('.btn[href^="mailto:"]');
contactButtons.forEach(button => {
    button.addEventListener('click', (e) => {
        e.preventDefault();
        alert('Merci pour votre intérêt ! Notre équipe vous contactera bientôt.');
    });
});

// Animation des icônes au chargement
const icons = document.querySelectorAll('.card-icon');
icons.forEach((icon, index) => {
    setTimeout(() => {
        icon.style.opacity = '0';
        icon.style.transform = 'scale(0.5)';
        icon.style.transition = 'all 0.5s ease';
        
        setTimeout(() => {
            icon.style.opacity = '1';
            icon.style.transform = 'scale(1)';
        }, 100);
    }, index * 200);
});

// Gestion du préchargement
window.addEventListener('load', () => {
    document.body.classList.add('loaded');
});

// Effet de survol sur les boutons
const buttons = document.querySelectorAll('.btn');
buttons.forEach(button => {
    button.addEventListener('mouseenter', () => {
        button.style.transform = 'translateY(-2px)';
    });
    
    button.addEventListener('mouseleave', () => {
        button.style.transform = 'translateY(0)';
    });
});

// Animation du footer
const footer = document.querySelector('.footer');
if (footer) {
    window.addEventListener('scroll', () => {
        const footerPosition = footer.getBoundingClientRect().top;
        const screenPosition = window.innerHeight;
        
        if (footerPosition < screenPosition) {
            footer.style.opacity = '1';
            footer.style.transform = 'translateY(0)';
        }
    });
}

// Gestion des animations de chargement
// Cette fonction est gérée par l'animation au scroll