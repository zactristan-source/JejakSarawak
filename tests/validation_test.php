<?php
/** CLI boundary tests for the registration/profile rules.  Run: php tests/m2/validation_test.php */
// Locate the project root by walking up until includes/validation.php is found,
// so this file works from tests/ and from tests/m2/ without editing paths.
$root = __DIR__;
while (!is_file($root . '/includes/validation.php') && dirname($root) !== $root) {
    $root = dirname($root);
}
if (!is_file($root . '/includes/validation.php')) {
    fwrite(STDERR, "Cannot find includes/validation.php above " . __DIR__ . "\n");
    exit(2);
}
require_once $root . '/includes/validation.php';
$pass = $fail = 0;
function t(string $label, bool $cond): void { global $pass, $fail; $cond ? $pass++ : $fail++; echo ($cond ? 'PASS' : 'FAIL') . "  $label\n"; }
$ok  = fn($r) => $r === null;
$bad = fn($r) => $r !== null;

// Full name 3–100, letters/space/' - . @ /
t('name 2 chars rejected',   $bad(validate_full_name('Al')));
t('name 3 chars accepted',   $ok(validate_full_name('Ali')));
t('name 100 accepted',       $ok(validate_full_name(str_repeat('a', 100))));
t('name 101 rejected',       $bad(validate_full_name(str_repeat('a', 101))));
t("name with ' - . @ /",     $ok(validate_full_name("Siti A-B O'Neil Jr. @ x/y")));
t('name with digit rejected',$bad(validate_full_name('Siti123')));
t('name with <script> rejected', $bad(validate_full_name('<script>alert(1)</script>')));
t('name only punctuation rejected', $bad(validate_full_name('...')));
t('name with tab rejected',   $bad(validate_full_name("Siti\tAminah")));
// Email
t('email valid',             $ok(validate_email_value('aminah@example.com')));
t('email no @ rejected',     $bad(validate_email_value('aminah.example.com')));
t('email 100 chars accepted',$ok(validate_email_value(str_repeat('a', 50) . '@' . str_repeat('b', 45) . '.com')));
t('email 101 chars rejected',$bad(validate_email_value(str_repeat('a', 50) . '@' . str_repeat('b', 46) . '.com')));
t('email lowercased',        validate_registration(['email' => 'AMINAH@Example.COM'])[0]['email'] === 'aminah@example.com');
// Phone
t('phone 0128765432',        $ok(validate_phone('0128765432')));
t('phone +60128765432',      $ok(validate_phone('+60128765432')));
t('phone 01 + 9 digits',     $ok(validate_phone('01123456789')));
t('phone 01 + 7 digits rejected', $bad(validate_phone('011234567')));
t('phone 01 + 10 digits rejected', $bad(validate_phone('011234567890')));
t('phone landline rejected', $bad(validate_phone('0382345678')));
t('phone letters rejected',  $bad(validate_phone('01abcdefgh')));
t('phone +60 normalised to 0', normalise_phone('+60128765432') === '0128765432');
// Address / postcode / city / state
t('address 9 rejected',      $bad(validate_address(str_repeat('a', 9))));
t('address 10 accepted',     $ok(validate_address(str_repeat('a', 10))));
t('address 200 accepted',    $ok(validate_address(str_repeat('a', 200))));
t('address 201 rejected',    $bad(validate_address(str_repeat('a', 201))));
t('postcode 4 digits rejected', $bad(validate_postcode('9430')));
t('postcode 5 digits accepted', $ok(validate_postcode('94300')));
t('postcode 6 digits rejected', $bad(validate_postcode('943000')));
t('postcode letters rejected',  $bad(validate_postcode('9430A')));
t('city empty rejected',     $bad(validate_city('')));
t('state in list accepted',  $ok(validate_state('Sarawak')));
t('state not in list rejected', $bad(validate_state('Atlantis')));
t('state empty rejected',    $bad(validate_state('')));
// Password
t('password 9 chars rejected',  $bad(validate_password_value('Abcdef1!x')));
t('password 10 valid accepted', $ok(validate_password_value('Abcdef1!xy')));
t('password 64 valid accepted', $ok(validate_password_value('Aa1!' . str_repeat('x', 60))));
t('password 65 rejected',       $bad(validate_password_value('Aa1!' . str_repeat('x', 61))));
t('password no uppercase',      $bad(validate_password_value('abcdef1!xy')));
t('password no lowercase',      $bad(validate_password_value('ABCDEF1!XY')));
t('password no digit',          $bad(validate_password_value('Abcdefg!xy')));
t('password no special',        $bad(validate_password_value('Abcdefg1xy')));
t('password example from brief',$ok(validate_password_value('Kraf@Sarawak2026')));
t('confirm mismatch rejected',  isset(validate_password_pair('Abcdef1!xy', 'Abcdef1!xz')['password_confirm']));
t('confirm match accepted',     validate_password_pair('Abcdef1!xy', 'Abcdef1!xy') === []);
// Whole-form + type juggling
[$c, $e] = validate_registration(['full_name' => ['x'], 'email' => ['a'], 'password' => ['p']]);
t('array inputs (name[]=) rejected, no crash', isset($e['full_name'], $e['email'], $e['password']));
[$c, $e] = validate_registration(['full_name' => 'Siti Aminah binti Ali', 'email' => 'aminah@example.com', 'phone' => '0128765432',
    'address' => 'Lot 12, Jalan Muara Tuang', 'postcode' => '94300', 'city' => 'Kota Samarahan', 'state' => 'Sarawak',
    'password' => 'Kraf@Sarawak2026', 'password_confirm' => 'Kraf@Sarawak2026']);
t('fully valid registration has no errors', $e === []);
// Open-redirect guard
define('APP_BASE', '/JejakSarawak'); require_once $root . '/includes/helpers.php';
t('next: external URL blocked',   safe_next('https://evil.com', '/x') === '/x');
t('next: //evil blocked',         safe_next('//evil.com', '/x') === '/x');
t('next: other path blocked',     safe_next('/other', '/x') === '/x');
t('next: backslash blocked',      safe_next('/JejakSarawak/\\evil', '/x') === '/x');
t('next: local path allowed',     safe_next('/JejakSarawak/cart/checkout.php', '/x') === '/JejakSarawak/cart/checkout.php');
echo "\n$pass passed, $fail failed\n"; exit($fail ? 1 : 0);
