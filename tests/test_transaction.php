
<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('Not found');
}

require_once __DIR__ . '/../config/database.php';

try {

    // Retrieve the current stock
    $stmt = $pdo->query("
        SELECT stock_quantity
        FROM products
        WHERE product_id = 1
    ");

    $originalStock = $stmt->fetchColumn();

    if ($originalStock === false) {
        throw new RuntimeException('Test product not found.');
    }

    // Start transaction
    $pdo->beginTransaction();

    // Temporarily reduce stock
    $update = $pdo->prepare("
        UPDATE products
        SET stock_quantity = stock_quantity - 1
        WHERE product_id = 1
          AND stock_quantity > 0
    ");

    $update->execute();

    // Deliberately roll back
    $pdo->rollBack();

    // Check stock again
    $check = $pdo->query("
        SELECT stock_quantity
        FROM products
        WHERE product_id = 1
    ");

    $finalStock = $check->fetchColumn();

    if ((int)$originalStock === (int)$finalStock) {

        echo "PASS: Transaction rollback successful.";

    } else {

        echo "FAIL: Stock quantity changed unexpectedly.";

    }

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($e->getMessage());

    http_response_code(500);

    echo "Transaction test failed.";

}

?>
