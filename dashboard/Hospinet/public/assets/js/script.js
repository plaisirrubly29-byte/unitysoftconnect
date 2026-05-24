// public/assets/js/script.js
document.addEventListener('DOMContentLoaded', function () {
  // Effet de scroll pour le header
  const header = document.querySelector('.navbar');
  if (header) {
    window.addEventListener('scroll', () => {
      if (window.scrollY > 40) header.classList.add('shadow-sm');
      else header.classList.remove('shadow-sm');
    });
  }
  
  // Animation des cartes de service
  document.querySelectorAll('.service-card').forEach((el, i) => {
    el.style.opacity = 0;
    setTimeout(() => el.style.transition = 'opacity 600ms ease', i * 150);
    setTimeout(() => el.style.opacity = 1, 100 + i * 150);
  });
  
  // Animation des cartes du dashboard
  document.querySelectorAll('.dashboard-card').forEach((el, i) => {
    el.style.opacity = 0;
    setTimeout(() => el.style.transition = 'opacity 600ms ease, transform 600ms ease', i * 100);
    setTimeout(() => el.style.opacity = 1, 200 + i * 100);
    setTimeout(() => el.style.transform = 'translateY(0)', 200 + i * 100);
  });
  
  // Fonction de copie pour les mots de passe
  const copyButtons = document.querySelectorAll('[data-copy-target]');
  copyButtons.forEach(button => {
    button.addEventListener('click', function() {
      const targetId = this.getAttribute('data-copy-target');
      const targetElement = document.getElementById(targetId);
      
      if (targetElement) {
        targetElement.select();
        document.execCommand('copy');
        
        // Changement temporaire du texte du bouton
        const originalText = this.innerHTML;
        this.innerHTML = '<i class="fas fa-check me-1"></i>Copié!';
        
        setTimeout(() => {
          this.innerHTML = originalText;
        }, 2000);
      }
    });
  });
  
  // Confirmation pour les actions de suppression
  const deleteForms = document.querySelectorAll('form[action*="delete"]');
  deleteForms.forEach(form => {
    form.addEventListener('submit', function(e) {
      if (!confirm('Êtes-vous sûr de vouloir supprimer cet élément ? Cette action est irréversible.')) {
        e.preventDefault();
      }
    });
  });
  
  // Gestion des alertes
  const alertCloseButtons = document.querySelectorAll('.alert .btn-close');
  alertCloseButtons.forEach(button => {
    button.addEventListener('click', function() {
      const alert = this.closest('.alert');
      if (alert) {
        alert.classList.remove('show');
        setTimeout(() => alert.remove(), 150);
      }
    });
  });
  
  // Fonctionnalités pour le dashboard ultra moderne
  
  // Mise à jour de l'heure en temps réel
  function updateTime() {
    const now = new Date();
    const timeString = now.toLocaleTimeString('fr-FR', {hour: '2-digit', minute: '2-digit'});
    const timeElements = document.querySelectorAll('#current-time');
    timeElements.forEach(element => {
      element.textContent = timeString;
    });
  }
  
  // Mettre à jour l'heure toutes les minutes
  setInterval(updateTime, 60000);
  
  // Initialiser l'heure
  updateTime();
  
  // Gestion des dropdowns dans les cartes
  const dropdownToggles = document.querySelectorAll('.dropdown-toggle');
  dropdownToggles.forEach(toggle => {
    toggle.addEventListener('click', function(e) {
      e.stopPropagation();
    });
  });
  
  // Animation des éléments d'insight IA
  const accordionItems = document.querySelectorAll('.accordion-item');
  accordionItems.forEach((item, index) => {
    // Ajouter un léger délai pour l'animation
    item.style.opacity = '0';
    item.style.transform = 'translateY(10px)';
    item.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
    
    setTimeout(() => {
      item.style.opacity = '1';
      item.style.transform = 'translateY(0)';
    }, 100 + index * 50);
  });
});
