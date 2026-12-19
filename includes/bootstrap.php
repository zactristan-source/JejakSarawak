<?php
declare(strict_types=1);
/** Single include for every page: config, error handling, PDO, session, CSRF, validation, auth. */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/error.php';          // M7: logging on, display off, generic 500 page
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/validation.php';
require_once __DIR__ . '/form_helpers.php';
require_once __DIR__ . '/auth.php';

send_security_headers();
app_session_start();
