<?php
declare(strict_types=1);

/** HTML-escape for output (XSS defence). Use on EVERY value echoed into HTML. */
function e(?string $v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Build an application URL from a path that starts with "/". */
function url(string $path): string
{
    return APP_BASE . $path;
}

function redirect(string $location): never
{
    header('Location: ' . $location);
    exit;
}

/** Login URL that returns the visitor to $next afterwards (used by cart/checkout redirects). */
function login_url(?string $next = null): string
{
    return url('/auth/login.php') . ($next ? '?next=' . rawurlencode($next) : '');
}

/**
 * Open-redirect protection: only same-site absolute paths under APP_BASE are accepted.
 */
function safe_next(?string $next, string $fallback): string
{
    if ($next === null || $next === '' || $next[0] !== '/') {
        return $fallback;
    }

    if (
        str_starts_with($next, '//') ||
        str_contains($next, '\\') ||
        preg_match('/[\x00-\x1F\x7F]/', $next)
    ) {
        return $fallback;
    }

    // Accept application-relative paths and add APP_BASE.
    if (APP_BASE !== '') {
        if (str_starts_with($next, APP_BASE . '/')) {
            return $next;
        }

        return APP_BASE . $next;
    }

    return $next;
}

function send_security_headers(): void
{
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), camera=(), microphone=()');
    if (APP_ENV === 'production') {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
}

/** Authenticated pages must never be stored by browsers/proxies. */
function no_cache(): void
{
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
}
