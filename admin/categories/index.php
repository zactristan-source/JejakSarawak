<?php

declare(strict_types=1);

/**
 * JejakSarawak - Category Management Controller
 * Owner: Member 5
 */

require_once __DIR__ . '/../admin-bootstrap.php';

require_once __DIR__ . '/category-repository.php';

// Require the shared administrator context before
// accessing the database or displaying admin content.

$context = adminRequireModuleContext();

$pdo = $context['pdo'];

$repository = new AdminCategoryRepository($pdo);

try {

    $adminCategoryRows = $repository->getAll();

} catch (Throwable $e) {

    error_log(
        'Category listing failed: ' . $e->getMessage()
    );

    http_response_code(500);

    exit('Unable to retrieve categories.');
}

$adminBaseUrl = '../../';

$adminPageTitle = 'Categories';

$adminActivePage = 'categories';

$adminDisplayName = $context['name'];

$adminCategoryInteractive = true;

// Render the shared layout and category listing.

require __DIR__ . '/../../includes/admin-header.php';

$successMessage = match ($_GET['result'] ?? '') {
    'created' => 'Category created successfully.',
    'updated' => 'Category updated successfully.',
    'deleted' => 'Category deleted successfully.',
    default => null
};

if ($successMessage !== null) {
    echo '<div class="admin-alert admin-alert-success" role="status">'
        . $adminEscape($successMessage)
        . '</div>';
}

require __DIR__ . '/category-list-view.php';

require __DIR__ . '/../../includes/admin-footer.php';