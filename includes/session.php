<?php

declare(strict_types=1);

/**
 * Start the shared application session.
 */
function app_session_start(): void
{
    if (session_status() === PHP_SESSION_DISABLED) {
        throw new RuntimeException('PHP sessions are disabled.');
    }

    if (session_status() === PHP_SESSION_NONE) {

        // Strengthen PHP session handling.
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.use_trans_sid', '0');

        // Shared session cookie name.
        session_name('JEJAKSID');

        // Preserve M7's existing cookie security settings.
        $isHttps = (
            isset($_SERVER['HTTPS']) &&
            $_SERVER['HTTPS'] !== '' &&
            strtolower((string) $_SERVER['HTTPS']) !== 'off'
        ) || ((int) ($_SERVER['SERVER_PORT'] ?? 0) === 443);

        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        if (!session_start()) {
            throw new RuntimeException('Unable to start the session.');
        }
    }

    if (!isset($_SESSION) || !is_array($_SESSION)) {
        $_SESSION = [];
    }

    // Enforce idle and absolute timeouts for authenticated users.
    if (isset($_SESSION['uid'])) {

        $now = time();

        $loginTime = $_SESSION['login_time'] ?? null;
        $lastActivity = $_SESSION['last_activity'] ?? null;

        $idleTimeout = max(
            1,
            defined('SESSION_IDLE_TIMEOUT')
                ? (int) SESSION_IDLE_TIMEOUT
                : 1800
        );

        $absoluteTimeout = max(
            1,
            defined('SESSION_ABSOLUTE_TIMEOUT')
                ? (int) SESSION_ABSOLUTE_TIMEOUT
                : 28800
        );

        $expired = (
            !is_int($loginTime) ||
            !is_int($lastActivity) ||
            ($now - $lastActivity) >= $idleTimeout ||
            ($now - $loginTime) >= $absoluteTimeout
        );

        if ($expired) {

            session_reset_anonymous();

            flash_set(
                'error',
                'Your session has expired. Please sign in again.'
            );

            return;
        }

        $_SESSION['last_activity'] = $now;
    }
}


/**
 * Remove authenticated session data and regenerate the session ID.
 */
function session_reset_anonymous(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        throw new LogicException(
            'Start the session with app_session_start() before resetting it.'
        );
    }

    $_SESSION = [];

    if (!headers_sent() && !session_regenerate_id(true)) {
        error_log(
            'Unable to regenerate the session ID while resetting the session.'
        );
    }
}


/**
 * Store a temporary notification.
 */
function flash_set(string $type, string $message): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        app_session_start();
    }

    if (!in_array($type, ['success', 'error'], true)) {
        $type = 'error';
    }

    if (!isset($_SESSION['flash']) || !is_array($_SESSION['flash'])) {
        $_SESSION['flash'] = [];
    }

    $_SESSION['flash'][] = [
        'type' => $type,
        'message' => $message,
    ];
}


/**
 * Retrieve and remove temporary notifications.
 */
function flash_get(): array
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        app_session_start();
    }

    $messages = $_SESSION['flash'] ?? [];

    unset($_SESSION['flash']);

    if (!is_array($messages)) {
        return [];
    }

    $validMessages = [];

    foreach ($messages as $message) {

        if (
            is_array($message) &&
            isset($message['type'], $message['message']) &&
            is_string($message['type']) &&
            is_string($message['message'])
        ) {
            $validMessages[] = $message;
        }
    }

    return $validMessages;
}