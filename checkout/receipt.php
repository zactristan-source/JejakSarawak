<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../products/catalogue.php';
require_once __DIR__ . '/receipt-data.php';
require_once __DIR__ . '/payment-methods.php';

// Protect the receipt page.
$member = require_login();

if ($member['role'] !== 'member' ||
    $member['status'] !== 'active') {

    http_response_code(403);
    exit('Access denied.');
}

// Prevent caching of private receipt information.
header('Cache-Control: no-store');

// Validate the requested order ID.
$orderId = filter_input(
    INPUT_GET,
    'order_id',
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

if (!$orderId) {
    http_response_code(400);
    exit('Invalid order ID.');
}

// Retrieve the receipt for the authenticated member.
$receipt = getCheckoutReceipt(
    db(),
    $orderId,
    (int) $member['user_id']
);

if ($receipt === null) {
    http_response_code(404);
    exit('Receipt not found.');
}

$order = $receipt['order'];
$items = $receipt['items'];

function receiptEscape(string $value): string
{
    return htmlspecialchars(
        $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

$pageTitle = 'Purchase Receipt | JejakSarawak';
$activePage = 'receipt';

require __DIR__ . '/../includes/store-header.php';
?>

<link rel="stylesheet"
      href="<?= e(app_url('assets/css/m4-storefront.css')) ?>">

<main id="main-content" class="container checkout-page receipt-page">

    <p class="eyebrow">PAYMENT SUCCESSFUL</p>

    <h1>Thank you for your purchase!</h1>

    <p class="intro">
        Your simulated payment was successful.
        No real money was charged.
    </p>

    <section class="panel">

        <h2>Purchase Receipt</h2>

        <div class="amount">

            <span>Order reference</span>

            <strong>
                <?= receiptEscape($order['order_reference']) ?>
            </strong>

        </div>

        <div class="amount">

            <span>Order date</span>

            <span>
                <?= receiptEscape($order['order_date']) ?>
            </span>

        </div>

        <div class="amount">

            <span>Order status</span>

            <span>
                <?= receiptEscape(
                    ucfirst(str_replace(
                        '_',
                        ' ',
                        $order['order_status']
                    ))
                ) ?>
            </span>

        </div>

        <hr>

        <h2>Delivery information</h2>

        <p>
            <strong>
                <?= receiptEscape($order['recipient_name']) ?>
            </strong>
        </p>

        <p>
            <?= receiptEscape($order['recipient_phone']) ?>
        </p>

        <p>
            <?= receiptEscape($order['delivery_address']) ?>
        </p>

        <hr>

        <h2>Purchased items</h2>

        <?php foreach ($items as $item): ?>

            <div class="item">

                <div>

                    <strong>
                        <?= receiptEscape(
                            $item['product_name']
                        ) ?>
                    </strong>

                    <span>
                        Qty <?= (int) $item['quantity'] ?>
                        &middot; RM
                        <?= receiptEscape(
                            (string) $item['unit_price']
                        ) ?> each
                    </span>

                </div>

                <strong>
                    RM <?= receiptEscape(
                        (string) $item['item_total']
                    ) ?>
                </strong>

            </div>

        <?php endforeach; ?>

        <hr>

        <div class="amount">

            <span>Subtotal</span>

            <span>
                RM <?= receiptEscape(
                    (string) $order['subtotal']
                ) ?>
            </span>

        </div>

        <div class="amount total">

            <strong>Total paid</strong>

            <strong>
                RM <?= receiptEscape(
                    (string) $order['payment_amount']
                ) ?>
            </strong>

        </div>

        <hr>

        <h2>Payment information</h2>

        <p>
            <strong>Payment reference:</strong>

            <?= receiptEscape($order['payment_reference']) ?>
        </p>

        <p>
            <strong>Payment method:</strong>

            <?= receiptEscape(
                 checkoutPaymentMethodLabel($order['payment_method'])
            ) ?>
        </p>

        <p>
            <strong>Payment date:</strong>

            <?= receiptEscape($order['payment_date']) ?>
        </p>

        <p class="message ok">
            Payment successful
        </p>

        <hr>

        <p class="notice">
            Keep this receipt for your records.
            Press Ctrl + P to print or save as PDF.
        </p>

        <div class="receipt-actions">

    <button type="button"
            class="button button-primary"
            onclick="window.print()">
        Print receipt
    </button>

    <a class="button button-outline"
       href="<?= e(app_url('products/index.php')) ?>">
        Continue shopping
    </a>

    <a class="text-link"
       href="<?= e(app_url('auth/profile.php')) ?>">
        My account
    </a>

</div>

    </section>

</main>

<?php require __DIR__ . '/../includes/store-footer.php'; ?>