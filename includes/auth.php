<?php
declare(strict_types=1);
/**
 * Authentication, authorisation and account-status enforcement (M2).
 * M7's shared middleware calls the same functions: auth_user(), require_login(), require_admin().
 */
const AUTH_DUMMY_HASH = '$argon2id$v=19$m=65536,t=4,p=1$cVR0akk0bGdsWFNjU3JPTQ$0KdRh7hwIqPEWuTt+a5C2du6LLBVVf+IelfuCsYpGMA';

function auth_hash_password(string $plain): string
{
    // Argon2id when compiled in (XAMPP/PHP 8.4 normally is); otherwise bcrypt cost 12.
    $algo = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
    return password_hash($plain, $algo, $algo === PASSWORD_BCRYPT ? ['cost' => 12] : []);
}

/**
 * Current user, re-read from the database on EVERY request so that:
 *  - BR05: a suspended member loses an already-open session immediately;
 *  - a role/status change by an administrator takes effect at once.
 */
function auth_user(bool $refresh = false): ?array
{
    static $cache = false;
    if ($refresh) $cache = false;
    if ($cache !== false) return $cache;

    app_session_start();
    $id = $_SESSION['uid'] ?? null;
    if (!is_int($id)) return $cache = null;

    $st = db()->prepare(
        'SELECT user_id, full_name, email, phone, address, postcode, city, state, role, status
           FROM users WHERE user_id = ?'
    );
    $st->execute([$id]);
    $u = $st->fetch();

    if (!$u || $u['status'] !== 'active') {
        $suspended = $u && $u['status'] === 'suspended';
        session_reset_anonymous();
        flash_set('error', $suspended
            ? 'Your account has been suspended. Please contact support.'
            : 'Please sign in again.');
        return $cache = null;
    }
    return $cache = $u;
}

/** Convenience accessors. Role/status/name are NOT stored in the session: they always come from the database. */
function auth_user_id(): ?int
{
    $u = auth_user();
    return $u ? (int) $u['user_id'] : null;
}

function auth_is_admin(): bool
{
    $u = auth_user();
    return $u !== null && $u['role'] === 'admin';
}

function auth_home_for(array $user): string
{
    return $user['role'] === 'admin' ? url(ADMIN_HOME) : url('/index.php');
}

function auth_forbidden(): never
{
    http_response_code(403);
    $pageTitle = 'Access denied';
    require __DIR__ . '/header.php';
    echo '<main class="container narrow"><h1>Access denied</h1>'
       . '<p>You do not have permission to view this page.</p>'
       . '<p><a href="' . e(url('/index.php')) . '">Back to the shop</a></p></main>';
    require __DIR__ . '/footer.php';
    exit;
}

function require_login(): array
{
    $u = auth_user();
    if ($u === null) {
        redirect(login_url($_SERVER['REQUEST_URI'] ?? null));
    }
    return $u;
}

/** Server-side role check. Hiding a link is NOT access control; this is. */
function require_admin(): array
{
    $u = auth_user();
    if ($u === null) {
        redirect(url('/admin/login.php') . '?next=' . rawurlencode($_SERVER['REQUEST_URI'] ?? ''));
    }
    if ($u['role'] !== 'admin') {
        auth_forbidden();
    }
    return $u;
}

/** For M4 checkout / any purchase action (BR05). Returns the active, signed-in user. */
function require_active_member(): array
{
    return require_login();   // auth_user() already rejects suspended accounts
}

/* ---------- login throttling (per session; see report for limitation) ---------- */

function auth_throttle_remaining(): int
{
    $until = (int) ($_SESSION['login_lock_until'] ?? 0);
    return max(0, $until - time());
}

function auth_record_failure(): void
{
    $_SESSION['login_failures'] = (int) ($_SESSION['login_failures'] ?? 0) + 1;
    if ($_SESSION['login_failures'] >= LOGIN_MAX_FAILURES) {
        $_SESSION['login_lock_until'] = time() + LOGIN_LOCK_SECONDS;
        $_SESSION['login_failures'] = 0;
    }
}

/**
 * Verify credentials. Returns [user|null, errorMessage|null].
 * $requiredRole = 'admin' for the administrator login page.
 * Generic message for unknown e-mail / wrong password / wrong role (no account enumeration);
 * the suspended message is only revealed AFTER the correct password was supplied.
 */
