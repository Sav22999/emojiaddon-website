<?php
/**
 * Admin portal: accounts and sessions.
 * A session is a random token in a cookie (only its hash is stored), tied to a CSRF token that every form sends back.
 */

declare(strict_types=1);

const EA_SESSION_COOKIE = 'ea_admin';
const EA_SESSION_DAYS = 14;        // a session ends after this long, whatever happens
const EA_SESSION_IDLE_HOURS = 24;  // or after this long without using the portal
const EA_PASSWORD_MIN = 10;

function admin_count(): int
{
    return (int)db_value('SELECT COUNT(*) FROM ' . tbl('admins'));
}

/** Creates an administrator. Returns null, or what is wrong. */
function admin_create(string $username, string $password): ?string
{
    $username = strtolower(trim($username));
    if (!preg_match('/^[a-z0-9._-]{3,40}$/', $username)) {
        return 'The username can have 3 to 40 letters, numbers, dots, dashes and underscores.';
    }
    if (mb_strlen($password) < EA_PASSWORD_MIN) {
        return 'The password needs at least ' . EA_PASSWORD_MIN . ' characters.';
    }
    if ((int)db_value('SELECT COUNT(*) FROM ' . tbl('admins') . ' WHERE username = ?', [$username])) {
        return 'This username already exists.';
    }
    db_run('INSERT INTO ' . tbl('admins') . ' (username, password_hash, created_at) VALUES (?, ?, ?)', [$username, password_hash($password, PASSWORD_DEFAULT), now_utc()]);
    return null;
}

/** Signs in. Returns null when it worked, otherwise 'invalid' or 'locked'. */
function admin_login(string $username, string $password): ?string
{
    if (too_many_attempts('login', 8, 15)) {
        return 'locked';
    }
    $admin = db_row('SELECT * FROM ' . tbl('admins') . ' WHERE username = ?', [strtolower(trim($username))]);
    // a wrong username takes as long as a wrong password
    $hash = $admin['password_hash'] ?? '$2y$10$usesomesillystringforsaltedhashthatneverwillmatchanythi';
    if (!password_verify($password, $hash) || !$admin) {
        record_attempt('login');
        return 'invalid';
    }
    if (password_needs_rehash($admin['password_hash'], PASSWORD_DEFAULT)) {
        db_run('UPDATE ' . tbl('admins') . ' SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $admin['id']]);
    }
    admin_session_start($admin);
    return null;
}

/**
 * Opens a new session for an administrator whose identity has been checked (password, or SavAccount): always a new
 * random token, never one the browser brought along.
 */
function admin_session_start(array $admin): void
{
    $token = bin2hex(random_bytes(32));
    $expires = time() + EA_SESSION_DAYS * 86400;
    db_run('DELETE FROM ' . tbl('admin_sessions') . ' WHERE expires_at < ?', [now_utc()]);
    db_run('INSERT INTO ' . tbl('admin_sessions') . ' (admin_id, token_hash, csrf, ip, user_agent, created_at, last_seen_at, expires_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)', [
        $admin['id'], hash('sha256', $token), bin2hex(random_bytes(32)), client_ip(), mb_substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
        now_utc(), now_utc(), gmdate('Y-m-d H:i:s', $expires),
    ]);
    db_run('UPDATE ' . tbl('admins') . ' SET last_login_at = ? WHERE id = ?', [now_utc(), $admin['id']]);
    admin_cookie($token, $expires);
}

function admin_cookie(string $value, int $expires): void
{
    setcookie(EA_SESSION_COOKIE, $value, ['expires' => $expires, 'path' => '/admin/', 'secure' => is_https(), 'httponly' => true, 'samesite' => 'Strict']);
}

/** The signed-in administrator with the session ('session_id', 'csrf'), or null. */
function admin_current(): ?array
{
    static $current = false;
    if ($current !== false) {
        return $current;
    }
    $current = null;
    $token = $_COOKIE[EA_SESSION_COOKIE] ?? '';
    if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/', $token) || !db_ready()) {
        return null;
    }
    $row = db_row('SELECT s.id AS session_id, s.csrf, s.last_seen_at, s.expires_at, a.id, a.username FROM ' . tbl('admin_sessions') . ' s JOIN ' . tbl('admins') . ' a ON a.id = s.admin_id WHERE s.token_hash = ?', [hash('sha256', $token)]);
    if (!$row) {
        return null;
    }
    $idle = time() - (int)strtotime($row['last_seen_at'] . ' UTC');
    if ($row['expires_at'] < now_utc() || $idle > EA_SESSION_IDLE_HOURS * 3600) {
        db_run('DELETE FROM ' . tbl('admin_sessions') . ' WHERE id = ?', [$row['session_id']]);
        return null;
    }
    if ($idle > 300) {
        db_run('UPDATE ' . tbl('admin_sessions') . ' SET last_seen_at = ? WHERE id = ?', [now_utc(), $row['session_id']]);
    }
    return $current = $row;
}

/** For every page of the portal: the administrator, or a trip to the sign-in page. */
function admin_require(): array
{
    if (!db_ready()) {
        redirect('/admin/setup/');
    }
    $admin = admin_current();
    if (!$admin) {
        if (admin_count() === 0) {
            redirect('/admin/setup/');
        }
        redirect('/admin/login/');
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check($admin);
    }
    return $admin;
}

function admin_logout(): void
{
    $admin = admin_current();
    if ($admin) {
        db_run('DELETE FROM ' . tbl('admin_sessions') . ' WHERE id = ?', [$admin['session_id']]);
    }
    admin_cookie('', time() - 3600);
}

function csrf_field(): string
{
    $admin = admin_current();
    return '<input type="hidden" name="_csrf" value="' . e($admin['csrf'] ?? '') . '">';
}

/** Every POST must come from a page of the portal: same site and the token of the session. */
function csrf_check(array $admin): void
{
    $sent = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!is_string($sent) || !hash_equals($admin['csrf'], $sent) || !admin_same_origin()) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=utf-8');
        exit('This form expired. Go back, reload the page and try again.');
    }
}

/** False when the browser says the request comes from a page of another site. */
function admin_same_origin(): bool
{
    $origin = (string)($_SERVER['HTTP_ORIGIN'] ?? '');
    $host = (string)($_SERVER['HTTP_HOST'] ?? '');
    return $origin === '' || parse_url($origin, PHP_URL_HOST) . (parse_url($origin, PHP_URL_PORT) ? ':' . parse_url($origin, PHP_URL_PORT) : '') === $host;
}

/** The password of the signed-in administrator, asked again before sensitive changes. */
function admin_password_ok(array $admin, string $password): bool
{
    $hash = (string)db_value('SELECT password_hash FROM ' . tbl('admins') . ' WHERE id = ?', [$admin['id']]);
    return password_verify($password, $hash);
}

/** Changes the password and signs out every other session. Returns null, or what is wrong. */
function admin_change_password(array $admin, string $current, string $new): ?string
{
    if (!admin_password_ok($admin, $current)) {
        return 'The current password is not right.';
    }
    if (mb_strlen($new) < EA_PASSWORD_MIN) {
        return 'The new password needs at least ' . EA_PASSWORD_MIN . ' characters.';
    }
    db_run('UPDATE ' . tbl('admins') . ' SET password_hash = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $admin['id']]);
    db_run('DELETE FROM ' . tbl('admin_sessions') . ' WHERE admin_id = ? AND id <> ?', [$admin['id'], $admin['session_id']]);
    return null;
}
