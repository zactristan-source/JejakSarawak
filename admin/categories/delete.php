<?php

declare(strict_types=1);

/**
 * JejakSarawak - Delete Category Controller
 * Owner: Member 5
 */

require_once __DIR__ . '/../admin-bootstrap.php';

require_once __DIR__ . '/category-repository.php';

// Require administrator authorization.

$context = adminRequireModuleContext();

$repository = new AdminCategoryRepository(
    $context['pdo']
);

$categoryId = adminReadModuleId($_GET['id'] ?? null);

$requestMethod = $_SERVER['REQUEST_METHOD'] ?? '';

if (!in_array(
    $requestMethod,
    ['GET', 'POST'],
    true
)) {

    header('Allow: GET, POST');

    http_response_code(405);

    exit('Method not allowed.');
}

// Verify CSRF before any deletion attempt.

if ($requestMethod === 'POST') {

    adminRequireModuleCsrf($context);
}

// Retrieve category information.

try {

    $category = $repository->findById($categoryId);

    if ($category === null) {

        http_response_code(404);

        exit('Category not found.');
    }

    $productCount = $repository->countProducts(
        $categoryId
    );

} catch (PDOException $e) {

    error_log(
        'Category retrieval failed: ' . $e->getMessage()
    );

    http_response_code(500);

    exit('Unable to retrieve category.');
}

$deleteError = null;

// Only POST requests may delete records.

if ($requestMethod === 'POST') {

    if ($productCount > 0) {

        http_response_code(409);

        $deleteError =
            'Cannot delete a category containing products.';

    } else {

        try {

            $deleted = $repository->delete(
                $categoryId
            );

            if (!$deleted) {

                http_response_code(404);

                exit('Category not found.');
            }

            header(
                'Location: index.php?result=deleted',
                true,
                303
            );

            exit;

        } catch (PDOException $e) {

            // Foreign key protection against concurrent
            // product assignment.

            if ((int) ($e->errorInfo[1] ?? 0) === 1451) {

                http_response_code(409);

                $deleteError =
                    'Cannot delete a category containing products.';

                try {

                    $productCount =
                        $repository->countProducts(
                            $categoryId
                        );

                } catch (PDOException $countError) {

                    error_log(
                        'Product count refresh failed: '
                        . $countError->getMessage()
                    );

                    http_response_code(500);

                    exit('Unable to verify category references.');
                }

            } else {

                error_log(
                    'Category deletion failed: '
                    . $e->getMessage()
                );

                $deleteError =
                    'Unable to delete category. Please try again.';
            }
        }
    }
}

// Prepare the confirmation view.

$adminCategoryDeleteRow = [
    'category_id' => $categoryId,
    'category_name' => $category['category_name'],
    'product_count' => $productCount
];

$adminBaseUrl = '../../';

$adminPageTitle = 'Delete Category';

$adminActivePage = 'categories';

$adminDisplayName = $context['name'];

$adminCategoryInteractive = true;

$adminCategoryCsrfName = $context['csrf_name'];

$adminCategoryCsrfToken = $context['csrf_token'];

require __DIR__ . '/../../includes/admin-header.php';

if ($deleteError !== null) {

    echo '<div class="admin-alert admin-alert-error" role="alert">'
        . $adminEscape($deleteError)
        . '</div>';
}

require __DIR__ . '/category-delete-view.php';

require __DIR__ . '/../../includes/admin-footer.php';