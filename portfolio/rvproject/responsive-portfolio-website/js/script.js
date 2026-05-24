// Sticky Navigation Menu
let nav = document.querySelector("nav");
let scrollBtn = document.querySelector(".scroll-button a");

// Show/hide sticky navigation and scroll button based on scroll position
window.onscroll = function () {
  if (document.documentElement.scrollTop > 20) {
    nav.classList.add("sticky");
    scrollBtn.style.display = "block";
  } else {
    nav.classList.remove("sticky");
    scrollBtn.style.display = "none";
  }
};

// Side Navigation Menu
let body = document.querySelector("body");
let navBar = document.querySelector(".navbar");
let menuBtn = document.querySelector(".menu-btn");
let cancelBtn = document.querySelector(".cancel-btn");

// Open side navigation
menuBtn.onclick = function () {
  navBar.classList.add("active");
  menuBtn.style.opacity = "0";
  menuBtn.style.pointerEvents = "none";
  body.style.overflow = "hidden";
  scrollBtn.style.pointerEvents = "none";
};

const hideNavMenu = () => {
  navBar.classList.remove("active");
  menuBtn.style.opacity = "1";
  menuBtn.style.pointerEvents = "auto";
  body.style.overflow = "auto";
  scrollBtn.style.pointerEvents = "auto";
};

// Close side navigation
cancelBtn.onclick = hideNavMenu;

// Close side navigation when a menu link is clicked
let navLinks = document.querySelectorAll(".menu li a");
navLinks.forEach((link) => {
  link.addEventListener("click", hideNavMenu);
});


// Animation du compteur d'expérience
function animateExperienceCounter() {
  const counter = document.getElementById('experienceCounter');
  const expText = document.getElementById('experienceText');
  const targetNumber = 7;
  let currentNumber = 0;

  // Fonction pour vérifier si l'élément est visible dans la fenêtre
  function isElementInViewport(el) {
    const rect = el.getBoundingClientRect();
    return (
      rect.top >= 0 &&
      rect.left >= 0 &&
      rect.bottom <= (window.innerHeight || document.documentElement.clientHeight) &&
      rect.right <= (window.innerWidth || document.documentElement.clientWidth)
    );
  }

  // Fonction pour démarrer l'animation
  function startAnimation() {
    if (isElementInViewport(counter) && currentNumber === 0) {
      // Animation du compteur
      const interval = setInterval(() => {
        if (currentNumber < targetNumber) {
          currentNumber++;
          counter.textContent = currentNumber;
        } else {
          clearInterval(interval);
          // Afficher le texte avec une animation de fade
          setTimeout(() => {
            expText.style.transition = 'opacity 1s ease';
            expText.style.opacity = '1';
          }, 500);
        }
      }, 100);
    }
  }

  // Démarrer l'animation au scroll
  window.addEventListener('scroll', startAnimation);
  // Vérifier si l'élément est déjà visible au chargement
  window.addEventListener('load', startAnimation);
}

// Initialiser l'animation
document.addEventListener('DOMContentLoaded', animateExperienceCounter);
