<?php

declare(strict_types=1);

function validateDelivery(array $data): array
{
    $errors = [];

    // 1. Retrieve and normalize input.
    $name = trim(is_string($data['fullName'] ?? null)
        ? $data['fullName'] : '');

    $phone = trim(is_string($data['phone'] ?? null)
        ? $data['phone'] : '');

    $address = trim(is_string($data['address'] ?? null)
        ? $data['address'] : '');

    $postcode = trim(is_string($data['postcode'] ?? null)
        ? $data['postcode'] : '');

    $city = trim(is_string($data['city'] ?? null)
        ? $data['city'] : '');

    $state = trim(is_string($data['state'] ?? null)
        ? $data['state'] : '');

    $phone = preg_replace('/[\s-]/u', '', $phone);

    // 2. Full name validation.
    if (
        mb_strlen($name) < 3 ||
        mb_strlen($name) > 100 ||
        !preg_match("~^[\p{L} .@/'-]+$~u", $name)
    ) {
        $errors['fullName'] =
            'Enter a valid name (3-100 characters).';
    }

    // 3. Malaysian mobile number validation.
    if (!preg_match('/^(?:01\d{8,9}|\+601\d{8,9})$/D', $phone)) {
        $errors['phone'] =
            'Please enter a valid Malaysian mobile number.';
    }

    // 4. Delivery address validation.
    if (
        mb_strlen($address) < 10 ||
        mb_strlen($address) > 200
    ) {
        $errors['address'] =
            'Delivery address must contain 10-200 characters.';
    }

    // 5. Postcode validation.
    if (
        !preg_match('/^\d{5}$/D', $postcode) ||
        $postcode === '00000'
    ) {
    $errors['postcode'] =
        'Please enter a valid 5-digit postcode.';
    }

    // 6. City validation.
    if (
    mb_strlen($city) < 1 ||
    mb_strlen($city) > 100 ||
    !preg_match('/^[\p{L} ]+$/uD', $city)
    ) {
    $errors['city'] =
        'City must contain 1-100 characters, letters and spaces only.';
    }
    // 7. Allowed Malaysian states and federal territories.
    $allowedStates = [
        'Johor',
        'Kedah',
        'Kelantan',
        'Melaka',
        'Negeri Sembilan',
        'Pahang',
        'Perak',
        'Perlis',
        'Pulau Pinang',
        'Sabah',
        'Sarawak',
        'Selangor',
        'Terengganu',
        'Kuala Lumpur',
        'Putrajaya',
        'Labuan'
    ];

    // 8. State validation.
    if (!in_array($state, $allowedStates, true)) {
        $errors['state'] =
            'Please select a valid Malaysian state.';
    }

    // 9. Return all validation errors.
    return $errors;
}
