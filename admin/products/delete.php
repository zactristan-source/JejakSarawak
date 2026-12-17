<?php

declare(strict_types=1);

/**
 * JejakSarawak - Delete Product Controller
 * Owner: Member 5
 */

require_once __DIR__ . '/../admin-bootstrap.php';

require_once __DIR__ . '/product-repository.php';

require_once __DIR__ . '/product-image-upload.php';

// Require administrator authorization.

$context = adminRequireModuleContext();

$pdo = $context['pdo'];

$repository = new AdminProductRepository($pdo);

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

// Verify CSRF before any deletion attempt.

if ($requestMethod === 'POST') {

    adminRequireModuleCsrf($context);
}

// Retrieve product information and references.

try {

    $product = $repository->findById($productId);

    if ($product === null) {

        http_response_code(404);

        exit('Product not found.');
    }

    $cartReferences = $repository->countCartReferences(
        $productId
    );

    $orderReferences = $repository->countOrderReferences(
        $productId
    );

} catch (PDOException $e) {

    error_log(
        'Product retrieval failed: ' . $e->getMessage()
    );

    http_response_code(500);

    exit('Unable to retrieve product information.');
}

$deleteError = null;

// Only POST requests may delete records.

if ($requestMethod === 'POST') {

    if (
        $cartReferences > 0
        || $orderReferences > 0
    ) {

        http_response_code(409);

        $deleteError =
            'This product is referenced by shopping carts '
            . 'or historical orders and cannot be deleted.';

    } else {

        $deleteSuccessful = false;

        $deletedImagePath = null;

        try {

            // Lock the product during deletion.

            $pdo->beginTransaction();

            $lockStmt = $pdo->prepare("
                SELECT image_path
                FROM products
                WHERE product_id = :product_id
                FOR UPDATE
            ");

            $lockStmt->execute([
                'product_id' => $productId
            ]);

            $deletedImagePath = $lockStmt->fetchColumn();

            if ($deletedImagePath === false) {

                $pdo->rollBack();

                http_response_code(404);

                exit('Product not found.');
            }

            // The foreign keys provide final protection
            // against concurrent cart or order references.

            $deleted = $repository->delete(
                $productId
            );

            if (!$deleted) {

                $pdo->rollBack();

                http_response_code(404);

                exit('Product not found.');
            }

            $pdo->commit();

            $deleteSuccessful = true;

        } catch (Throwable $e) {

            if ($pdo->inTransaction()) {

                $pdo->rollBack();
            }

            if (
                $e instanceof PDOException
                && (int) ($e->errorInfo[1] ?? 0) === 1451
            ) {

                http_response_code(409);

                $deleteError =
                    'Cannot delete a product referenced '
                    . 'by shopping carts or orders.';

                // Refresh the reference counts.

                try {

                    $cartReferences =
                        $repository->countCartReferences(
                            $productId
                        );

                    $orderReferences =
                        $repository->countOrderReferences(
                            $productId
                        );

                } catch (PDOException $referenceError) {

                    error_log(
                        'Product reference check failed: '
                        . $referenceError->getMessage()
                    );

                    http_response_code(500);

                    exit('Unable to verify product references.');
                }

            } else {

                error_log(
                    'Product deletion failed: '
                    . $e->getMessage()
                );

                $deleteError =
                    'Unable to delete product. Please try again.';
            }
        }

        // Clean up the product image only after a
        // successful database deletion.

        if ($deleteSuccessful) {

            if (
                is_string($deletedImagePath)
                && str_starts_with(
                    $deletedImagePath,
                    ADMIN_PRODUCT_IMAGE_DIRECTORY . '/'
                )
            ) {

                try {

                    // Preserve the image if another
                    // product continues to reference it.

                    $referenceStmt = $pdo->prepare("
                        SELECT COUNT(*)
                        FROM products
                        WHERE image_path = :image_path
                    ");

                    $referenceStmt->execute([
                        'image_path' => $deletedImagePath
                    ]);

                    if (
                        (int) $referenceStmt->fetchColumn()
                        === 0
                    ) {

                        if (!removeAdminUploadedProductImage(
                            $deletedImagePath
                        )) {

                            error_log(
                                'Unable to remove deleted product image: '
                                . $deletedImagePath
                            );
                        }
                    }

                } catch (Throwable $e) {

                    // Database deletion already succeeded.
                    // Log the cleanup error separately.

                    error_log(
                        'Deleted product image cleanup failed: '
                        . $e->getMessage()
                    );
                }
            }

            header(
                'Location: index.php?result=deleted',
                true,
                303
            );

            exit;
        }
    }
}

// Prepare the deletion confirmation view.

$adminProductDeleteRow = $product;

$adminProductCartReferences = $cartReferences;

$adminProductOrderReferences = $orderReferences;

$adminBaseUrl = '../../';

$adminPageTitle = 'Delete Product';

$adminActivePage = 'products';

$adminDisplayName = $context['name'];

$adminProductInteractive = true;

$adminProductCsrfName = $context['csrf_name'];

$adminProductCsrfToken = $context['csrf_token'];

require __DIR__ . '/../../includes/admin-header.php';

if ($deleteError !== null) {

    echo '<div class="admin-alert admin-alert-error" role="alert">'
        . $adminEscape($deleteError)
        . '</div>';
}

require __DIR__ . '/product-delete-view.php';

require __DIR__ . '/../../includes/admin-footer.php';