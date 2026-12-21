<?php

declare(strict_types=1);

function checkoutPaymentMethods(): array
{
    return [
        'dummy_card' => 'Credit / Debit Card',
        'dummy_tng' => "Touch 'n Go eWallet",
        'dummy_qr' => 'DuitNow QR'
    ];
}

function checkoutPaymentMethodLabel(string $method): string
{
    if ($method === 'dummy') {
        return 'Dummy Payment';
    }

    return checkoutPaymentMethods()[$method]
        ?? 'Unknown Payment Method';
}