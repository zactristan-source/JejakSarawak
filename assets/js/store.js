(() => {
    const menuToggle = document.querySelector('.menu-toggle');
    const mobileNav = document.getElementById('mobile-nav');

    if (menuToggle && mobileNav) {
        menuToggle.addEventListener('click', () => {
            const isExpanded = menuToggle.getAttribute('aria-expanded') === 'true';
            menuToggle.setAttribute('aria-expanded', String(!isExpanded));
            mobileNav.hidden = isExpanded;
            mobileNav.classList.toggle('is-open', !isExpanded);
        });
    }

    const toast = document.getElementById('store-toast');

    function showToast(message) {
        if (!toast) return;
        toast.textContent = message;
        toast.classList.add('is-visible');
        window.clearTimeout(showToast.timeoutId);
        showToast.timeoutId = window.setTimeout(() => toast.classList.remove('is-visible'), 3600);
    }

    document.querySelectorAll('[data-cart-pending]').forEach((button) => {
        button.addEventListener('click', () => {
            showToast('The shopping cart is being integrated by Member 3. This product page is ready for that connection.');
        });
    });
})();
