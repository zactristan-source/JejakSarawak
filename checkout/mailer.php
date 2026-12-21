<?php

declare(strict_types=1);

use PHPMailer\PHPMailer\PHPMailer;

require_once __DIR__ . '/receipt-data.php';
require_once __DIR__ . '/payment-methods.php';

/**
 * Send a purchase confirmation after successful checkout.
 */
function sendPurchaseConfirmation(
    PDO $pdo,
    int $orderId,
    int $userId
): void {

    // Email must be sent after the transaction commits.
    if ($pdo->inTransaction()) {
        throw new LogicException(
            'Email cannot be sent during a transaction.'
        );
    }

    require_once __DIR__ . '/../vendor/autoload.php';

    // 1. Load local SMTP configuration.
    $configFile = __DIR__ . '/../config/mail.local.php';

    if (!is_file($configFile)) {
        throw new RuntimeException(
            'SMTP configuration is missing.'
        );
    }

    $config = require $configFile;

    // 2. Retrieve successful order information.
    $receipt = getCheckoutReceipt(
        $pdo,
        $orderId,
        $userId
    );

    if ($receipt === null) {
        throw new RuntimeException(
            'Successful order not found.'
        );
    }

    $order = $receipt['order'];
    $items = $receipt['items'];

    // 3. Retrieve the member's email from the database.
    $stmt = $pdo->prepare("
        SELECT email
        FROM users
        WHERE user_id = :user_id
    ");

    $stmt->execute([
        'user_id' => $userId
    ]);

    $email = $stmt->fetchColumn();

    if (
        !is_string($email) ||
        !filter_var($email, FILTER_VALIDATE_EMAIL)
    ) {
        throw new RuntimeException(
            'Invalid customer email.'
        );
    }

    // 4. Configure PHPMailer.
    $mail = new PHPMailer(true);

    $mail->isSMTP();

    $mail->Host = $config['host'];
    $mail->Port = (int) $config['port'];

    $mail->SMTPAuth = true;
    $mail->Username = $config['username'];
    $mail->Password = $config['password'];

    $mail->SMTPSecure = match ($config['encryption']) {
        'tls' => PHPMailer::ENCRYPTION_STARTTLS,
        'ssl' => PHPMailer::ENCRYPTION_SMTPS,
        default => throw new RuntimeException(
            'Invalid SMTP encryption setting.'
        )
    };

    $mail->CharSet = 'UTF-8';
    $mail->Timeout = 10;

    // 5. Configure sender and recipient.
    $mail->setFrom(
        $config['from_email'],
        $config['from_name']
    );

    $mail->addAddress($email);

    // 6. Prepare purchased item details.
    $itemLines = [];

    foreach ($items as $item) {

        $itemLines[] =
            $item['product_name'] .
            ' x ' . $item['quantity'] .
            ' - RM ' . $item['item_total'];
    }

    $itemSummary = implode("\n", $itemLines);

    // 7. Prepare confirmation email.
    $mail->Subject =
        'JejakSarawak - Order Confirmed ' .
        $order['order_reference'];

    $mail->isHTML(false);

    $mail->Body =
        "Dear " . $order['recipient_name'] . ",\n\n" .
        "Thank you for shopping with JejakSarawak.\n" .
        "Your order has been confirmed.\n\n" .

        "Order reference: " .
            $order['order_reference'] . "\n" .

        "Payment reference: " .
            $order['payment_reference'] . "\n" .

        "Order date: " .
            $order['order_date'] . "\n\n" .

        "Purchased items:\n" .
            $itemSummary . "\n\n" .

        "Total: RM " .
            $order['total_amount'] . "\n" .

        "Payment method: " .
            checkoutPaymentMethodLabel(
                $order['payment_method']
             ) . "\n" .

                "Payment status: Successful\n\n" .
        "Thank you for supporting Sarawak crafts.\n\n" .

        "JejakSarawak Team\n\n" .

        "This is a simulated purchase. " .
        "No real money was charged.";

    // 8. Send the confirmation email.
    $mail->send();
}
