<?php

declare(strict_types=1);

/**
 * JejakSarawak - Edit Product Controller
 * Owner: Member 5
 */

require_once __DIR__ . '/../admin-bootstrap.php';

require_once __DIR__ . '/product-repository.php';

require_once __DIR__ . '/product-validation.php';

require_once __DIR__ . '/product-image-upload.php';

require_once __DIR__ . '/product-audit.php';

require_once __DIR__ . '/../categories/category-repository.php';

// Require administrator authorization.

$context = adminRequireModuleContext();

$pdo = $context['pdo'];

$productRepository = new AdminProductRepository($pdo);

$categoryRepository = new AdminCategoryRepository($pdo);

// Validate product ID.

$productId = adminReadModuleId($_GET['id'] ?? null);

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

if ($requestMethod === 'POST') {

    adminRequireModuleCsrf($context);
}

// Retrieve product and category information.

try {

    $product = $productRepository->findById(
        $productId
    );

    $adminProductCategories =
        $categoryRepository->getAll();

} catch (PDOException $e) {

    error_log(
        'Product retrieval failed: ' . $e->getMessage()
    );

    http_response_code(500);

    exit('Unable to retrieve product information.');
}

if ($product === null) {

    http_response_code(404);

    exit('Product not found.');
}

// Populate the form with existing product values.

$adminProductFormValues = [
    'product_name' => $product['product_name'],
    'category_id' => (string) $product['category_id'],
    'description' => $product['description'],
    'price' => (string) $product['price'],
    'stock_quantity' => (string) $product['stock_quantity'],
    'is_available' => (int) $product['is_available'] === 1,
    'is_featured' => (int) $product['is_featured'] === 1
];

$adminProductExistingImage = $product['image_path'];

$adminProductFormErrors = [];

// Process the submitted changes.

if ($requestMethod === 'POST') {

    // Validate submitted product information.

    $validation = validateAdminProduct($_POST);

    $adminProductFormValues = $validation['values'];

    $adminProductFormErrors = $validation['errors'];

    $values = $validation['values'];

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
                $values['product_name'],
                $productId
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

    // A replacement image is optional.

    $newImagePath = null;

    if (empty($adminProductFormErrors)) {

        try {

            $file = $_FILES['product_image']
                ?? ['error' => UPLOAD_ERR_NO_FILE];

            if (!is_array($file)) {

                throw new RuntimeException(
                    'Invalid image upload.'
                );
            }

            $newImagePath = storeAdminProductImage(
                $file,
                false
            );

        } catch (RuntimeException $e) {

            $adminProductFormErrors['product_image'] =
                $e->getMessage();

        } catch (Throwable $e) {

            error_log(
                'Replacement image upload failed: '
                . $e->getMessage()
            );

            $adminProductFormErrors['product_image'] =
                'Unable to upload replacement image.';
        }
    }

    // Update the product and its audit records atomically.

    if (empty($adminProductFormErrors)) {

        $updateSuccessful = false;

        $previousImagePath = null;

        try {

            $previousImagePath =
                updateAdminProductWithAudit(
                    $pdo,
                    (int) $context['admin_id'],
                    $productId,
                    $validation,
                    $newImagePath
                );

            $updateSuccessful = true;

        } catch (Throwable $e) {

            // Remove the newly uploaded image if the
            // database transaction did not succeed.

            if ($newImagePath !== null) {

                if (!removeAdminUploadedProductImage(
                    $newImagePath
                )) {

                    error_log(
                        'Failed to remove replacement image: '
                        . $newImagePath
                    );
                }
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
                    'Product update failed: '
                    . $e->getMessage()
                );

                $adminProductFormErrors['general'] =
                    'Unable to update product. Please try again.';
            }
        }

        // Only remove the previous image after a
        // successful database commit.

        if ($updateSuccessful) {

            if (
                $previousImagePath !== null
                && str_starts_with(
                    $previousImagePath,
                    ADMIN_PRODUCT_IMAGE_DIRECTORY . '/'
                )
            ) {

                try {

                    // Do not remove an image referenced
                    // by another product.

                    $referenceStmt = $pdo->prepare("
                        SELECT COUNT(*)
                        FROM products
                        WHERE image_path = :image_path
                    ");

                    $referenceStmt->execute([
                        'image_path' => $previousImagePath
                    ]);

                    if (
                        (int) $referenceStmt->fetchColumn()
                        === 0
                    ) {

                        if (!removeAdminUploadedProductImage(
                            $previousImagePath
                        )) {

                            error_log(
                                'Failed to remove previous image: '
                                . $previousImagePath
                            );
                        }
                    }

                } catch (Throwable $e) {

                    // The product update already succeeded.
                    // Log cleanup errors without reversing it.

                    error_log(
                        'Previous image cleanup failed: '
                        . $e->getMessage()
                    );
                }
            }

            header(
                'Location: index.php?result=updated',
                true,
                303
            );

            exit;
        }
    }
}

// Render the shared edit form.

$adminBaseUrl = '../../';

$adminPageTitle = 'Edit Product';

$adminActivePage = 'products';

$adminDisplayName = $context['name'];

$adminProductFormMode = 'edit';

$adminProductInteractive = true;

$adminProductCsrfName = $context['csrf_name'];

$adminProductCsrfToken = $context['csrf_token'];

require __DIR__ . '/../../includes/admin-header.php';

require __DIR__ . '/product-form-view.php';

require __DIR__ . '/../../includes/admin-footer.php';