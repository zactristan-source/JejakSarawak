<?php
declare(strict_types=1);

require_once __DIR__ . '/validate.php';

// Return JSON instead of plain text.
header('Content-Type: application/json; charset=UTF-8');

// Only accept POST requests.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');

    echo json_encode([
        'success' => false,
        'message' => 'Method not allowed. Please use POST.'
    ]);

    exit;
}

// Receive customer information.
$data = $_POST;

// Validate delivery information.
$errors = validateDelivery($data);

// Reject invalid information.
if (!empty($errors)) {
    http_response_code(422);

    echo json_encode([
        'success' => false,
        'message' => 'Validation failed.',
        'errors' => $errors
    ]);

    exit;
}

// Return successful validation result.
http_response_code(200);

echo json_encode([
    'success' => true,
    'message' => 'Server-side validation successful.'
]);
