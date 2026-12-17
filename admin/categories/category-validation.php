<?php

declare(strict_types=1);

/**
 * JejakSarawak - Category Input Validation
 * Owner: Member 5
 */

function validateAdminCategoryName(mixed $value): array
{
    // Reject unexpected input types.

    if (!is_string($value)) {
        return [
            'name' => '',
            'error' => 'Please enter a valid category name.'
        ];
    }

    // Remove leading and trailing whitespace.

    $name = preg_replace('/^\s+|\s+$/u', '', $value);

    if ($name === null) {
        return [
            'name' => '',
            'error' => 'The category name contains invalid characters.'
        ];
    }

    // Category name is required.

    if ($name === '') {
        return [
            'name' => '',
            'error' => 'Category name is required.'
        ];
    }

    // Match the VARCHAR(100) database column.

    if (preg_match_all('/./us', $name) > 100) {
        return [
            'name' => $name,
            'error' => 'Category name must not exceed 100 characters.'
        ];
    }

    return [
        'name' => $name,
        'error' => null
    ];
}