<?php
/**
 * Shared JejakSarawak page header.
 *
 * Expected to be included after includes/bootstrap.php.
 * Optional page variables:
 *   $pageTitle   string
 *   $pageScripts array of JavaScript filenames inside assets/js/
 */

$pageTitle = isset($pageTitle) && is_string($pageTitle) && $pageTitle !== ''
    ? $pageTitle
    : 'JejakSarawak';

$pageScripts = isset($pageScripts) && is_array($pageScripts)
    ? $pageScripts
    : [];

$currentUser = auth_user();
$flashMessages = flash_get();

$isAdmin = $currentUser !== null
    && isset($currentUser['role'])
    && $currentUser['role'] === 'admin';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Discover and shop products from Sarawak.">
    <title><?= e($pageTitle) ?> | JejakSarawak</title>

    <!-- Authentication/module styles supplied by Member 2. -->
    <link rel="stylesheet" href="<?= e(url('/assets/css/m2-auth.css')) ?>">

    <style>
        .site-header {
            background: #fff;
            border-bottom: 1px solid #e5e7eb;
        }
        .site-header-inner {
            width: min(1100px, calc(100% - 2rem));
            min-height: 68px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
        }
        .site-brand {
            color: #183b32;
            font-size: 1.2rem;
            font-weight: 700;
            text-decoration: none;
        }
        .site-nav {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }
        .site-nav a {
            color: #26332f;
            text-decoration: none;
        }
        .site-nav a:hover {
            text-decoration: underline;
        }
        .site-nav form {
            display: inline;
            margin: 0;
        }
        .site-nav button {
            border: 0;
            padding: 0;
            background: transparent;
            color: #26332f;
            font: inherit;
            cursor: pointer;
        }
        .site-flashes {
            width: min(1100px, calc(100% - 2rem));
            margin: 1rem auto 0;
        }
        .site-flash {
            margin: 0 0 .5rem;
            padding: .75rem 1rem;
            border: 1px solid #d1d5db;
            border-radius: .5rem;
            background: #f9fafb;
        }
        .site-flash--success {
            border-color: #86b99a;
            background: #f0faf3;
        }
        .site-flash--error {
            border-color: #e3a0a0;
            background: #fff5f5;
        }
        .site-footer {
            margin-top: 3rem;
            padding: 1.5rem 1rem;
            border-top: 1px solid #e5e7eb;
            color: #5b665f;
            text-align: center;
            font-size: .9rem;
        }
        @media (max-width: 560px) {
            .site-header-inner {
                align-items: flex-start;
                flex-direction: column;
                padding: 1rem 0;
            }
            .site-nav {
                gap: .75rem;
            }
        }
    </style>
</head>
<body>
<header class="site-header">
    <div class="site-header-inner">
        <a class="site-brand" href="<?= e(url('/index.php')) ?>">JejakSarawak</a>

        <nav class="site-nav" aria-label="Main navigation">
            <a href="<?= e(url('/index.php')) ?>">Home</a>

            <?php if ($currentUser === null): ?>
                <a href="<?= e(url('/auth/login.php')) ?>">Sign in</a>
                <a href="<?= e(url('/auth/register.php')) ?>">Create account</a>
            <?php else: ?>
                <?php if ($isAdmin): ?>
                    <a href="<?= e(url('/admin/members.php')) ?>">Admin</a>
                <?php else: ?>
                    <a href="<?= e(url('/auth/profile.php')) ?>">My profile</a>
                <?php endif; ?>

                <form method="post" action="<?= e(url('/auth/logout.php')) ?>">
                    <?= csrfField() ?>
                    <button type="submit">Sign out</button>
                </form>
            <?php endif; ?>
        </nav>
    </div>
</header>

<?php if ($flashMessages !== []): ?>
    <div class="site-flashes" aria-live="polite">
        <?php foreach ($flashMessages as $message): ?>
            <?php
            $flashType = $message['type'] === 'success' ? 'success' : 'error';
            ?>
            <div class="site-flash site-flash--<?= e($flashType) ?>">
                <?= e($message['message']) ?>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
