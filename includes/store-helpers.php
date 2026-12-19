<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

if (!defined('APP_BASE_URL')) {
    $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    $segments = explode('/', trim($scriptName, '/'));
    $firstSegment = $segments[0] ?? '';
    $baseUrl = ($firstSegment === '' || str_contains($firstSegment, '.')) ? '' : '/' . $firstSegment;
    define('APP_BASE_URL', $baseUrl);
}

function app_url(string $path = ''): string
{
    if ($path === '') {
        return APP_BASE_URL === '' ? '/' : APP_BASE_URL . '/';
    }
    return APP_BASE_URL . '/' . ltrim($path, '/');
}

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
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
    return $timestamp === false ? 'Not available' : date('d M Y', $timestamp);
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
