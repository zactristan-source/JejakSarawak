<?php

declare(strict_types=1);

/**
 * JejakSarawak - Admin Module Integration
 * Owner: Member 5
 *
 * Integrates administrator pages with the shared
 * authentication, PDO, session and CSRF components.
 */

function adminRequireModuleContext(): array
{
    require_once __DIR__ . '/../includes/bootstrap.php';

    // Require an authenticated administrator.
    $admin = require_admin();

    // Prevent caching of authenticated pages.
    no_cache();

    // Return the context required by admin controllers.
    return [
        'pdo'        => db(),
        'admin_id'   => (int) $admin['user_id'],
        'name'       => (string) $admin['full_name'],
        'csrf_name'  => 'csrf_token',
        'csrf_token' => generateCSRFToken(),
    ];
}

/**
 * Verify a submitted CSRF token using the shared
 * security component provided by Member 7.
 */
function adminRequireModuleCsrf(array $context): void
{
    requireValidCSRF();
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
