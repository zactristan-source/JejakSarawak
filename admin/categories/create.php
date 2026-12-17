<?php

declare(strict_types=1);

/**
 * JejakSarawak - Add Category Controller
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

$adminCategoryFormName = '';

$adminCategoryFormError = null;

// Only GET and POST requests are permitted.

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

// Process submitted category information.

if ($requestMethod === 'POST') {

    adminRequireModuleCsrf($context);

    // Validate the submitted category name.

    $validation = validateAdminCategoryName(
        $_POST['category_name'] ?? null
    );

    $adminCategoryFormName = $validation['name'];

    $adminCategoryFormError = $validation['error'];

    if ($adminCategoryFormError === null) {

        try {

            // Check for an existing category name.

            if ($repository->nameExists(
                $adminCategoryFormName
            )) {
                $adminCategoryFormError =
                    'This category name already exists.';

            } else {

                // Create the category.

                $repository->create(
                    $adminCategoryFormName
                );

                // Redirect after successful creation.

                header(
                    'Location: index.php?result=created',
                    true,
                    303
                );

                exit;
            }

        } catch (PDOException $e) {

            // Catch duplicate insertion at database level.

            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {

                $adminCategoryFormError =
                    'This category name already exists.';

            } else {

                error_log(
                    'Category creation failed: '
                    . $e->getMessage()
                );

                $adminCategoryFormError =
                    'Unable to create category. Please try again.';
            }
        }
    }
}

// Prepare the shared form.

$adminBaseUrl = '../../';

$adminPageTitle = 'Add Category';

$adminActivePage = 'categories';

$adminDisplayName = $context['name'];

$adminCategoryFormMode = 'create';

$adminCategoryInteractive = true;

$adminCategoryCsrfName = $context['csrf_name'];

$adminCategoryCsrfToken = $context['csrf_token'];

// Render the form.

require __DIR__ . '/../../includes/admin-header.php';

require __DIR__ . '/category-form-view.php';

require __DIR__ . '/../../includes/admin-footer.php';