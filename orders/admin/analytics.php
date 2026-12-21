<?php
// JejakSarawak - Member 6
// Sales Analytics Dashboard

require_once __DIR__ . '/../../includes/bootstrap.php';

no_cache();
$admin = require_admin();
$pdo = db();

// --------------------------------------------------
// 1. Helper functions
// --------------------------------------------------

function m6_escape($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function money($amount)
{
    return 'RM ' . number_format((float) $amount, 2);
}

// --------------------------------------------------
// 2. Get and validate filter values
// --------------------------------------------------

$startDate = $_GET['start_date'] ?? '';
$endDate = $_GET['end_date'] ?? '';
$categoryId = filter_input(INPUT_GET, 'category_id', FILTER_VALIDATE_INT);
$orderStatus = $_GET['status'] ?? '';

$allowedStatuses = [
    'pending_payment',
    'confirmed',
    'processing',
    'completed',
    'cancelled',
    'failed'
];

if (!in_array($orderStatus, $allowedStatuses, true)) {
    $orderStatus = '';
}

// Validate date format
if (
    $startDate !== '' &&
    !DateTime::createFromFormat('!Y-m-d', $startDate)
) {
    $startDate = '';
}

if (
    $endDate !== '' &&
    !DateTime::createFromFormat('!Y-m-d', $endDate)
) {
    $endDate = '';
}

// Prevent invalid date range
if ($startDate !== '' && $endDate !== '' && $startDate > $endDate) {
    $endDate = '';
}

// --------------------------------------------------
// 3. Get product categories
// --------------------------------------------------

$categoryStmt = $pdo->query("
    SELECT category_id, category_name
    FROM categories
    ORDER BY category_name ASC
");

$categories = $categoryStmt->fetchAll();

// Check selected category exists
$validCategoryIds = array_column($categories, 'category_id');

if ($categoryId && !in_array($categoryId, array_map('intval', $validCategoryIds), true)) {
    $categoryId = null;
}

// --------------------------------------------------
// 4. Build common order filters
// --------------------------------------------------

$where = [];
$params = [];

if ($startDate !== '') {
    $where[] = "o.created_at >= :start_date";
    $params['start_date'] = $startDate . ' 00:00:00';
}

if ($endDate !== '') {
    $where[] = "o.created_at <= :end_date";
    $params['end_date'] = $endDate . ' 23:59:59';
}

if ($orderStatus !== '') {
    $where[] = "o.status = :order_status";
    $params['order_status'] = $orderStatus;
}

if ($categoryId) {
    $where[] = "
        EXISTS (
            SELECT 1
            FROM order_items oi
            INNER JOIN products p
                ON oi.product_id = p.product_id
            WHERE oi.order_id = o.order_id
            AND p.category_id = :category_id
        )
    ";

    $params['category_id'] = $categoryId;
}

$whereSql = $where
    ? 'WHERE ' . implode(' AND ', $where)
    : '';

// --------------------------------------------------
// 5. Dashboard summary
// --------------------------------------------------

$summarySql = "
    SELECT
        COUNT(*) AS total_transactions,
        COALESCE(
            SUM(
                CASE
                    WHEN o.status = 'completed'
                    THEN o.total_amount
                    ELSE 0
                END
            ), 0
        ) AS total_sales
    FROM orders o
    $whereSql
";

$summaryStmt = $pdo->prepare($summarySql);
$summaryStmt->execute($params);
$summary = $summaryStmt->fetch();

$totalSales = $summary['total_sales'] ?? 0;
$totalTransactions = $summary['total_transactions'] ?? 0;

// --------------------------------------------------
// 6. Registered members
// --------------------------------------------------

$memberStmt = $pdo->query("
    SELECT COUNT(*)
    FROM users
    WHERE role = 'member'
");

$totalMembers = $memberStmt->fetchColumn();

// --------------------------------------------------
// 7. Total products
// --------------------------------------------------

$productStmt = $pdo->query("
    SELECT COUNT(*)
    FROM products
");

$totalProducts = $productStmt->fetchColumn();

// --------------------------------------------------
// 8. Low stock products
// --------------------------------------------------

$lowStockStmt = $pdo->query("
    SELECT COUNT(*)
    FROM products
    WHERE stock_quantity <= 5
");

$lowStockProducts = $lowStockStmt->fetchColumn();

// --------------------------------------------------
// 9. Sales by category
// --------------------------------------------------

$categoryConditions = [
    "o.status = 'completed'"
];

$categoryParams = [];

if ($startDate !== '') {
    $categoryConditions[] = "o.created_at >= :start_date";
    $categoryParams['start_date'] = $startDate . ' 00:00:00';
}

if ($endDate !== '') {
    $categoryConditions[] = "o.created_at <= :end_date";
    $categoryParams['end_date'] = $endDate . ' 23:59:59';
}

if ($categoryId) {
    $categoryConditions[] = "c.category_id = :category_id";
    $categoryParams['category_id'] = $categoryId;
}

$categorySalesSql = "
    SELECT
        c.category_name,
        COALESCE(SUM(oi.item_total), 0) AS category_sales
    FROM categories c
    LEFT JOIN products p
        ON c.category_id = p.category_id
    LEFT JOIN order_items oi
        ON p.product_id = oi.product_id
    LEFT JOIN orders o
        ON oi.order_id = o.order_id
        AND " . implode(' AND ', $categoryConditions) . "
    GROUP BY c.category_id, c.category_name
    ORDER BY category_sales DESC
";

$categorySalesStmt = $pdo->prepare($categorySalesSql);
$categorySalesStmt->execute($categoryParams);
$categorySales = $categorySalesStmt->fetchAll();

$highestCategorySales = 0;

foreach ($categorySales as $category) {
    $highestCategorySales = max(
        $highestCategorySales,
        (float) $category['category_sales']
    );
}

// --------------------------------------------------
// 10. Sales over time
// --------------------------------------------------

$salesTimeConditions = [
    "o.status = 'completed'"
];

$salesTimeParams = [];

if ($startDate !== '') {
    $salesTimeConditions[] = "o.created_at >= :start_date";
    $salesTimeParams['start_date'] = $startDate . ' 00:00:00';
}

if ($endDate !== '') {
    $salesTimeConditions[] = "o.created_at <= :end_date";
    $salesTimeParams['end_date'] = $endDate . ' 23:59:59';
}

if ($categoryId) {
    $salesTimeConditions[] = "
        EXISTS (
            SELECT 1
            FROM order_items oi
            INNER JOIN products p
                ON oi.product_id = p.product_id
            WHERE oi.order_id = o.order_id
            AND p.category_id = :category_id
        )
    ";

    $salesTimeParams['category_id'] = $categoryId;
}

$salesTimeSql = "
    SELECT
        DATE(o.created_at) AS sales_date,
        SUM(o.total_amount) AS daily_sales
    FROM orders o
    WHERE " . implode(' AND ', $salesTimeConditions) . "
    GROUP BY DATE(o.created_at)
    ORDER BY sales_date ASC
";

$salesTimeStmt = $pdo->prepare($salesTimeSql);
$salesTimeStmt->execute($salesTimeParams);
$salesOverTime = $salesTimeStmt->fetchAll();

$highestDailySales = 0;

foreach ($salesOverTime as $day) {
    $highestDailySales = max(
        $highestDailySales,
        (float) $day['daily_sales']
    );
}

// --------------------------------------------------
// 11. Orders by status
// --------------------------------------------------

$statusSql = "
    SELECT
        o.status,
        COUNT(*) AS total
    FROM orders o
    $whereSql
    GROUP BY o.status
    ORDER BY total DESC
";

$statusStmt = $pdo->prepare($statusSql);
$statusStmt->execute($params);
$ordersByStatus = $statusStmt->fetchAll();

$statusLabels = [
    'pending_payment' => 'Pending Payment',
    'confirmed' => 'Confirmed',
    'processing' => 'Processing',
    'completed' => 'Completed',
    'cancelled' => 'Cancelled',
    'failed' => 'Failed'
];

$totalStatusOrders = array_sum(
    array_column($ordersByStatus, 'total')
);

?>

<?php
$adminBaseUrl = url('/');
$adminPageTitle = 'Sales Analytics';
$adminActivePage = 'dashboard';
$adminDisplayName = $admin['full_name'];

$adminInlineCss = <<<'M6_STYLES'


* {
    box-sizing: border-box;
}

body {
    margin: 0;
    padding: 35px;
    font-family: Arial, sans-serif;
    background: #f5f8f6;
    color: #333;
}

.container {
    max-width: 1450px;
    margin: auto;
}

.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 40px;
}

h1, h2 {
    color: #245c46;
}

h1 {
    margin-bottom: 10px;
}

.subtitle {
    color: #777;
}

.back-btn {
    background: #245c46;
    color: white;
    padding: 13px 22px;
    text-decoration: none;
    border-radius: 7px;
}

.card {
    background: white;
    padding: 25px;
    border-radius: 12px;
    margin-bottom: 25px;
    box-shadow: 0 3px 10px rgba(0,0,0,.04);
}

.filter-row {
    display: flex;
    flex-wrap: wrap;
    align-items: end;
    gap: 15px;
}

.filter-group {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

input, select {
    padding: 12px;
    min-width: 175px;
    border: 1px solid #ddd;
    border-radius: 7px;
    background: white;
}

button, .reset-btn {
    border: none;
    padding: 13px 20px;
    border-radius: 7px;
    cursor: pointer;
    text-decoration: none;
    font-size: 14px;
}

button {
    background: #245c46;
    color: white;
}

.reset-btn {
    background: #e5f2e9;
    color: #245c46;
}

.summary-grid {
    display: grid;
    grid-template-columns: repeat(5, 1fr);
    gap: 20px;
    margin-bottom: 25px;
}

.summary-card {
    background: white;
    padding: 25px;
    border-radius: 12px;
    border-left: 5px solid #245c46;
    box-shadow: 0 3px 10px rgba(0,0,0,.04);
}

.summary-card p {
    color: #777;
    margin-top: 0;
}

.summary-card h2 {
    margin-bottom: 0;
    font-size: 25px;
}

.analytics-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 25px;
}

.chart-row {
    margin-bottom: 22px;
}

.chart-heading {
    display: flex;
    justify-content: space-between;
    gap: 10px;
    margin-bottom: 8px;
}

.bar-background {
    height: 13px;
    background: #edf4ef;
    border-radius: 20px;
    overflow: hidden;
}

.bar-fill {
    height: 100%;
    background: #2c8060;
    border-radius: 20px;
}

.status-row {
    display: flex;
    justify-content: space-between;
    padding: 12px 0;
    border-bottom: 1px solid #eee;
}

.empty {
    text-align: center;
    padding: 30px 10px;
    color: #888;
}

footer {
    text-align: center;
    color: #999;
    margin-top: 35px;
}

@media(max-width: 1000px) {

    .summary-grid {
        grid-template-columns: repeat(2, 1fr);
    }

    .analytics-grid {
        grid-template-columns: 1fr;
    }

}

@media(max-width: 600px) {

    body {
        padding: 15px;
    }

    .header {
        align-items: flex-start;
        flex-direction: column;
    }

    .summary-grid {
        grid-template-columns: 1fr;
    }

    input, select {
        width: 100%;
    }

}


M6_STYLES;

require __DIR__ . '/../../includes/admin-header.php';
?>

<div class="container">

    <!-- PAGE HEADER -->

    <div class="header">

        <div>
            <h1>Sales Analytics Dashboard</h1>

            <p class="subtitle">
                Monitor sales performance and order statistics.
            </p>
        </div>

        <a href="index.php" class="back-btn">
            Back to Orders
        </a>

    </div>

    <!-- FILTER SECTION -->

    <div class="card">

        <h2>Filter Analytics</h2>

        <form method="GET" class="filter-row">

            <div class="filter-group">
                <label>Start Date</label>

                <input
                    type="date"
                    name="start_date"
                    value="<?= m6_escape($startDate) ?>"
                >
            </div>

            <div class="filter-group">
                <label>End Date</label>

                <input
                    type="date"
                    name="end_date"
                    value="<?= m6_escape($endDate) ?>"
                >
            </div>

            <div class="filter-group">
                <label>Product Category</label>

                <select name="category_id">

                    <option value="">All Categories</option>

                    <?php foreach ($categories as $category): ?>

                        <option
                            value="<?= (int) $category['category_id'] ?>"
                            <?= (int) $categoryId === (int) $category['category_id'] ? 'selected' : '' ?>
                        >
                            <?= m6_escape($category['category_name']) ?>
                        </option>

                    <?php endforeach; ?>

                </select>
            </div>

            <div class="filter-group">
                <label>Order Status</label>

                <select name="status">

                    <option value="">All Statuses</option>

                    <?php foreach ($allowedStatuses as $status): ?>

                        <option
                            value="<?= m6_escape($status) ?>"
                            <?= $orderStatus === $status ? 'selected' : '' ?>
                        >
                            <?= m6_escape($statusLabels[$status] ?? $status) ?>
                        </option>

                    <?php endforeach; ?>

                </select>
            </div>

            <button type="submit">
                Apply Filters
            </button>

            <a href="analytics.php" class="reset-btn">
                Reset
            </a>

        </form>

    </div>

    <!-- SUMMARY CARDS -->

    <div class="summary-grid">

        <div class="summary-card">
            <p>Total Sales</p>
            <h2><?= money($totalSales) ?></h2>
        </div>

        <div class="summary-card">
            <p>Transactions</p>
            <h2><?= (int) $totalTransactions ?></h2>
        </div>

        <div class="summary-card">
            <p>Registered Members</p>
            <h2><?= (int) $totalMembers ?></h2>
        </div>

        <div class="summary-card">
            <p>Total Products</p>
            <h2><?= (int) $totalProducts ?></h2>
        </div>

        <div class="summary-card">
            <p>Low Stock Products</p>
            <h2><?= (int) $lowStockProducts ?></h2>
        </div>

    </div>

    <!-- SALES BY CATEGORY AND SALES OVER TIME -->

    <div class="analytics-grid">

        <!-- SALES BY CATEGORY -->

        <div class="card">

            <h2>Sales by Category</h2>

            <?php if (empty($categorySales)): ?>

                <p class="empty">
                    No category data available.
                </p>

            <?php else: ?>

                <?php foreach ($categorySales as $category): ?>

                    <?php
                    $percentage = $highestCategorySales > 0
                        ? ((float) $category['category_sales'] / $highestCategorySales) * 100
                        : 0;
                    ?>

                    <div class="chart-row">

                        <div class="chart-heading">

                            <span>
                                <?= m6_escape($category['category_name']) ?>
                            </span>

                            <strong>
                                <?= money($category['category_sales']) ?>
                            </strong>

                        </div>

                        <div class="bar-background">

                            <div
                                class="bar-fill"
                                style="width: <?= $percentage ?>%"
                            ></div>

                        </div>

                    </div>

                <?php endforeach; ?>

            <?php endif; ?>

        </div>

        <!-- SALES OVER TIME -->

        <div class="card">

            <h2>Sales Over Time</h2>

            <?php if (empty($salesOverTime)): ?>

                <p class="empty">
                    No sales data available.
                </p>

            <?php else: ?>

                <?php foreach ($salesOverTime as $day): ?>

                    <?php
                    $percentage = $highestDailySales > 0
                        ? ((float) $day['daily_sales'] / $highestDailySales) * 100
                        : 0;
                    ?>

                    <div class="chart-row">

                        <div class="chart-heading">

                            <span>
                                <?= m6_escape($day['sales_date']) ?>
                            </span>

                            <strong>
                                <?= money($day['daily_sales']) ?>
                            </strong>

                        </div>

                        <div class="bar-background">

                            <div
                                class="bar-fill"
                                style="width: <?= $percentage ?>%"
                            ></div>

                        </div>

                    </div>

                <?php endforeach; ?>

            <?php endif; ?>

        </div>

    </div>

    <!-- ORDERS BY STATUS -->

    <div class="card">

        <h2>Orders by Status</h2>

        <?php if (empty($ordersByStatus)): ?>

            <p class="empty">
                No order status data available.
            </p>

        <?php else: ?>

            <?php foreach ($ordersByStatus as $row): ?>

                <?php

                $status = $row['status'];
                $count = (int) $row['total'];

                $percentage = $totalStatusOrders > 0
                    ? ($count / $totalStatusOrders) * 100
                    : 0;

                ?>

                <div class="chart-row">

                    <div class="chart-heading">

                        <span>
                            <?= m6_escape($statusLabels[$status] ?? $status) ?>
                        </span>

                        <strong>
                            <?= $count ?> orders
                        </strong>

                    </div>

                    <div class="bar-background">

                        <div
                            class="bar-fill"
                            style="width: <?= $percentage ?>%"
                        ></div>

                    </div>

                </div>

            <?php endforeach; ?>

        <?php endif; ?>

    </div>

    <footer>
        JejakSarawak Order Management System | Member 6
    </footer>

</div>

<?php require __DIR__ . '/../../includes/admin-footer.php'; ?>