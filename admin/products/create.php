<?php

declare(strict_types=1);

/**
 * JejakSarawak - Add Product Controller
 * Owner: Member 5
 */

require_once __DIR__ . '/../admin-bootstrap.php';

require_once __DIR__ . '/product-repository.php';

require_once __DIR__ . '/product-validation.php';

require_once __DIR__ . '/product-image-upload.php';

require_once __DIR__ . '/../categories/category-repository.php';

// Require administrator authorization.

$context = adminRequireModuleContext();

$pdo = $context['pdo'];

$productRepository = new AdminProductRepository($pdo);

$categoryRepository = new AdminCategoryRepository($pdo);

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

// Verify CSRF before processing any submitted data.

if ($requestMethod === 'POST') {

    adminRequireModuleCsrf($context);
}

// Retrieve existing categories for the form.

try {

    $adminProductCategories =
        $categoryRepository->getAll();

} catch (PDOException $e) {

    error_log(
        'Category retrieval failed: ' . $e->getMessage()
    );

    http_response_code(500);

    exit('Unable to retrieve product categories.');
}

$adminProductFormValues = [];

$adminProductFormErrors = [];

// Process the submitted product.

if ($requestMethod === 'POST') {

    // Validate product fields.

    $validation = validateAdminProduct($_POST);

    $adminProductFormValues = $validation['values'];

    $adminProductFormErrors = $validation['errors'];

    $values = $validation['values'];

    // Validate database-related requirements.

    if (empty($adminProductFormErrors)) {

        try {

            $categoryId = (int) $values['category_id'];

            if (
                $categoryRepository->findById(
                    $categoryId
                ) === null
            ) {

                $adminProductFormErrors['category_id'] =
                    'The selected category does not exist.';

            } elseif ($productRepository->nameExists(
                $categoryId,
                $values['product_name']
            )) {

                $adminProductFormErrors['product_name'] =
                    'A product with this name already exists '
                    . 'in the selected category.';
            }

        } catch (PDOException $e) {

            error_log(
                'Product validation failed: '
                . $e->getMessage()
            );

            $adminProductFormErrors['general'] =
                'Unable to validate product information.';
        }
    }

    // Validate and store the uploaded image.

    $imagePath = null;

    if (empty($adminProductFormErrors)) {

        try {

            $file = $_FILES['product_image']
                ?? ['error' => UPLOAD_ERR_NO_FILE];

            if (!is_array($file)) {
                throw new RuntimeException(
                    'Invalid image upload.'
                );
            }

            $imagePath = storeAdminProductImage(
                $file,
                true
            );

        } catch (RuntimeException $e) {

            $adminProductFormErrors['product_image'] =
                $e->getMessage();

        } catch (Throwable $e) {

            error_log(
                'Product image upload failed: '
                . $e->getMessage()
            );

            $adminProductFormErrors['product_image'] =
                'Unable to upload the product image.';
        }
    }

    // Insert the new product into the database.

    if (
        empty($adminProductFormErrors)
        && $imagePath !== null
    ) {

        try {

            $productRepository->create(
                (int) $values['category_id'],
                $values['product_name'],
                $values['description'],
                $values['price'],
                (int) $values['stock_quantity'],
                $imagePath,
                $values['is_available'],
                $values['is_featured']
            );

            // Redirect after successful creation.

            header(
                'Location: index.php?result=created',
                true,
                303
            );

            exit;

        } catch (Throwable $e) {

            // Remove the newly uploaded image
            // when database insertion fails.

            if (!removeAdminUploadedProductImage(
                $imagePath
            )) {

                error_log(
                    'Unable to remove failed product upload: '
                    . $imagePath
                );
            }

            if (
                $e instanceof PDOException
                && (int) ($e->errorInfo[1] ?? 0) === 1062
            ) {

                $adminProductFormErrors['product_name'] =
                    'A product with this name already exists '
                    . 'in the selected category.';

            } else {

                error_log(
                    'Product creation failed: '
                    . $e->getMessage()
                );

                $adminProductFormErrors['general'] =
                    'Unable to create product. Please try again.';
            }
        }
    }
}

// Prepare the reusable product form.

$adminBaseUrl = '../../';

$adminPageTitle = 'Add Product';

$adminActivePage = 'products';

$adminDisplayName = $context['name'];

$adminProductFormMode = 'create';

$adminProductInteractive = true;

$adminProductCsrfName = $context['csrf_name'];

$adminProductCsrfToken = $context['csrf_token'];

require __DIR__ . '/../../includes/admin-header.php';

require __DIR__ . '/product-form-view.php';

require __DIR__ . '/../../includes/admin-footer.php';