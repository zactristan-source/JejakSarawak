/**
 * Validate a positive database record ID
 * supplied through a URL.
 */

function adminReadModuleId(mixed $value): int
{
    if (!is_string($value)) {
        http_response_code(400);

        exit('Invalid record ID.');
    }

    $id = filter_var(
        $value,
        FILTER_VALIDATE_INT,
        [
            'options' => [
                'min_range' => 1,
                'max_range' => 4294967295
            ]
        ]
    );

    if ($id === false) {
        http_response_code(400);

        exit('Invalid record ID.');
    }

    return $id;
}