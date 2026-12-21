<?php
declare(strict_types=1);

require_once __DIR__ . '/catalogue.php';

$filters = catalogue_parse_filters($_GET);
$categories = [];
$products = [];
$totalProducts = 0;
$totalPages = 1;
$currentPage = 1;
$perPage = 6;
$databaseError = false;

try {
    $pdo = db_connection();
    $categories = fetch_catalogue_categories($pdo);
    $totalProducts = count_catalogue_products($pdo, $filters);
    $totalPages = max(1, (int) ceil($totalProducts / $perPage));
    $currentPage = min((int) $filters['page'], $totalPages);
    $offset = ($currentPage - 1) * $perPage;
    $products = fetch_catalogue_products($pdo, $filters, $perPage, $offset);
} catch (Throwable $exception) {
    error_log('JejakSarawak catalogue error: ' . $exception->getMessage());
    $databaseError = true;
}

if ($totalProducts > 0 && !$databaseError) {
    $firstResult = $offset + 1;
    $lastResult = min($offset + $perPage, $totalProducts);
}
$pageTitle = 'Shop Sarawak Crafts | JejakSarawak';
$activePage = 'shop';

require_once __DIR__ . '/../includes/store-header.php';
?>
<main id="main-content" class="page-main">
    <section class="container page-intro">
        <p class="breadcrumb">HOME <span aria-hidden="true">/</span> SHOP ALL</p>
        <h1>Discover Sarawak craft</h1>
        <p>Explore the collection of textiles, beadwork, woven crafts and woodcraft.</p>
    </section>

    <section class="container catalogue-section" aria-label="Product catalogue">
        <?php if ($databaseError): ?>
            <div class="notice notice-error">The catalogue could not be loaded. Please check your MariaDB connection and import the schema and seed files.</div>
        <?php else: ?>
            <div class="catalogue-toolbar">
                <p class="result-count">
                    <?php if ($totalProducts > 0): ?>
                        Showing <?= $firstResult ?>–<?= $lastResult ?> of <?= $totalProducts ?> products
                    <?php else: ?>
                        No products found
                    <?php endif; ?>
                </p>
                <form class="catalogue-search-form" action="<?= e(app_url('products/index.php')) ?>" method="get">
                    <label class="search-input">
                        <span aria-hidden="true">⌕</span>
                        <span class="visually-hidden">Search by name or keyword</span>
                        <input type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Search by name or keyword">
                    </label>
                    <input type="hidden" name="category" value="<?= e((string) ($filters['category_id'] ?? '')) ?>">
                    <input type="hidden" name="min_price" value="<?= e($filters['min_price'] ?? '') ?>">
                    <input type="hidden" name="max_price" value="<?= e($filters['max_price'] ?? '') ?>">
                    <label class="sort-control">
                        <span class="visually-hidden">Sort products</span>
                        <select name="sort">
                            <option value="recommended" <?= $filters['sort'] === 'recommended' ? 'selected' : '' ?>>Recommended</option>
                            <option value="price_asc" <?= $filters['sort'] === 'price_asc' ? 'selected' : '' ?>>Price: Low to high</option>
                            <option value="price_desc" <?= $filters['sort'] === 'price_desc' ? 'selected' : '' ?>>Price: High to low</option>
                            <option value="newest" <?= $filters['sort'] === 'newest' ? 'selected' : '' ?>>Newest first</option>
                        </select>
                    </label>
                    <button class="button button-outline button-compact" type="submit">Update</button>
                </form>
            </div>

            <div class="catalogue-layout">
                <aside class="filter-panel" aria-label="Product filters">
                    <div class="filter-heading">
                        <h2>Filters</h2>
                        <a href="<?= e(app_url('products/index.php')) ?>">Clear</a>
                    </div>
                    <form action="<?= e(app_url('products/index.php')) ?>" method="get" class="filter-form">
                        <input type="hidden" name="q" value="<?= e($filters['q']) ?>">
                        <input type="hidden" name="sort" value="<?= e($filters['sort']) ?>">
                        <div class="form-field">
                            <label for="category-filter">Category</label>
                            <select id="category-filter" name="category">
                                <option value="">All categories</option>
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?= (int) $category['category_id'] ?>" <?= (int) ($filters['category_id'] ?? 0) === (int) $category['category_id'] ? 'selected' : '' ?>>
                                        <?= e($category['category_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-field">
                            <span class="field-label">Price range (RM)</span>
                            <div class="price-range-inputs">
                                <label><span class="visually-hidden">Minimum price</span><input type="number" name="min_price" min="0" max="99999.99" step="0.01" value="<?= e($filters['min_price'] ?? '') ?>" placeholder="Min"></label>
                                <label><span class="visually-hidden">Maximum price</span><input type="number" name="max_price" min="0" max="99999.99" step="0.01" value="<?= e($filters['max_price'] ?? '') ?>" placeholder="Max"></label>
                            </div>
                        </div>
                        <?php if ($filters['filter_error'] !== ''): ?>
                            <p class="field-error"><?= e($filters['filter_error']) ?></p>
                        <?php endif; ?>
                        <button class="button button-primary button-full" type="submit">Apply filters</button>
                    </form>
                </aside>

                <div class="catalogue-results">
                    <?php if ($products === []): ?>
                        <div class="empty-state">
                            <span class="empty-state-mark" aria-hidden="true">⌕</span>
                            <h2>No matching crafts found</h2>
                            <p>Try another keyword or clear some filters to see more products.</p>
                            <a class="button button-outline" href="<?= e(app_url('products/index.php')) ?>">Clear all filters</a>
                        </div>
                    <?php else: ?>
                        <div class="product-grid catalogue-product-grid">
                            <?php foreach ($products as $product): ?>
                                <?php require __DIR__ . '/../includes/product-card.php'; ?>
                            <?php endforeach; ?>
                        </div>
                        <?php if ($totalPages > 1): ?>
                            <nav class="pagination" aria-label="Product pages">
                                <?php if ($currentPage > 1): ?>
                                    <a class="page-arrow" href="<?= e(catalogue_page_url($filters, $currentPage - 1)) ?>" aria-label="Previous page">←</a>
                                <?php else: ?>
                                    <span class="page-arrow is-disabled" aria-hidden="true">←</span>
                                <?php endif; ?>
                                <?php for ($pageNumber = 1; $pageNumber <= $totalPages; $pageNumber++): ?>
                                    <?php if ($pageNumber === $currentPage): ?>
                                        <span class="page-number is-current" aria-current="page"><?= $pageNumber ?></span>
                                    <?php else: ?>
                                        <a class="page-number" href="<?= e(catalogue_page_url($filters, $pageNumber)) ?>"><?= $pageNumber ?></a>
                                    <?php endif; ?>
                                <?php endfor; ?>
                                <?php if ($currentPage < $totalPages): ?>
                                    <a class="page-arrow" href="<?= e(catalogue_page_url($filters, $currentPage + 1)) ?>" aria-label="Next page">→</a>
                                <?php else: ?>
                                    <span class="page-arrow is-disabled" aria-hidden="true">→</span>
                                <?php endif; ?>
                            </nav>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </section>
</main>
<?php require_once __DIR__ . '/../includes/store-footer.php'; ?>
