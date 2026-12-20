<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/customer.php';
require_once __DIR__ . '/totals.php';

// Require an authenticated member.
$member = require_login();

if ($member['role'] !== 'member') {
    http_response_code(403);
    exit('Only registered members can checkout.');
}

$pdo = db();
$userId = (int) $member['user_id'];

// Retrieve customer delivery information.
$customer = getCheckoutCustomer($pdo, $userId);

if ($customer === null) {
    http_response_code(403);
    exit('Your account cannot access checkout.');
}

// Retrieve actual cart items from the database.
$items = getCheckoutCart($pdo, $userId);

// Validate stock, availability and quantity.
$cartErrors = validateCheckoutCart($items);

$canCheckout = empty($cartErrors);
$totals = null;

// Calculate totals only for a valid cart.
if ($canCheckout) {
    $totals = calculateCheckoutTotals($items);
    $items = $totals['items'];
}

// Escape values before displaying them in HTML.
function checkoutEscape(string $value): string
{
    return htmlspecialchars(
        $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

$states = [
    'Sarawak', 'Sabah', 'Johor', 'Kedah',
    'Kelantan', 'Melaka', 'Negeri Sembilan',
    'Pahang', 'Perak', 'Perlis', 'Pulau Pinang',
    'Selangor', 'Terengganu', 'Kuala Lumpur',
    'Putrajaya', 'Labuan'
];

?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Checkout | JejakSarawak</title>

    <link rel="stylesheet"
          href="../assets/css/m4-checkout.css">

    <script src="../assets/js/m4-checkout.js?v=7"
            defer></script>
</head>

<body>

<header class="site-header">
    <a class="brand" href="../index.php">
        JejakSarawak
    </a>

    <span>
        Welcome, <?= checkoutEscape($customer['full_name']) ?>
    </span>
</header>

<main class="container">

    <p class="eyebrow">SECURE CHECKOUT</p>

    <h1>Complete your order</h1>

    <p class="intro">
        Review your delivery details and order summary
        before placing your order.
    </p>

    <div class="layout">

        <form id="checkout-form"
              class="panel"
              method="POST"
              action="process.php"
              novalidate>

            <?= csrfField() ?>

            <h2>Delivery information</h2>

            <label for="fullName">Full name</label>

            <input id="fullName"
                   name="fullName"
                   required
                   minlength="3"
                   maxlength="100"
                   autocomplete="name"
                   value="<?= checkoutEscape($customer['full_name']) ?>">

            <label for="phone">
                Malaysian mobile number
            </label>

            <input id="phone"
                   name="phone"
                   required
                   autocomplete="tel"
                   value="<?= checkoutEscape($customer['phone']) ?>">

            <label for="address">Delivery address</label>

            <textarea id="address"
                      name="address"
                      required
                      minlength="10"
                      maxlength="200"
                      rows="3"><?= checkoutEscape($customer['address']) ?></textarea>

            <div class="two-col">

                <div>
                    <label for="postcode">Postcode</label>

                    <input id="postcode"
                           name="postcode"
                           required
                           inputmode="numeric"
                           maxlength="5"
                           value="<?= checkoutEscape($customer['postcode']) ?>">
                </div>

                <div>
                    <label for="city">City</label>

                    <input id="city"
                           name="city"
                           required
                           maxlength="100"
                           value="<?= checkoutEscape($customer['city']) ?>">
                </div>

            </div>

            <label for="state">State</label>

            <select id="state" name="state" required>

                <option value="">Select a state</option>

                <?php foreach ($states as $state): ?>

                    <option
                        value="<?= checkoutEscape($state) ?>"
                        <?= $customer['state'] === $state
                            ? 'selected' : '' ?>>

                        <?= checkoutEscape($state) ?>

                    </option>

                <?php endforeach; ?>

            </select>

            <h2>Dummy payment</h2>

            <p class="small">
                This is a simulated payment.
                No real money will be charged.
            </p>

            <div class="payment-options">

                <label>
                    <input type="radio"
                           name="scenario"
                           value="success"
                           checked>

                    Simulate success
                </label>

                <label>
                    <input type="radio"
                           name="scenario"
                           value="failure">

                    Simulate failure
                </label>

            </div>

            <button type="submit"
                    id="place-order"
                    <?= !$canCheckout ? 'disabled' : '' ?>>

                Place order

            </button>

            <div id="checkout-message"
                 class="message"
                 role="status"
                 aria-live="polite">
            </div>

        </form>

        <aside class="panel summary">

            <h2>Order summary</h2>

            <?php foreach ($items as $item): ?>

                <div class="item">

                    <div>
                        <strong>
                            <?= checkoutEscape(
                                $item['product_name']
                            ) ?>
                        </strong>

                        <span>
                            Qty <?= (int) $item['quantity'] ?>
                            &middot;
                            RM <?= checkoutEscape(
                                (string) $item['price']
                            ) ?> each
                        </span>
                    </div>

                    <strong>
                        RM <?= checkoutEscape(
                            (string) $item['item_total']
                        ) ?>
                    </strong>

                </div>

            <?php endforeach; ?>

            <?php if (!$canCheckout): ?>

                <div class="message error">

                    <?php foreach ($cartErrors as $error): ?>

                        <p><?= checkoutEscape($error) ?></p>

                    <?php endforeach; ?>

                </div>

            <?php else: ?>

                <hr>

                <div class="amount">

                    <span>Subtotal</span>

                    <span>
                        RM <?= checkoutEscape(
                            $totals['subtotal']
                        ) ?>
                    </span>

                </div>

                <div class="amount total">

                    <strong>Total</strong>

                    <strong>
                        RM <?= checkoutEscape(
                            $totals['total_amount']
                        ) ?>
                    </strong>

                </div>

            <?php endif; ?>

            <p class="notice">
                Prices and stock availability will be
                verified again when placing your order.
            </p>

        </aside>

    </div>

</main>

<footer>
    JejakSarawak &middot; Sarawak crafts
</footer>

</body>
</html>
