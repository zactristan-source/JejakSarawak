const menuButton = document.querySelector('.menu-toggle');
const mobileMenu = document.getElementById('mobile-nav');

function toggleMenu() {
    const opening = mobileMenu.hidden;
    mobileMenu.hidden = !opening;
    mobileMenu.classList.toggle('is-open', opening);
    menuButton.setAttribute('aria-expanded', String(opening));
}

if (menuButton && mobileMenu) {
    menuButton.addEventListener('click', toggleMenu);
}

const cartButton = document.querySelector('[data-cart-pending]');
const message = document.getElementById('store-toast');
let messageTimer;

function hideMessage() {
    message.classList.remove('is-visible');
}

function showCartMessage() {
    message.textContent = 'The shopping cart is being integrated by Member 3. This product page is ready for that connection.';
    message.classList.add('is-visible');
    clearTimeout(messageTimer);
    messageTimer = setTimeout(hideMessage, 3600);
}

if (cartButton && message) {
    cartButton.addEventListener('click', showCartMessage);
}
