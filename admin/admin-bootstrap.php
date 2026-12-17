<?php

declare(strict_types=1);

/**
 * JejakSarawak - Admin Module Integration
 * Owner: Member 5
 *
 * Connects administrator pages to the shared authentication,
 * PDO and CSRF components coordinated by M2 and M7.
 */

function adminRequireModuleContext(): array
{
    /*
     * Shared integration is pending.
     *
     * Once available, this function will:
     *
     * 1. Load the team's shared configuration.
     * 2. Obtain the shared PDO connection.
     * 3. Require an authenticated administrator.
     * 4. Obtain the administrator's identity.
     * 5. Obtain the shared CSRF token.
     *
     * Expected return values:
     *
     * pdo        - PDO connection
     * admin_id   - Authenticated administrator ID
     * name       - Administrator display name
     * csrf_name  - Shared CSRF form field name
     * csrf_token - Shared CSRF token
     */

    http_response_code(503);

    exit(
        'Administrator services are temporarily unavailable.'
    );
}

/**
 * Verify a submitted CSRF token using the team's
 * shared security component.
 */

function adminRequireModuleCsrf(array $context): void
{
    $fieldName = $context['csrf_name'] ?? null;

    $verifier = $context['verify_csrf'] ?? null;

    if (
        !is_string($fieldName)
        || !is_callable($verifier)
    ) {
        http_response_code(503);

        exit('Security services are unavailable.');
    }

    $submittedToken = $_POST[$fieldName] ?? null;

    if (
        !is_string($submittedToken)
        || $submittedToken === ''
        || $verifier($submittedToken) !== true
    ) {
        http_response_code(403);

        exit('Invalid security token.');
    }
}

/**
 * Validate a positive database record ID
 * supplied through a URL.
 */

function adminReadModuleId(mixed $value): int
{
    if (!is_string($value)) {
        http_response_code(400);

        exit('Invalid record ID.');
    }

    $id = filter_var(
        $value,
        FILTER_VALIDATE_INT,
        [
            'options' => [
                'min_range' => 1,
                'max_range' => 4294967295
            ]
        ]
    );

    if ($id === false) {
        http_response_code(400);

        exit('Invalid record ID.');
    }

    return $id;
}