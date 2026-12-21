<?php

declare(strict_types=1);

/**
 * JejakSarawak - Edit Category Controller
 * Owner: Member 5
 */

require_once __DIR__ . '/../admin-bootstrap.php';

require_once __DIR__ . '/category-repository.php';

require_once __DIR__ . '/category-validation.php';

// Require administrator authorization.

$context = adminRequireModuleContext();

$repository = new AdminCategoryRepository(
    $context['pdo']
);

// Validate category ID.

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

// Verify CSRF before processing a POST request.

if ($requestMethod === 'POST') {

    adminRequireModuleCsrf($context);
}

// Retrieve the selected category.

try {

    $category = $repository->findById($categoryId);

} catch (PDOException $e) {

    error_log(
        'Category retrieval failed: ' . $e->getMessage()
    );

    http_response_code(500);

    exit('Unable to retrieve category.');
}

if ($category === null) {

    http_response_code(404);

    exit('Category not found.');
}

$adminCategoryFormName = $category['category_name'];

$adminCategoryFormError = null;

// Process category changes.

if ($requestMethod === 'POST') {

    $validation = validateAdminCategoryName(
        $_POST['category_name'] ?? null
    );

    $adminCategoryFormName = $validation['name'];

    $adminCategoryFormError = $validation['error'];

    if ($adminCategoryFormError === null) {

        try {

            // Exclude the current category
            // from the duplicate name check.

            if ($repository->nameExists(
                $adminCategoryFormName,
                $categoryId
            )) {

                $adminCategoryFormError =
                    'This category name already exists.';

            } else {

                $repository->update(
                    $categoryId,
                    $adminCategoryFormName
                );

                header(
                    'Location: index.php?result=updated',
                    true,
                    303
                );

                exit;
            }

        } catch (PDOException $e) {

            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {

                $adminCategoryFormError =
                    'This category name already exists.';

            } else {

                error_log(
                    'Category update failed: '
                    . $e->getMessage()
                );

                $adminCategoryFormError =
                    'Unable to update category. Please try again.';
            }
        }
    }
}

// Prepare the reusable edit form.

$adminBaseUrl = '../../';

$adminPageTitle = 'Edit Category';

$adminActivePage = 'categories';

$adminDisplayName = $context['name'];

$adminCategoryFormMode = 'edit';

$adminCategoryInteractive = true;

$adminCategoryCsrfName = $context['csrf_name'];

$adminCategoryCsrfToken = $context['csrf_token'];

require __DIR__ . '/../../includes/admin-header.php';

require __DIR__ . '/category-form-view.php';

require __DIR__ . '/../../includes/admin-footer.php';