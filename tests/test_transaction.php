<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('Not found');
}

$pdo = null;

try {
    require __DIR__ . '/../config/database.php';

    $pdo->beginTransaction();

    $stmt = $pdo->query("
        SELECT product_id, stock_quantity
        FROM products
        WHERE stock_quantity > 0
        ORDER BY product_id ASC
        LIMIT 1
        FOR UPDATE
    ");

    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$product) {
        throw new RuntimeException('No product with positive stock.');
    }

    $productId = (int) $product['product_id'];
    $originalStock = (int) $product['stock_quantity'];

    $update = $pdo->prepare("
        UPDATE products
        SET stock_quantity = stock_quantity - 1
        WHERE product_id = :id AND stock_quantity > 0
    ");

    $update->execute(['id' => $productId]);

    if ($update->rowCount() !== 1) {
        throw new RuntimeException('Stock update failed.');
    }

    $check = $pdo->prepare("
        SELECT stock_quantity FROM products WHERE product_id = :id
    ");

    $check->execute(['id' => $productId]);
    $during = (int) $check->fetchColumn();

    if ($during !== $originalStock - 1) {
        throw new RuntimeException('Stock did not decrease correctly.');
    }

    $pdo->rollBack();

    $check->execute(['id' => $productId]);
    $after = (int) $check->fetchColumn();

    if ($after !== $originalStock) {
        throw new RuntimeException('Rollback failed.');
    }

    echo "PASS: Transaction rollback successful.\n";
    echo "Product ID: $productId\n";
    echo "Original stock: $originalStock\n";
    echo "During transaction: $during\n";
    echo "After rollback: $after\n";

    exit(0);

} catch (Throwable $e) {
    if ($pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    fwrite(STDERR, "FAIL: " . $e->getMessage() . PHP_EOL);
    exit(1);
}
