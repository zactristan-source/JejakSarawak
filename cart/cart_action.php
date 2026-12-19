<?php
// cart/cart_action.php
session_start();

 // Adjust path to shared PDO connection
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/cart_functions.php';

$userId = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
$action = $_POST['action'] ?? '';
$result = ['success' => false, 'message' => 'Invalid action.'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    switch ($action) {
        case 'add':
            $productId = (int) ($_POST['product_id'] ?? 0);
            $quantity  = (int) ($_POST['quantity'] ?? 1);
            $result = addToCart($pdo, $productId, $quantity, $userId);
            break;

        case 'update':
            $cartItemId = (int) ($_POST['cart_item_id'] ?? 0);
            $quantity   = (int) ($_POST['quantity'] ?? 1);
            $result = updateCartItemQuantity($pdo, $cartItemId, $quantity, $userId);
            break;

        case 'remove':
            $cartItemId = (int) ($_POST['cart_item_id'] ?? 0);
            $result = removeCartItem($pdo, $cartItemId, $userId);
            break;
    }
}

$_SESSION['cart_flash'] = $result;
header('Location: index.php');
exit;
