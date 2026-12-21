<?php

declare(strict_types=1);

/**
 * JejakSarawak - Product Management Controller
 * Owner: Member 5
 */

require_once __DIR__ . '/../admin-bootstrap.php';

require_once __DIR__ . '/product-repository.php';

// Require administrator authorization.

$context = adminRequireModuleContext();

$repository = new AdminProductRepository(
    $context['pdo']
);

try {

    $adminProductRows = $repository->getAll();

} catch (Throwable $e) {

    error_log(
        'Product listing failed: ' . $e->getMessage()
    );

    http_response_code(500);

    exit('Unable to retrieve products.');
}

// Prepare the shared admin layout.

$adminBaseUrl = '../../';

$adminPageTitle = 'Products';

$adminActivePage = 'products';

$adminDisplayName = $context['name'];

$adminProductInteractive = true;

require __DIR__ . '/../../includes/admin-header.php';

// Display predefined operation success messages.

$successMessage = match ($_GET['result'] ?? '') {
    'created' => 'Product created successfully.',
    'updated' => 'Product updated successfully.',
    'deleted' => 'Product deleted successfully.',
    default => null
};

if ($successMessage !== null) {

    echo '<div class="admin-alert admin-alert-success" role="status">'
        . $adminEscape($successMessage)
        . '</div>';
}

require __DIR__ . '/product-list-view.php';

require __DIR__ . '/../../includes/admin-footer.php';