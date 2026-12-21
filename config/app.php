<?php
declare(strict_types=1);
/**
 * Non-secret application settings (M2). DB credentials stay in M7's config/database.local.php.
 * Per-machine overrides go in config/app.local.php (git-ignored by *.local.php).
 */
$env  = 'production';          // safe default
$base = '';                    // URL prefix, e.g. '/JejakSarawak' under XAMPP htdocs
$local = __DIR__ . '/app.local.php';
if (is_file($local)) {
    $c = require $local;
    $env  = $c['env'] ?? $env;
    $base = $c['app_base'] ?? $base;
}
define('APP_ENV', $env);
define('APP_BASE', rtrim($base, '/'));
define('ADMIN_HOME', '/orders/admin/analytics.php');   // change to the M6 dashboard when ready
define('SESSION_IDLE_TIMEOUT', 1800);          // 30 minutes of inactivity
define('SESSION_ABSOLUTE_TIMEOUT', 28800);     // 8 hours maximum
define('LOGIN_MAX_FAILURES', 5);
define('LOGIN_LOCK_SECONDS', 60);
error_reporting(E_ALL);
