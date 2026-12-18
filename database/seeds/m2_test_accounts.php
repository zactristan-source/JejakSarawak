<?php
/**
 * Creates the Member and Administrator TEST accounts (CLI only):  php database/seeds/m2_test_accounts.php
 * Hashes are generated at run time with the same function the application uses.
 * These are throw-away demo credentials, not real user data.
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/auth.php';

$accounts = [
    ['Admin Sarawak',        'admin@jejaksarawak.test',     'Admin@Sarawak2026!',   'admin',  'active'],
    ['Siti Aminah binti Ali','member@jejaksarawak.test',    'Kraf@Sarawak2026',     'member', 'active'],
    ['Suspended Tester',     'suspended@jejaksarawak.test', 'Suspended@2026Test',   'member', 'suspended'],
];
$sql = 'INSERT INTO users (full_name,email,phone,address,postcode,city,state,password_hash,role,status)
        VALUES (?,?,?,?,?,?,?,?,?,?)
        ON DUPLICATE KEY UPDATE password_hash=VALUES(password_hash), role=VALUES(role), status=VALUES(status)';
$st = db()->prepare($sql);
foreach ($accounts as [$name, $email, $pw, $role, $status]) {
    $st->execute([$name, $email, '0128765432', 'Lot 12, Jalan Muara Tuang', '94300', 'Kota Samarahan', 'Sarawak', auth_hash_password($pw), $role, $status]);
    echo "$role/$status  $email\n";
}