function auth_attempt(string $email, string $password, ?string $requiredRole = null): array
{
    if (($wait = auth_throttle_remaining()) > 0) {
        return [null, "Too many failed attempts. Please wait {$wait} seconds and try again."];
    }
    $generic = 'Invalid email or password.';
    $email = mb_strtolower(trim($email), 'UTF-8');

    $u = null;
    if ($email !== '' && v_len($email) <= 100) {
        $st = db()->prepare('SELECT * FROM users WHERE email = ?');
        $st->execute([$email]);
        $u = $st->fetch() ?: null;
    }
    // Always run one password_verify so unknown e-mails take about as long as known ones.
    $ok = password_verify($password, $u['password_hash'] ?? AUTH_DUMMY_HASH);

    if (!$u || !$ok || ($requiredRole !== null && $u['role'] !== $requiredRole)) {
        auth_record_failure();
        return [null, $generic];
    }
    if ($u['status'] !== 'active') {                       // BR05
        return [null, 'This account has been suspended. Please contact support.'];
    }
    unset($_SESSION['login_failures'], $_SESSION['login_lock_until']);

    $algo = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
    if (password_needs_rehash($u['password_hash'], $algo)) {
        db()->prepare('UPDATE users SET password_hash = ? WHERE user_id = ?')
            ->execute([auth_hash_password($password), $u['user_id']]);
    }
    return [$u, null];
}

/** Establish the authenticated session (call only after auth_attempt succeeded). */
function auth_login(array $user): void
{
    $guestSid = session_id();                 // guest cart is keyed by this ID: capture BEFORE regenerating
    session_regenerate_id(true);              // session-fixation defence
    $_SESSION = [
        'uid'           => (int) $user['user_id'],
        'login_time'    => time(),
        'last_activity' => time(),
    ];                                        // also discards the old CSRF token
    auth_user(true);
    if ($user['role'] === 'member') {
        auth_merge_guest_cart($guestSid, (int) $user['user_id']);
    }
}

function auth_logout(): void
{
    session_reset_anonymous();
    auth_user(true);
}

/* ---------- guest -> member cart migration (coordinated with M3) ---------- */

function auth_merge_guest_cart(string $guestSid, int $userId): void
{
    try {
        $m3 = __DIR__ . '/../cart/cart_functions.php';     // agreed contract with M3
        if (is_file($m3)) require_once $m3;
        if (function_exists('cart_merge_guest_into_member')) {
            cart_merge_guest_into_member($guestSid, $userId);
            return;
        }
        auth_merge_guest_cart_fallback($guestSid, $userId);
    } catch (Throwable $e) {
        error_log('Guest cart merge failed: ' . $e);        // a cart problem must never block login
    }
}

/** Fallback used until M3's function exists. Quantity is capped at min(stock, 10) (BR02). */
function auth_merge_guest_cart_fallback(string $guestSid, int $userId): void
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $g = $pdo->prepare('SELECT cart_id FROM carts WHERE session_id = ? FOR UPDATE');
        $g->execute([$guestSid]);
        $guestCart = $g->fetchColumn();
        if (!$guestCart) { $pdo->commit(); return; }

        $m = $pdo->prepare('SELECT cart_id FROM carts WHERE user_id = ? FOR UPDATE');
        $m->execute([$userId]);
        $memberCart = $m->fetchColumn();

        if (!$memberCart) {                                  // simply adopt the guest cart
            $pdo->prepare('UPDATE carts SET user_id = ?, session_id = NULL WHERE cart_id = ?')
                ->execute([$userId, $guestCart]);
        } else {
            $items = $pdo->prepare(
                'SELECT ci.product_id, ci.quantity, p.stock_quantity, p.is_available
                   FROM cart_items ci JOIN products p ON p.product_id = ci.product_id
                  WHERE ci.cart_id = ?'
            );
            $items->execute([$guestCart]);
            $upsert = $pdo->prepare(
                'INSERT INTO cart_items (cart_id, product_id, quantity) VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE quantity = LEAST(quantity + VALUES(quantity), ?)'
            );
            foreach ($items->fetchAll() as $it) {
                $cap = min(10, (int) $it['stock_quantity']);
                if (!$it['is_available'] || $cap < 1) continue;
                $upsert->execute([$memberCart, $it['product_id'], min((int) $it['quantity'], $cap), $cap]);
            }
            $pdo->prepare('DELETE FROM carts WHERE cart_id = ?')->execute([$guestCart]); // items cascade
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}
