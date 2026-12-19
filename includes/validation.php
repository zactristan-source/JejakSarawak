<?php
declare(strict_types=1);
/**
 * Field rules from Section 5 of the assessment brief.
 * Self-contained (no DB / session) so it can be unit-tested from the CLI.
 * Every validate_* function returns null when valid, or a clear error message.
 */
const MY_STATES = [
    'Johor', 'Kedah', 'Kelantan', 'Melaka', 'Negeri Sembilan', 'Pahang', 'Perak', 'Perlis',
    'Pulau Pinang', 'Sabah', 'Sarawak', 'Selangor', 'Terengganu',
    'Kuala Lumpur', 'Labuan', 'Putrajaya',
];
const PASSWORD_MIN_LEN = 10;
const PASSWORD_MAX_LEN = 64;

/** Read a trimmed string from input; arrays / non-strings (e.g. name[]=x) become '' (rejected as required). */
function v_str(array $in, string $key): string
{
    $v = $in[$key] ?? '';
    return is_string($v) ? trim($v) : '';
}

function v_len(string $s): int
{
    return mb_strlen($s, 'UTF-8');
}

function validate_full_name(string $v): ?string
{
    if ($v === '') return 'Full name is required.';
    if (!mb_check_encoding($v, 'UTF-8')) return 'Full name contains invalid characters.';
    $n = v_len($v);
    if ($n < 3 || $n > 100) return 'Full name must be 3–100 characters.';
    if (!preg_match('/^[\p{L} \'\-.@\/]+$/u', $v) || !preg_match('/\p{L}/u', $v)) {
        return "Full name may contain only letters, spaces and ' - . @ /";
    }
    return null;
}

function validate_email_value(string $v): ?string
{
    if ($v === '') return 'Email address is required.';
    if (v_len($v) > 100) return 'Email address must be at most 100 characters.';
    if (!filter_var($v, FILTER_VALIDATE_EMAIL)) return 'Enter a valid email address.';
    return null;
}

/** "+60" may replace the leading 0; stored in local 01x format. */
function normalise_phone(string $v): string
{
    $v = trim($v);
    return str_starts_with($v, '+60') ? '0' . substr($v, 3) : $v;
}

function validate_phone(string $v): ?string
{
    if ($v === '') return 'Contact number is required.';
    if (!preg_match('/^01\d{8,9}$/', normalise_phone($v))) {
        return 'Enter a Malaysian mobile number: 01 followed by 8–9 digits (e.g. 0128765432 or +60128765432).';
    }
    return null;
}

function validate_address(string $v): ?string
{
    if ($v === '') return 'Delivery address is required.';
    if (!mb_check_encoding($v, 'UTF-8') || preg_match('/[\x00-\x1F\x7F]/', $v)) return 'Delivery address contains invalid characters.';
    $n = v_len($v);
    if ($n < 10 || $n > 200) return 'Delivery address must be 10–200 characters.';
    return null;
}

function validate_postcode(string $v): ?string
{
    if ($v === '') return 'Postcode is required.';
    return preg_match('/^\d{5}$/', $v) ? null : 'Postcode must be exactly 5 digits.';
}

function validate_city(string $v): ?string
{
    if ($v === '') return 'City is required.';
    if (!mb_check_encoding($v, 'UTF-8')) return 'City contains invalid characters.';
    $n = v_len($v);
    if ($n < 2 || $n > 100) return 'City must be 2–100 characters.';
    if (!preg_match('/^[\p{L}\p{N} \'\-.,\/()]+$/u', $v)) return 'City contains invalid characters.';
    return null;
}

function validate_state(string $v): ?string
{
    if ($v === '') return 'Please select a state.';
    return in_array($v, MY_STATES, true) ? null : 'Please choose a state from the list.';
}

/** Password is NOT trimmed (spaces may be intentional). */
function validate_password_value(string $pw): ?string
{
    if (!mb_check_encoding($pw, 'UTF-8')) return 'Password contains invalid characters.';
    $n = v_len($pw);
    if ($n < PASSWORD_MIN_LEN || $n > PASSWORD_MAX_LEN) {
        return 'Password must be ' . PASSWORD_MIN_LEN . '–' . PASSWORD_MAX_LEN . ' characters.';
    }
    $missing = [];
    if (!preg_match('/\p{Lu}/u', $pw)) $missing[] = 'an uppercase letter';
    if (!preg_match('/\p{Ll}/u', $pw)) $missing[] = 'a lowercase letter';
    if (!preg_match('/\d/', $pw)) $missing[] = 'a number';
    if (!preg_match('/[^\p{L}\p{N}\s]/u', $pw)) $missing[] = 'a special character';
    return $missing ? 'Password must include ' . implode(', ', $missing) . '.' : null;
}

function validate_password_pair(string $pw, string $confirm): array
{
    $errors = [];
    if (($e = validate_password_value($pw)) !== null) $errors['password'] = $e;
    if ($confirm === '') {
        $errors['password_confirm'] = 'Please confirm your password.';
    } elseif (!hash_equals($pw, $confirm)) {
        $errors['password_confirm'] = 'Passwords do not match.';
    }
    return $errors;
}

/** Fields shared by registration and profile editing. Returns [cleanValues, errors]. */
function validate_profile_fields(array $in): array
{
    $clean = [
        'full_name' => v_str($in, 'full_name'),
        'phone'     => normalise_phone(v_str($in, 'phone')),
        'address'   => v_str($in, 'address'),
        'postcode'  => v_str($in, 'postcode'),
        'city'      => v_str($in, 'city'),
        'state'     => v_str($in, 'state'),
    ];
    $errors = array_filter([
        'full_name' => validate_full_name($clean['full_name']),
        'phone'     => validate_phone(v_str($in, 'phone')),
        'address'   => validate_address($clean['address']),
        'postcode'  => validate_postcode($clean['postcode']),
        'city'      => validate_city($clean['city']),
        'state'     => validate_state($clean['state']),
    ]);
    return [$clean, $errors];
}

function validate_registration(array $in): array
{
    [$clean, $errors] = validate_profile_fields($in);
    $clean['email'] = mb_strtolower(v_str($in, 'email'), 'UTF-8');   // stored in lowercase
    if (($e = validate_email_value($clean['email'])) !== null) $errors['email'] = $e;

    $pw      = is_string($in['password'] ?? null) ? $in['password'] : '';
    $confirm = is_string($in['password_confirm'] ?? null) ? $in['password_confirm'] : '';
    $errors  = array_merge($errors, validate_password_pair($pw, $confirm));
    return [$clean, $errors];
}
