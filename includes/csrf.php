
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

function validateCSRFToken(): bool
{
    $expectedToken = $_SESSION['csrf_token'] ?? null;
    $submittedToken = $_POST['csrf_token'] ?? null;

    // Both values must be strings.
    if (
        !is_string($expectedToken) ||
        !is_string($submittedToken)
    ) {
        return false;
    }

    // Reject empty tokens.
    if (
        $expectedToken === '' ||
        $submittedToken === ''
    ) {
        return false;
    }

    // Compare tokens securely.
    return hash_equals($expectedToken, $submittedToken);
}


// Automatically reject invalid requests
function requireValidCSRF(): void {

    if (!validateCSRFToken()) {

        http_response_code(403);

        exit('Invalid or missing CSRF token.');
    }
}

?>
