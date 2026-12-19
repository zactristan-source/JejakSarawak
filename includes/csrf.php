<?php

require_once __DIR__ . '/session.php';


/**
 * Generate or retrieve the CSRF token.
 */
function generateCSRFToken(): string
{
    app_session_start();

    $token = $_SESSION['csrf_token'] ?? null;

    if (!is_string($token) || $token === '') {

        $_SESSION['csrf_token'] =
            bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}


/**
 * Generate a hidden HTML CSRF form field.
 */
function csrfField(): string
{
    $token = htmlspecialchars(
        generateCSRFToken(),
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );

    return '<input type="hidden" name="csrf_token" value="' . $token . '">';
}


/**
 * Validate submitted form or AJAX CSRF token.
 */
function validateCSRFToken(): bool
{
    app_session_start();

    $expectedToken = $_SESSION['csrf_token'] ?? null;

    // Prefer the form field when it is supplied.
    if (array_key_exists('csrf_token', $_POST)) {

        $submittedToken = $_POST['csrf_token'];

    } else {

        // Otherwise, check the AJAX request header.
        $submittedToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;

    }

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


/**
 * Automatically reject invalid requests.
 */
function requireValidCSRF(): void
{
    if (!validateCSRFToken()) {

        http_response_code(403);

        exit('Invalid or missing CSRF token.');
    }
}