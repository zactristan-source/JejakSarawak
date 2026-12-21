<?php
require_once __DIR__ . '/../includes/bootstrap.php';
no_cache();
$user = require_login();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCSRF();
    $cur = is_string($_POST['current_password'] ?? null) ? $_POST['current_password'] : '';
    $new = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $con = is_string($_POST['password_confirm'] ?? null) ? $_POST['password_confirm'] : '';

    $st = db()->prepare('SELECT password_hash FROM users WHERE user_id = ?');
    $st->execute([$user['user_id']]);
    if (!password_verify($cur, (string) $st->fetchColumn())) {
        $errors['current_password'] = 'Current password is incorrect.';
    }
    $errors += validate_password_pair($new, $con);
    if (!$errors && hash_equals($cur, $new)) {
        $errors['password'] = 'The new password must be different from the current one.';
    }
    if (!$errors) {
        db()->prepare('UPDATE users SET password_hash = ? WHERE user_id = ?')
            ->execute([auth_hash_password($new), $user['user_id']]);
        session_regenerate_id(true);                 // new ID after a credential change
        unset($_SESSION['csrf_token']);
        flash_set('success', 'Your password has been changed.');
        redirect(url('/auth/profile.php'));
    }
}
$pageTitle = 'Change password'; $pageScripts = ['auth.js'];
require __DIR__ . '/../includes/header.php';
?>
<main class="container narrow">
  <h1>Change password</h1>
  <form class="card" method="post" action="" data-auth-form="password" novalidate>
    <?= csrfField() ?>
    <?php
    input_field('current_password', 'Current password', '', $errors, ['type' => 'password', 'autocomplete' => 'current-password', 'maxlength' => 64]);
    input_field('password', 'New password', '', $errors, ['type' => 'password', 'autocomplete' => 'new-password', 'maxlength' => 64]);
    input_field('password_confirm', 'Confirm new password', '', $errors, ['type' => 'password', 'autocomplete' => 'new-password', 'maxlength' => 64]);
    password_checklist();
    ?>
    <button class="btn" type="submit">Update password</button>
  </form>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
