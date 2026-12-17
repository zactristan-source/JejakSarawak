<?php

declare(strict_types=1);

/**
 * JejakSarawak - Product Input Validation
 * Owner: Member 5
 */

function validateAdminProduct(array $input): array
{
    $errors = [];
    $values = [];

    // Retrieve and normalise text fields.

    $readText = static function (mixed $value): string {
        if (!is_string($value)) {
            return '';
        }

        return preg_replace('/^\s+|\s+$/u', '', $value) ?? '';
    };

    // Product name

    $productName = $readText($input['product_name'] ?? '');

    $values['product_name'] = $productName;

    $nameLength = preg_match_all('/./us', $productName);

    if ($nameLength < 3 || $nameLength > 100) {
        $errors['product_name'] =
            'Product name must contain 3 to 100 characters.';
    }

    // Product description

    $description = $readText($input['description'] ?? '');

    $values['description'] = $description;

    $descriptionLength = preg_match_all('/./us', $description);

    if ($descriptionLength < 20 || $descriptionLength > 1000) {
        $errors['description'] =
            'Description must contain 20 to 1000 characters.';
    }

    // Category ID

    $categoryId = $readText($input['category_id'] ?? '');

    $values['category_id'] = $categoryId;

    $validCategoryId = filter_var(
        $categoryId,
        FILTER_VALIDATE_INT,
        [
            'options' => [
                'min_range' => 1,
                'max_range' => 4294967295
            ]
        ]
    );

    if ($validCategoryId === false) {
        $errors['category_id'] =
            'Please select a valid category.';
    }

    // Product price

    $price = $readText($input['price'] ?? '');

    $values['price'] = $price;

    if (!preg_match(
        '/\A[0-9]{1,5}(?:\.[0-9]{1,2})?\z/',
        $price
    )) {
        $errors['price'] =
            'Price must be between RM0.01 and RM99,999.99 '
            . 'with a maximum of two decimal places.';
    } else {

        $parts = explode('.', $price);

        $whole = (int) $parts[0];

        $fraction = str_pad(
            $parts[1] ?? '',
            2,
            '0',
            STR_PAD_RIGHT
        );

        // Calculate in cents to avoid floating-point errors.

        $priceInCents = ($whole * 100) + (int) $fraction;

        if ($priceInCents < 1 || $priceInCents > 9999999) {
            $errors['price'] =
                'Price must be between RM0.01 and RM99,999.99.';
        } else {
            $values['price'] = $whole . '.' . $fraction;
        }
    }

    // Stock quantity

    $stockQuantity = $readText(
        $input['stock_quantity'] ?? ''
    );

    $values['stock_quantity'] = $stockQuantity;

    if (!preg_match('/\A[0-9]{1,4}\z/', $stockQuantity)) {
        $errors['stock_quantity'] =
            'Stock must be a whole number between 0 and 9999.';
    }

    // Availability and featured status

    foreach (['is_available', 'is_featured'] as $field) {

        $value = array_key_exists($field, $input)
            ? $input[$field]
            : '0';

        if (!in_array($value, ['0', '1'], true)) {
            $errors[$field] = 'Invalid status value.';
            $values[$field] = false;
        } else {
            $values[$field] = $value === '1';
        }
    }

    return [
        'valid' => empty($errors),
        'values' => $values,
        'errors' => $errors
    ];
}