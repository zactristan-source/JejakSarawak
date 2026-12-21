<?php
require_once __DIR__ . '/../products/catalogue.php';
require_once __DIR__ . '/cart_functions.php';

no_cache();
$pdo = db();
$userId = auth_user_id();
$cart = getCartDetails($pdo, $userId);

$cartMessage = $_SESSION['cart_flash'] ?? null;
unset($_SESSION['cart_flash']);

$checkoutAvailable = is_file(__DIR__ . '/../checkout/index.php');

$checkoutUrl = url('/checkout/index.php');

if ($userId === null) {
    $checkoutUrl = login_url('/checkout/index.php');
}

$pageTitle = 'Shopping Cart | JejakSarawak';
$activePage = 'cart';
require __DIR__ . '/../includes/store-header.php';
?>
<link rel="stylesheet" href="<?= e(app_url('assets/css/cart.css')) ?>">

<main id="main-content" class="container cart-page">
    <a class="text-link" href="<?= e(app_url('products/index.php')) ?>">&larr; Continue shopping</a>
    <h1>Shopping Cart</h1>

    <?php if ($cartMessage): ?>
        <p role="status" class="cart-notice <?= $cartMessage['success'] ? 'cart-success' : 'cart-error' ?>">
            <?= e($cartMessage['message']) ?>
        </p>
    <?php endif; ?>

    <?php if (empty($cart['items'])): ?>
        <section class="cart-panel">
            <h2>Your cart is empty.</h2>
            <a class="button button-primary" href="<?= e(app_url('products/index.php')) ?>">Shop all crafts</a>
        </section>
    <?php else: ?>
        <div class="cart-layout">
            <section aria-label="Cart items">
                <?php foreach ($cart['items'] as $cartItem): ?>
                    <article class="cart-panel cart-item">
                        <img src="<?= e(product_image_url($cartItem['image_path'])) ?>" alt="">
                        <div>
                            <h2>
                                <a href="<?= e(app_url('products/view.php?id=' . (int) $cartItem['product_id'])) ?>">
                                    <?= e($cartItem['product_name']) ?>
                                </a>
                            </h2>
                            <p><?= format_price($cartItem['unit_price']) ?> each</p>

                            <div class="cart-actions">
                                <?php if ($cartItem['is_available'] && $cartItem['stock'] > 0): ?>
                                    <form action="cart_action.php" method="POST">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="update">
                                        <input type="hidden" name="cart_item_id" value="<?= (int) $cartItem['cart_item_id'] ?>">
                                        <label>Qty
                                            <input type="number" name="quantity" min="1"
                                                   max="<?= min(10, $cartItem['stock']) ?>"
                                                   value="<?= (int) $cartItem['quantity'] ?>" required>
                                        </label>
                                        <button type="submit">Update</button>
                                    </form>
                                <?php else: ?>
                                    <span>Unavailable · Qty <?= (int) $cartItem['quantity'] ?></span>
                                <?php endif; ?>
                                <form action="cart_action.php" method="POST">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="remove">
                                    <input type="hidden" name="cart_item_id" value="<?= (int) $cartItem['cart_item_id'] ?>">
                                    <button type="submit" class="cart-remove">Remove</button>
                                </form>
                            </div>
                        </div>
                        <strong><?= format_price($cartItem['subtotal']) ?></strong>
                    </article>
                <?php endforeach; ?>
            </section>

            <aside class="cart-panel cart-summary">
                <h2>Order summary</h2>
                <p>Items <span><?= (int) $cart['total_quantity'] ?></span></p>
                <p>Subtotal
                    <span><?= format_price($cart['total']) ?></span>
                </p>
                <p>Shipping <span>See checkout</span></p>
                <p class="cart-total">Total before shipping
                    <strong><?= format_price($cart['total']) ?></strong>
                </p>
                <?php if ($checkoutAvailable): ?>
                    <a class="button button-primary" href="<?= e($checkoutUrl) ?>">Proceed to Checkout</a>
                    <?php if ($userId === null): ?>
                        <small>Sign in to continue to checkout.</small>
                    <?php endif; ?>
                <?php else: ?>
                    <button type="button" class="button button-primary" disabled>Proceed to Checkout</button>
                    <small>Checkout is not available yet.</small>
                <?php endif; ?>
            </aside>
        </div>
    <?php endif; ?>
</main>

<?php require __DIR__ . '/../includes/store-footer.php'; ?>
