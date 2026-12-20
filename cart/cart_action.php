<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/cart_functions.php';

// Only allow POST requests.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Method not allowed.');
}

// Use Member 7's shared CSRF protection.
requireValidCSRF();

$pdo = db();
$userId = auth_user_id();

$action = $_POST['action'] ?? '';
$result = [
    'success' => false,
    'message' => 'Invalid action.'
];

switch ($action) {
    case 'add':
        $productId = filter_var(
            $_POST['product_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        $quantity = filter_var(
            $_POST['quantity'] ?? 1,
            FILTER_VALIDATE_INT
        );

        if ($productId > 0 && $quantity >= 1) {
            $result = addToCart(
                $pdo, $productId, $quantity, $userId
            );
        }
        break;

    case 'update':
        $cartItemId = filter_var(
            $_POST['cart_item_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        $quantity = filter_var(
            $_POST['quantity'] ?? null,
            FILTER_VALIDATE_INT
        );

        if ($cartItemId > 0 && $quantity >= 1) {
            $result = updateCartItemQuantity(
                $pdo, $cartItemId, $quantity, $userId
            );
        }
        break;

    case 'remove':
        $cartItemId = filter_var(
            $_POST['cart_item_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        if ($cartItemId > 0) {
            $result = removeCartItem(
                $pdo, $cartItemId, $userId
            );
        }
        break;
}

$_SESSION['cart_flash'] = $result;

redirect(url('/cart/index.php'));
