<?php
require_once __DIR__ . '/../includes/bootstrap.php';
// POST + CSRF only: a GET link/image cannot sign a user out (logout-CSRF defence).
if ($_SERVER['REQUEST_METHOD'] === 'POST' && auth_user()) {
    requireValidCSRF();
    auth_logout();
    flash_set('success', 'You have been signed out.');
    redirect(url('/auth/login.php'));
}
redirect(url('/index.php'));
