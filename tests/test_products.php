
<?php


if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('Not found');
}


require_once __DIR__ . '/../config/database.php';

// Retrieve products and their category names
$sql = "
    SELECT
        p.product_id,
        p.product_name,
        p.price,
        p.stock_quantity,
        c.category_name

    FROM products p

    INNER JOIN categories c
        ON p.category_id = c.category_id

    ORDER BY p.product_id ASC
";

$stmt = $pdo->query($sql);

$products = $stmt->fetchAll();

echo "<h2>JejakSarawak Products</h2>";

echo "<p>Total products: " . count($products) . "</p>";

foreach ($products as $product) {

    echo htmlspecialchars(
        $product['product_name'],
        ENT_QUOTES,
        'UTF-8'
    );

    echo " - RM" .
        number_format((float)$product['price'], 2);

    echo " - " .
        htmlspecialchars(
            $product['category_name'],
            ENT_QUOTES,
            'UTF-8'
        );

    echo "<br>";
}

?>
