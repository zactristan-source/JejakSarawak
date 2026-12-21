<?php

declare(strict_types=1);

// Return a structured JSON response.
function checkoutJson(int $status, array $data): never
{
    http_response_code($status);

    header('Content-Type: application/json; charset=UTF-8');

    echo json_encode(
        $data,
        JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
    );

    exit;
}

// Only accept POST requests.
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {

    header('Allow: POST');

    checkoutJson(405, [
        'success' => false,
        'message' => 'Method not allowed. Please use POST.'
    ]);
}

try {

    require_once __DIR__ . '/../includes/bootstrap.php';
    require_once __DIR__ . '/validate.php';
    require_once __DIR__ . '/transaction.php';

    // 1. Verify member authentication.
    $member = auth_user();

    if ($member === null) {

        checkoutJson(401, [
            'success' => false,
            'message' => 'Please sign in again before checkout.'
        ]);
    }

    // 2. Verify member role and account status.
    if (
        $member['role'] !== 'member' ||
        $member['status'] !== 'active'
    ) {
        checkoutJson(403, [
            'success' => false,
            'message' => 'Only active members can place orders.'
        ]);
    }

    // 3. Validate CSRF protection.
    if (!validateCSRFToken()) {

        checkoutJson(403, [
            'success' => false,
            'message' => 'Invalid security token. Please refresh the page.'
        ]);
    }

    // 4. Validate delivery information.
    $errors = validateDelivery($_POST);

    if (!empty($errors)) {

        checkoutJson(422, [
            'success' => false,
            'message' => 'Please correct your delivery information.',
            'errors' => $errors
        ]);
    }

    // 5. Validate the dummy payment scenario.
    $scenario = $_POST['scenario'] ?? null;

    if (
        !is_string($scenario) ||
        !in_array($scenario, ['success', 'failure'], true)
    ) {
        checkoutJson(422, [
            'success' => false,
            'message' => 'Invalid payment scenario.'
        ]);
    }
    // Validate the selected payment method.
$paymentMethod = $_POST['payment_method'] ?? null;

if (
    !is_string($paymentMethod) ||
    !array_key_exists(
        $paymentMethod,
        checkoutPaymentMethods()
    )
) {
    checkoutJson(422, [
        'success' => false,
        'message' => 'Please select a valid payment method.'
    ]);
}
    // 6. Normalize validated delivery information.
    $delivery = [
        'fullName' => trim($_POST['fullName']),
        'phone' => preg_replace(
            '/[\s-]/u',
            '',
            trim($_POST['phone'])
        ),
        'address' => trim($_POST['address']),
        'postcode' => trim($_POST['postcode']),
        'city' => trim($_POST['city']),
        'state' => trim($_POST['state'])
    ];

    // 7. Obtain the authenticated member ID.
    $userId = (int) $member['user_id'];

    // 8. Use the shared PDO connection.
    $pdo = db();

    // 9. Execute the atomic checkout transaction.
    $result = executeCheckout(
        $pdo,
        $userId,
        $delivery,
        $scenario,
        $paymentMethod
    );

    // 10. Return a failed payment result.
    if (!$result['success']) {

        checkoutJson(200, [
            'success' => false,
            'message' =>
                'Payment failed. Your cart has been retained.',
            'order_reference' => $result['order_reference'],
            'payment_status' => 'failed'
        ]);
    }
    // Send confirmation email after successful commit.
    $emailSent = false;

    try {

        require_once __DIR__ . '/mailer.php';

        sendPurchaseConfirmation(
        $pdo,
        $result['order_id'],
        $userId
        );

        $emailSent = true;

    } catch (Throwable $emailError) {

        // Email failure must not affect a committed order.
        error_log(
            'Purchase confirmation email failed for order ' .
            $result['order_id'] . ': ' .
            $emailError->getMessage()
        );
    }

    // 11. Return a successful payment result.
    checkoutJson(200, [
        'success' => true,
        'message' => 'Payment successful. Your order is confirmed.',
        'order_id' => $result['order_id'],
        'order_reference' => $result['order_reference'],
        'payment_reference' => $result['payment_reference'],
        'total_amount' => $result['total_amount'],
        'payment_status' => 'success',
        'email_sent' => $emailSent
    ]);

} catch (DomainException $e) {

    // Handle business-rule violations.
    checkoutJson(409, [
        'success' => false,
        'message' => $e->getMessage()
    ]);

} catch (Throwable $e) {

    // Log technical errors without exposing database details.
    error_log('Checkout error: ' . $e->getMessage());

    checkoutJson(500, [
        'success' => false,
        'message' =>
            'Unable to complete checkout. Please try again later.'
    ]);
}
