<?php
require_once __DIR__ . '/../includes/bootstrap.php';
no_cache();
if ($u = auth_user()) redirect(auth_home_for($u));

$old = []; $errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCSRF();
    [$clean, $errors] = validate_registration($_POST);
    $old = $clean;

    if (!$errors) {
        try {
            // role/status are fixed here: never taken from the request (mass-assignment defence)
            db()->prepare(
                'INSERT INTO users (full_name, email, phone, address, postcode, city, state, password_hash, role, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, \'member\', \'active\')'
            )->execute([
                $clean['full_name'], $clean['email'], $clean['phone'], $clean['address'],
                $clean['postcode'], $clean['city'], $clean['state'],
                auth_hash_password($_POST['password']),
            ]);
            flash_set('success', 'Your account has been created. Please sign in.');
            redirect(url('/auth/login.php'));
        } catch (PDOException $e) {
            if ($e->getCode() !== '23000') throw $e;       // 23000 = UNIQUE(email) violated (also covers races)
            $errors['email'] = 'This email address is already registered.';
        }
    }
}
$pageTitle = 'Create account'; $pageScripts = ['auth.js'];
require __DIR__ . '/../includes/header.php';
?>
<main class="container">
  <h1>Create your account</h1>
  <p class="lead">Create an account to save your details and track your orders.</p>
  <form class="card form-grid" method="post" action="" data-auth-form="register" novalidate>
    <?= csrfField() ?>
    <h2 class="wide">Your details</h2>
    <?php
    input_field('full_name', 'Full name', $old['full_name'] ?? '', $errors, ['autocomplete' => 'name', 'placeholder' => 'Enter your full name', 'maxlength' => 100]);
    input_field('email', 'Email address', $old['email'] ?? '', $errors, ['type' => 'email', 'autocomplete' => 'email', 'placeholder' => 'name@example.com', 'maxlength' => 100]);
    address_fields($old, $errors);
    input_field('password', 'Password', '', $errors, ['type' => 'password', 'autocomplete' => 'new-password', 'maxlength' => 64]);
    input_field('password_confirm', 'Confirm password', '', $errors, ['type' => 'password', 'autocomplete' => 'new-password', 'maxlength' => 64]);
    ?>
    <div class="wide"><?php password_checklist(); ?></div>
    <button class="btn wide" type="submit">Create account</button>
    <p class="wide small">Already registered? <a href="<?= e(url('/auth/login.php')) ?>">Sign in</a></p>
  </form>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
