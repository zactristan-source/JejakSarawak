<?php
// JejakSarawak - Member 6
// Stage 2: Database Integration (MariaDB)

// 1. Load the shared PDO connection
require_once __DIR__ . '/../../includes/bootstrap.php';

no_cache();
$admin = require_admin();

$pdo = db();

// 2. Retrieve orders from MariaDB
$sql = "
    SELECT
    o.order_id,
    o.order_reference AS id,
    u.full_name AS customer,
    DATE(o.created_at) AS date,
    o.total_amount AS total,
    o.status

    FROM orders o
    INNER JOIN users u ON o.user_id = u.user_id
    ORDER BY o.created_at DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute();

$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 3. Calculate dashboard summary
$totalOrders = count($orders);
$totalSales = 0;
$pendingOrders = 0;
$processingOrders = 0;

foreach ($orders as $order) {

    if ($order['status'] === 'completed') {
        $totalSales += (float) $order['total'];
    }

    if ($order['status'] === 'pending_payment') {
        $pendingOrders++;
    }

    if ($order['status'] === 'processing') {
        $processingOrders++;
    }
}

// 4. Format order status
function formatStatus($status) {
    return ucwords(str_replace('_', ' ', $status));
}

function statusClass($status) {
    return strtolower($status);
}

// 5. Search and filter
$search = trim($_GET['search'] ?? '');
$statusFilter = $_GET['status'] ?? 'all';

$validStatuses = [
    'all',
    'pending_payment',
    'confirmed',
    'processing',
    'completed',
    'cancelled',
    'failed'
];

if (!in_array($statusFilter, $validStatuses, true)) {
    $statusFilter = 'all';
}

// 6. Filter database results
$filteredOrders = array_filter($orders, function ($order) use ($search, $statusFilter) {

    $matchesSearch = (
        $search === '' ||
        stripos($order['id'], $search) !== false ||
        stripos($order['customer'], $search) !== false
    );

    $matchesStatus = (
        $statusFilter === 'all' ||
        $order['status'] === $statusFilter
    );

    return $matchesSearch && $matchesStatus;
});

$filteredCount = count($filteredOrders);
?>

<?php
$adminBaseUrl = url('/');
$adminPageTitle = 'Order Management';
$adminActivePage = 'orders';
$adminDisplayName = $admin['full_name'];

$adminInlineCss = <<<'M6_STYLES'

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background: #f4f7f5;
            color: #333;
        }

        .container {
            max-width: 1500px;
            margin: auto;
            padding: 30px;
        }

        /* Header */

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            flex-wrap: wrap;
            gap: 15px;
        }

        .header h1 {
            font-size: 28px;
            color: #245c46;
            margin-bottom: 8px;
        }

        .header p {
            color: #777;
            font-size: 14px;
        }

        .admin-label {
            background: #e2f2e9;
            color: #245c46;
            padding: 10px 16px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: bold;
        }

        /* Dashboard Cards */

        .cards {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }

        .card {
            background: white;
            padding: 24px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.04);
            border-left: 4px solid #245c46;
        }

        .card h3 {
            font-size: 13px;
            color: #777;
            margin-bottom: 15px;
            font-weight: normal;
        }

        .card h2 {
            font-size: 27px;
            color: #245c46;
        }

        .card p {
            font-size: 12px;
            color: #999;
            margin-top: 8px;
        }

        .card.sales {
            border-left-color: #2e9d67;
        }

        .card.pending {
            border-left-color: #e6a23c;
        }

        .card.processing {
            border-left-color: #9271d8;
        }

/* Stage 3: Search and Filter */

.filter-form {
    display: flex;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
    margin-bottom: 22px;
}

.search-box {
    flex: 1;
    min-width: 220px;
}

.search-box input,
.status-filter select {
    width: 100%;
    padding: 12px 14px;
    border: 1px solid #dce5df;
    border-radius: 8px;
    background: #fff;
    color: #333;
    font-size: 13px;
    outline: none;
}

.search-box input:focus,
.status-filter select:focus {
    border-color: #245c46;
}

.status-filter {
    min-width: 180px;
}

.filter-btn,
.reset-btn {
    padding: 12px 18px;
    border: none;
    border-radius: 8px;
    font-size: 13px;
    font-weight: bold;
    cursor: pointer;
    text-decoration: none;
    transition: 0.2s;
}

.filter-btn {
    background: #245c46;
    color: white;
}

.filter-btn:hover {
    background: #194532;
}

.reset-btn {
    background: #e2f2e9;
    color: #245c46;
}

.reset-btn:hover {
    background: #cce8d8;
}

