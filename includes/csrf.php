
<?php

require_once __DIR__ . '/session.php';

// Generate or retrieve CSRF token
function generateCSRFToken(): string {

    if (empty($_SESSION['csrf_token'])) {

        $_SESSION['csrf_token'] =
            bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}


// Validate submitted token
function validateCSRFToken(): bool {

    if (
        $_SERVER['REQUEST_METHOD'] !== 'POST' ||
        empty($_POST['csrf_token']) ||
        empty($_SESSION['csrf_token'])
    ) {
        return false;
    }

    return hash_equals(
        $_SESSION['csrf_token'],
        $_POST['csrf_token']
    );
}


// Automatically reject invalid requests
function requireValidCSRF(): void {

    if (!validateCSRFToken()) {

        http_response_code(403);

        exit('Invalid or missing CSRF token.');
    }
}

?>
