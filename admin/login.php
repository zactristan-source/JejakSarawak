<?php
require_once __DIR__ . '/../includes/bootstrap.php';
no_cache();
$next = is_string($_GET['next'] ?? null) ? $_GET['next'] : (is_string($_POST['next'] ?? null) ? $_POST['next'] : null);
$cur = auth_user();
if ($cur && $cur['role'] === 'admin') redirect(safe_next($next, auth_home_for($cur)));

$email = ''; $formError = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCSRF();
    $email = v_str($_POST, 'email');
    $pw = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    [$user, $formError] = auth_attempt($email, $pw, 'admin');   // member credentials are rejected here
    if ($user) {
        auth_login($user);
        redirect(safe_next($next, auth_home_for($user)));
    }
}
$pageTitle = 'Administrator sign in'; $pageScripts = ['auth.js'];
require __DIR__ . '/../includes/header.php';
?>
<main class="container narrow">
  <h1>Administrator sign in</h1>
  <p class="lead">Authorised staff only.</p>
  <?php if ($formError): ?><div class="alert alert-error" role="alert"><?= e($formError) ?></div><?php endif; ?>
  <form class="card" method="post" action="" data-auth-form="login" novalidate>
    <?= csrfField() ?>
    <input type="hidden" name="next" value="<?= e($next ?? '') ?>">
    <?php
    input_field('email', 'Email address', $email, [], ['type' => 'email', 'autocomplete' => 'username', 'maxlength' => 100]);
    input_field('password', 'Password', '', [], ['type' => 'password', 'autocomplete' => 'current-password', 'maxlength' => 64]);
    ?>
    <button class="btn" type="submit">Sign in</button>
  </form>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
