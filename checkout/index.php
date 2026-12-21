<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../products/catalogue.php';
require_once __DIR__ . '/customer.php';
require_once __DIR__ . '/totals.php';
require_once __DIR__ . '/payment-methods.php';

no_cache();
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
function checkoutEscape(?string $value): string
{
    return htmlspecialchars(
        (string) $value,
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

$pageTitle = 'Checkout | JejakSarawak';
$activePage = 'checkout';

require __DIR__ . '/../includes/store-header.php';
?>

<link rel="stylesheet"
      href="<?= e(app_url('assets/css/m4-storefront.css')) ?>">

<script src="<?= e(app_url('assets/js/m4-checkout.js?v=8')) ?>"
        defer></script>

<main id="main-content" class="container checkout-page">

    <a class="text-link"
       href="<?= e(app_url('cart/index.php')) ?>">
        &larr; Back to shopping cart
    </a>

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

<h2>Payment method</h2>

<p class="small">
    All payment methods are simulated.
    No real money will be charged.
</p>

<fieldset class="payment-options">

    <legend class="visually-hidden">
        Choose a payment method
    </legend>

    <?php foreach (checkoutPaymentMethods() as $method => $label): ?>

        <label class="payment-option">

            <input type="radio"
                   name="payment_method"
                   value="<?= e($method) ?>"
                   <?= $method === 'dummy_card' ? 'checked' : '' ?>
                   required>

            <span>
                <strong><?= e($label) ?></strong>
            </span>

        </label>

    <?php endforeach; ?>

</fieldset>

<details class="payment-demo-settings">

    <summary>Payment simulation settings</summary>

    <fieldset class="payment-options">

        <legend>Simulation outcome</legend>

        <label class="payment-option">

            <input type="radio"
                   name="scenario"
                   value="success"
                   checked>

            <span>
                <strong>Simulate success</strong>
                <small>Complete the purchase.</small>
            </span>

        </label>

        <label class="payment-option">

            <input type="radio"
                   name="scenario"
                   value="failure">

            <span>
                <strong>Simulate failure</strong>
                <small>Keep the cart and stock unchanged.</small>
            </span>

        </label>

    </fieldset>

</details>
            <button type="submit"
                    id="place-order"
                    class="button button-primary"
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

<?php require __DIR__ . '/../includes/store-footer.php'; ?>