.no-results {
    padding: 35px;
    text-align: center;
    color: #888;
    font-size: 14px;
}

        /* Table Section */

        .table-container {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.04);
        }

        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 22px;
            flex-wrap: wrap;
            gap: 10px;
        }

        .table-header h2 {
            color: #245c46;
            font-size: 20px;
        }

        .order-count {
            background: #e2f2e9;
            color: #245c46;
            padding: 7px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 750px;
        }

        th, td {
            padding: 16px 14px;
            text-align: left;
            border-bottom: 1px solid #eee;
            font-size: 14px;
        }

        th {
            background: #f5f8f6;
            color: #555;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }

        tbody tr:hover {
            background: #f8fbf9;
        }

        .order-id {
            color: #245c46;
            font-weight: bold;
        }

        .amount {
            font-weight: bold;
            color: #333;
        }

        /* Order Status Badges */

        .status {
            display: inline-block;
            padding: 7px 11px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: bold;
            white-space: nowrap;
        }

        .pending_payment {
            background: #fff1c2;
            color: #9a6b00;
        }

        .confirmed {
            background: #dceeff;
            color: #1765a0;
        }

        .processing {
            background: #eee5ff;
            color: #7042ae;
        }

        .completed {
            background: #d9f5e5;
            color: #237849;
        }

        .cancelled {
            background: #ffe1e1;
            color: #b83232;
        }

        .failed {
            background: #eeeeee;
            color: #666;
        }

        /* Footer */

        .footer {
            text-align: center;
            margin-top: 25px;
            color: #999;
            font-size: 12px;
        }

        /* Responsive Design */

        @media (max-width: 1000px) {
            .cards {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 600px) {
            .container {
                padding: 18px;
            }

            .header h1 {
                font-size: 23px;
            }

            .cards {
                grid-template-columns: 1fr;
            }

            .card {
                padding: 20px;
            }

            .table-container {
                padding: 18px;
            }
        }

M6_STYLES;

require __DIR__ . '/../../includes/admin-header.php';
?>

<div class="container">

    <!-- Dashboard Header -->

    <div class="header">
        <div>
            <h1>Order Management</h1>
            <p>Manage customer orders and monitor sales performance.</p>
        </div>

        <div class="admin-label">
            JejakSarawak | Admin Panel
        </div>
    </div>

    <!-- Dashboard Summary Cards -->

    <div class="cards">

        <div class="card">
            <h3>Total Orders</h3>
            <h2><?= $totalOrders ?></h2>
            <p>All recorded orders</p>
        </div>

        <div class="card sales">
            <h3>Completed Sales</h3>
            <h2>RM <?= number_format($totalSales, 2) ?></h2>
            <p>Revenue from completed orders</p>
        </div>

        <div class="card pending">
            <h3>Pending Orders</h3>
            <h2><?= $pendingOrders ?></h2>
            <p>Awaiting payment</p>
        </div>

        <div class="card processing">
            <h3>Processing Orders</h3>
            <h2><?= $processingOrders ?></h2>
            <p>Orders being prepared</p>
        </div>

    </div>

    <!-- Recent Orders Table -->

    <div class="table-container">


<div class="table-header">
    <h2>Recent Orders</h2>

    <span class="order-count">
        <?= $filteredCount ?> Orders Found
    </span>
</div>

<!-- Stage 3: Search and Filter -->
<form method="GET" class="filter-form">

    <div class="search-box">
        <input
            type="text"
            name="search"
            placeholder="Search order reference or customer..."
            value="<?= htmlspecialchars($search) ?>"
        >
    </div>

    <div class="status-filter">
        <select name="status">
            <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>
                All Statuses
            </option>

            <option value="pending_payment" <?= $statusFilter === 'pending_payment' ? 'selected' : '' ?>>
                Pending Payment
            </option>

            <option value="confirmed" <?= $statusFilter === 'confirmed' ? 'selected' : '' ?>>
                Confirmed
            </option>

            <option value="processing" <?= $statusFilter === 'processing' ? 'selected' : '' ?>>
                Processing
            </option>

            <option value="completed" <?= $statusFilter === 'completed' ? 'selected' : '' ?>>
                Completed
            </option>

            <option value="cancelled" <?= $statusFilter === 'cancelled' ? 'selected' : '' ?>>
                Cancelled
            </option>

            <option value="failed" <?= $statusFilter === 'failed' ? 'selected' : '' ?>>
                Failed
            </option>
        </select>
    </div>

    <button type="submit" class="filter-btn">
        Search / Filter
    </button>

    <a href="index.php" class="reset-btn">
        Reset
    </a>

</form>


        <div class="table-wrapper">

            <table>

                <thead>
                    <tr>
                        <th>Order Reference</th>
                        <th>Customer</th>
                        <th>Order Date</th>
                        <th>Total Amount</th>
                        <th>Order Status</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($filteredOrders as $order): ?>

                        <tr>

                            <td class="order-id">
<a href="view.php?id=<?= (int) $order['order_id'] ?>">
    <?= htmlspecialchars($order['id']) ?>
</a>

</td>

                            <td>
                                <?= htmlspecialchars($order['customer']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($order['date']) ?>
                            </td>

                            <td class="amount">
                                RM <?= number_format($order['total'], 2) ?>
                            </td>

                            <td>
                                <span class="status <?= statusClass($order['status']) ?>">
                                    <?= htmlspecialchars(formatStatus($order['status'])) ?>
                                </span>
                            </td>

                        </tr>

                    <?php endforeach; ?>
<?php if ($filteredCount === 0): ?>
    <tr>
        <td colspan="5" class="no-results">
            No matching orders found.
            Please try another search or filter.
        </td>
    </tr>
<?php endif; ?>
                </tbody>

            </table>

        </div>

    </div>

    <div class="footer">
        JejakSarawak Order Management System | Member 6
    </div>

</div>

<?php require __DIR__ . '/../../includes/admin-footer.php'; ?>