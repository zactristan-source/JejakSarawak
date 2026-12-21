<?php
// cart/index.php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/cart_functions.php';

no_cache();

$pdo = db();
$userId = auth_user_id();

$cart = getCartDetails($pdo, $userId);

$flash = $_SESSION['cart_flash'] ?? null;

unset($_SESSION['cart_flash']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Cart – JejakSarawak</title>
</head>
<body>
    <h1>Shopping Cart</h1>

    <?php if ($flash): ?>
        <p style="color: <?= $flash['success'] ? 'green' : 'red' ?>;">
            <?= htmlspecialchars($flash['message']) ?>
        </p>
    <?php endif; ?>

    <?php if (empty($cart['items'])): ?>
        <p>Your cart is empty.</p>
    <?php else: ?>
        <table border="1" cellpadding="8" cellspacing="0">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Unit Price (RM)</th>
                    <th>Quantity</th>
                    <th>Subtotal (RM)</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($cart['items'] as $item): ?>
                    <tr>
                        <td><?= htmlspecialchars($item['product_name']) ?></td>
                        <td><?= number_format($item['unit_price'], 2) ?></td>
                        <td>
                            <form action="cart_action.php" method="POST">
                                <?= csrfField() ?>
                                <input type="hidden" name="action" value="update">
                                <input type="hidden" name="cart_item_id" value="<?= $item['cart_item_id'] ?>">
                                <input
                                    type="number"
                                    name="quantity"
                                    value="<?= $item['quantity'] ?>"
                                    min="1"
                                    max="<?= min(10, $item['stock']) ?>"
                                    required
                                >
                                <button type="submit">Update</button>
                            </form>
                        </td>
                        <td><?= number_format($item['subtotal'], 2) ?></td>
                        <td>
                            <form action="cart_action.php" method="POST">
                                <?= csrfField() ?>
                                <input type="hidden" name="action" value="remove">
                                <input type="hidden" name="cart_item_id" value="<?= $item['cart_item_id'] ?>">
                                <button type="submit">Remove</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <p><strong>Total Items:</strong> <?= $cart['total_quantity'] ?></p>
        <p><strong>Total:</strong> RM <?= number_format($cart['total'], 2) ?></p>

        <a href="<?= e($userId === null
    ? login_url('/checkout/index.php')
    : url('/checkout/index.php')) ?>">
    Proceed to Checkout
</a>
    <?php endif; ?>
</body>
</html>
