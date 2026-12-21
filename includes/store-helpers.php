<?php

declare(strict_types=1);

// Use the shared M2/M7 application components.
require_once __DIR__ . '/bootstrap.php';

// Compatibility function for M1's catalogue.
function db_connection(): PDO
{
    return db();
}

// Use the shared application base URL.
function app_url(string $path = ''): string
{
    return url('/' . ltrim($path, '/'));
}

function format_price(mixed $amount): string
{
    return 'RM ' . number_format((float) $amount, 2);
}

function format_product_date(?string $date): string
{
    if (!$date) {
        return 'Not available';
    }

    $timestamp = strtotime($date);

    return $timestamp === false
        ? 'Not available'
        : date('d M Y', $timestamp);
}

function product_image_url(?string $imagePath): string
{
    $path = trim(str_replace('\\', '/', (string) $imagePath));

    if (
        $path === ''
        || str_contains($path, '..')
        || str_starts_with($path, '/')
        || !str_starts_with($path, 'assets/images/products/')
    ) {
        return app_url('assets/images/product-placeholder.svg');
    }

    return app_url($path);
}
