<?php
require_once __DIR__ . '/../includes/bootstrap.php';
no_cache();
$user = require_login();
$errors = []; $v = $user;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCSRF();
    [$clean, $errors] = validate_profile_fields($_POST);
    $v = array_merge($user, $clean);
    if (!$errors) {
        // The row is chosen by the SESSION user id, never by a posted id (IDOR defence).
        // Email, role and status are deliberately not editable here.
        db()->prepare('UPDATE users SET full_name=?, phone=?, address=?, postcode=?, city=?, state=? WHERE user_id=?')
            ->execute([$clean['full_name'], $clean['phone'], $clean['address'], $clean['postcode'], $clean['city'], $clean['state'], $user['user_id']]);
        flash_set('success', 'Your profile has been updated.');
        redirect(url('/auth/profile.php'));
    }
}
$pageTitle = 'My profile'; $pageScripts = ['auth.js'];
require __DIR__ . '/../includes/header.php';
?>
<main class="container">
  <h1>My profile</h1>
  <p class="lead">Keep your contact and delivery information up to date.</p>
  <div class="account-layout">
    <aside class="card side">
      <strong><?= e($user['full_name']) ?></strong><span class="small"><?= e($user['email']) ?></span>
      <a class="active" href="<?= e(url('/auth/profile.php')) ?>">Personal details</a>
      <a href="<?= e(url('/orders/history.php')) ?>">My orders</a>
      <a href="<?= e(url('/auth/change_password.php')) ?>">Change password</a>
    </aside>
    <form class="card form-grid" method="post" action="" data-auth-form="profile" novalidate>
      <?= csrfField() ?>
      <h2 class="wide">Personal information</h2>
      <?php
      input_field('full_name', 'Full name', $v['full_name'], $errors, ['autocomplete' => 'name', 'maxlength' => 100]);
      input_field('email', 'Email address', $user['email'], [], ['readonly' => true, 'hint' => 'Your email is your sign-in ID and cannot be changed here.']);
      address_fields($v, $errors);
      ?>
      <div class="wide actions"><button class="btn" type="submit">Save changes</button>
      <a class="btn btn-outline" href="<?= e(url('/auth/profile.php')) ?>">Cancel</a></div>
    </form>
  </div>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
