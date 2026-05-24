// Theme Toggle Functionality
(function() {
    'use strict';
    
    // Initialize theme functionality
    function initTheme() {
        // Get theme toggle button
        const themeToggle = document.getElementById('themeToggle');
        
        if (!themeToggle) return;
        
        // Check for saved theme preference or default to light
        const savedTheme = localStorage.getItem('theme') || 'light';
        
        // Apply saved theme
        setTheme(savedTheme);
        
        // Add event listener to theme toggle button
        themeToggle.addEventListener('click', toggleTheme);
        
        // Listen for storage changes (in case theme is changed in another tab)
        window.addEventListener('storage', handleStorageChange);
    }
    
    // Toggle theme between light and dark
    function toggleTheme() {
        const currentTheme = document.documentElement.getAttribute('data-theme') || 'light';
        const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
        
        setTheme(newTheme);
        
        // Save preference to localStorage
        localStorage.setItem('theme', newTheme);
        
        // Dispatch custom event for other scripts
        window.dispatchEvent(new CustomEvent('themeChanged', { detail: newTheme }));
    }
    
    // Set theme
    function setTheme(theme) {
        document.documentElement.setAttribute('data-theme', theme);
        updateThemeIcon(theme);
    }
    
    // Handle storage changes
    function handleStorageChange(e) {
        if (e.key === 'theme') {
            const newTheme = e.newValue || 'light';
            setTheme(newTheme);
        }
    }
    
    // Function to update theme icon
    function updateThemeIcon(theme) {
        const themeToggle = document.getElementById('themeToggle');
        if (themeToggle) {
            const icon = themeToggle.querySelector('i');
            if (icon) {
                if (theme === 'dark') {
                    icon.className = 'fas fa-sun';
                } else {
                    icon.className = 'fas fa-moon';
                }
            }
        }
    }
    
    // Initialize when DOM is loaded
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initTheme);
    } else {
        initTheme();
    }
})();