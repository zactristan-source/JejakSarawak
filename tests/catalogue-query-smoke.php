<?php
declare(strict_types=1);

require_once __DIR__ . '/../products/catalogue.php';

$passed = 0;
$failed = 0;

function report_check(string $name, bool $condition): void
{
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo "[PASS] {$name}" . PHP_EOL;
        return;
    }
    $failed++;
    echo "[FAIL] {$name}" . PHP_EOL;
}

try {
    $pdo = db_connection();
    $categories = fetch_catalogue_categories($pdo);
    $allFilters = catalogue_parse_filters([]);
    $allProductsCount = count_catalogue_products($pdo, $allFilters);
    $allProducts = fetch_catalogue_products($pdo, $allFilters, 100, 0);

    report_check('Four seeded product categories are present', count($categories) === 4);
    report_check('Twenty seeded products are present', $allProductsCount === 20);
    report_check(
        'Public catalogue only returns available products',
        count(array_filter($allProducts, static fn ($product): bool => (int) $product['is_available'] !== 1)) === 0
    );

    $searchFilters = catalogue_parse_filters(['q' => 'Pua Kumbu']);
    $searchResults = fetch_catalogue_products($pdo, $searchFilters, 100, 0);
    report_check('Keyword search returns matching product names', count($searchResults) >= 1);

    $categoryId = (int) ($categories[0]['category_id'] ?? 0);
    $categoryFilters = catalogue_parse_filters(['category' => (string) $categoryId]);
    $categoryResults = fetch_catalogue_products($pdo, $categoryFilters, 100, 0);
    report_check(
        'Category filter returns products from the selected category',
        $categoryId > 0
            && count($categoryResults) > 0
            && count(array_filter($categoryResults, static fn ($product): bool => (int) $product['category_id'] !== $categoryId)) === 0
    );

    $priceFilters = catalogue_parse_filters(['min_price' => '20', 'max_price' => '100', 'sort' => 'price_asc']);
    $priceResults = fetch_catalogue_products($pdo, $priceFilters, 100, 0);
    $withinPriceRange = count(array_filter(
        $priceResults,
        static fn ($product): bool => (float) $product['price'] < 20 || (float) $product['price'] > 100
    )) === 0;
    report_check('Price range filter keeps results within the selected range', $withinPriceRange);

    $prices = array_map(static fn ($product): float => (float) $product['price'], $priceResults);
    $sortedPrices = $prices;
    sort($sortedPrices, SORT_NUMERIC);
    report_check('Price low-to-high sorting is ascending', $prices === $sortedPrices);

    $firstPage = fetch_catalogue_products($pdo, $allFilters, 6, 0);
    $secondPage = fetch_catalogue_products($pdo, $allFilters, 6, 6);
    $firstIds = array_map(static fn ($product): int => (int) $product['product_id'], $firstPage);
    $secondIds = array_map(static fn ($product): int => (int) $product['product_id'], $secondPage);
    report_check('Pagination returns six products per page', count($firstPage) === 6 && count($secondPage) === 6);
    report_check('Page one and page two do not repeat products', count(array_intersect($firstIds, $secondIds)) === 0);

    echo PHP_EOL . "Results: {$passed} passed, {$failed} failed." . PHP_EOL;
    exit($failed === 0 ? 0 : 1);
} catch (Throwable $exception) {
    fwrite(STDERR, 'Database smoke test could not run: ' . $exception->getMessage() . PHP_EOL);
    fwrite(STDERR, 'Check docs/member-1-implementation.md for local database setup.' . PHP_EOL);
    exit(1);
}
