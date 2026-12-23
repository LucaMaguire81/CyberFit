// Initialize all interactive UI behavior once the DOM is fully loaded
document.addEventListener('DOMContentLoaded', function () {

    // --- Mobile Navigation Toggle ---
    // Toggle the responsive navigation menu when the hamburger button is clicked
    const hamburger = document.querySelector('.hamburger');
    const navMenu = document.querySelector('.nav-menu');
    if (hamburger && navMenu) {
        hamburger.addEventListener('click', function () {
            navMenu.classList.toggle('active');
            // Update the aria-expanded attribute for accessibility
            const isExpanded = hamburger.getAttribute('aria-expanded') === 'true';
            hamburger.setAttribute('aria-expanded', !isExpanded);
        });
    }

    // --- Modal Backdrop Dismiss ---
    // Close any modal when the user clicks on the dark overlay backdrop
    document.querySelectorAll('.modal-overlay').forEach(function (modal) {
        modal.addEventListener('click', function (e) {
            // Only close if the click target is the overlay itself, not its children
            if (e.target === this) this.style.display = 'none';
        });
    });

    // --- Escape Key Dismiss ---
    // Close any open modal when the Escape key is pressed
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            document.querySelectorAll('.modal-overlay').forEach(function (modal) {
                if (modal.style.display === 'flex' || getComputedStyle(modal).display === 'flex') {
                    modal.style.display = 'none';
                }
            });
        }
    });
});
