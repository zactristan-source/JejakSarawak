<?php

declare(strict_types=1);

require_once __DIR__ . '/cart.php';

/**
 * Convert a database product price into integer cents.
 */
function checkoutPriceToCents(string $price): int
{
    if (!preg_match('/^\d{1,5}\.\d{2}$/D', $price)) {
        throw new InvalidArgumentException('Invalid product price.');
    }

    [$ringgit, $sen] = explode('.', $price);

    $cents = ((int) $ringgit * 100) + (int) $sen;

    if ($cents <= 0) {
        throw new InvalidArgumentException('Price must be positive.');
    }

    return $cents;
}

/**
 * Convert integer cents into a decimal monetary string.
 */
function checkoutCentsToMoney(int $cents): string
{
    return intdiv($cents, 100) . '.' .
        str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
}

/**
 * Calculate order totals using database product prices.
 */
function calculateCheckoutTotals(array $items): array
{
    if (validateCheckoutCart($items) !== []) {
        throw new InvalidArgumentException('Invalid shopping cart.');
    }

    $subtotalCents = 0;

    foreach ($items as &$item) {

        $unitPriceCents = checkoutPriceToCents(
            (string) $item['price']
        );

        $quantity = (int) $item['quantity'];

        $itemTotalCents = $unitPriceCents * $quantity;

        $subtotalCents += $itemTotalCents;

        if ($subtotalCents > 999999999999) {
            throw new OverflowException('Order total is too large.');
        }

        $item['item_total'] = checkoutCentsToMoney(
            $itemTotalCents
        );
    }

    unset($item);

    return [
        'items' => $items,
        'subtotal' => checkoutCentsToMoney($subtotalCents),
        'total_amount' => checkoutCentsToMoney($subtotalCents)
    ];
}
