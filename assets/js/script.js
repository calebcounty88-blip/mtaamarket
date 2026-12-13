
// =====================================
// MTAA MARKET - JAVASCRIPT
// Premium Mobile Navigation
// =====================================

document.addEventListener('DOMContentLoaded', function () {

    const menuToggle = document.getElementById('menuToggle');
    const navLinks = document.getElementById('navLinks');

    // Check that navigation elements exist
    if (!menuToggle || !navLinks) {
        return;
    }

    // Set initial accessibility attributes
    menuToggle.setAttribute('aria-expanded', 'false');
    menuToggle.setAttribute('aria-controls', 'navLinks');

    // Open and close mobile navigation
    menuToggle.addEventListener('click', function () {

        const isOpen = navLinks.classList.toggle('show');

        menuToggle.textContent = isOpen ? '✕' : '☰';

        menuToggle.setAttribute('aria-expanded', isOpen);

    });

    // Close navigation
    function closeMenu() {

        navLinks.classList.remove('show');

        menuToggle.textContent = '☰';

        menuToggle.setAttribute('aria-expanded', 'false');

    }

    // Close menu when a navigation link is clicked
    const links = navLinks.querySelectorAll('a');

    links.forEach(function (link) {

        link.addEventListener('click', closeMenu);

    });

    // Close menu when Escape is pressed
    document.addEventListener('keydown', function (event) {

        if (event.key === 'Escape') {
            closeMenu();
        }

    });

});

console.log('MtaaMarket JavaScript loaded successfully.');
