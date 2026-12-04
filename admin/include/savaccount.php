<?php
/**
 * Admin portal: "Continue with SavAccount" (https://www.savaccount.eu, an OpenID Connect provider).
 *
 * Code flow with PKCE (S256) for a confidential service: the code is exchanged here, with the secret, and the secret
 * never reaches a page. The random values of one sign-in (state, nonce, PKCE verifier) wait in a PHP session that lives
 * only at /admin/login/savaccount/ and works once. The ID token is checked in full: RS256 signature with the keys of
 * SavAccount (kept in the settings table for an hour), issuer, audience, authorized party, times and nonce.
 *
 * An administrator is recognised only by the identifier SavAccount gives this site (sub, a different one for every
 * service): never by the email address, which is kept only to show which SavAccount is linked. SavAccount never creates
 * administrators: each one links their own from Admin → Account, after typing their password again.
 *
 * The session cookie of the portal is SameSite=Strict, so the browser leaves it out when SavAccount sends the visitor
 * back here: the pages that need it are reached through savaccount_continue(), a page of this site that moves on by itself.
 */

declare(strict_types=1);

const EA_SAVACCOUNT_PATH = '/admin/login/savaccount/'; // the redirect address registered in SavAccount: <site_url> + this
const EA_SAVACCOUNT_SCOPE = 'openid email';            // the identifier, and the address shown in Admin → Account
const EA_SAVACCOUNT_COOKIE = 'ea_savaccount';
const EA_SAVACCOUNT_MINUTES = 10;                      // time to sign in on SavAccount
const EA_SAVACCOUNT_LEEWAY = 60;                       // seconds of difference allowed between the clocks
const EA_SAVACCOUNT_MAX_BYTES = 262144;                // longest answer read from SavAccount

/** Messages of ?savaccount=… on the sign-in page and on the account page. */
const EA_SAVACCOUNT_ERRORS = [
    'cancelled' => 'The sign-in on SavAccount was cancelled.',
    'expired' => 'That sign-in with SavAccount expired, or it was started in another browser. Try again.',
    'failed' => 'SavAccount could not confirm the sign-in. Try again in a moment.',
    'unknown' => 'This SavAccount is not linked to any administrator. Sign in with your username and password, then link it from Account.',
    'taken' => 'This SavAccount is already linked to another administrator.',
    'password' => 'The current password is not right.',
    'locked' => 'Too many attempts. Wait a quarter of an hour and try again.',
    'off' => 'Signing in with SavAccount is not available.',
];

/** Configured in include/credentials.php, and the server can make the requests and check the signatures. */
function savaccount_enabled(): bool
{
    return savaccount_origin() !== '' && function_exists('curl_init') && function_exists('openssl_verify');
}

/** Enabled, and the database has the columns of the link (a site installed before this feature gets them from Admin → Account). */
function savaccount_ready(): bool
{
    static $ready = null;
    if ($ready !== null) {
        return $ready;
    }
    if (!savaccount_enabled() || !db_ready()) {
        return $ready = false;
    }
    try {
        db()->query('SELECT savaccount_sub, savaccount_email FROM ' . tbl('admins') . ' LIMIT 1');
        $ready = true;
    } catch (Throwable $e) {
        $ready = false;
    }
    return $ready;
}

function savaccount_issuer(): string
{
    return config('savaccount_issuer');
}

/**
 * Exactly the address registered in SavAccount: on the site the person is using. $site_url decides, unless it names
 * another host (a configuration left from development, e.g. localhost on the live site): then the address of this
 * request, so SavAccount sends the person back where they started. SavAccount accepts only the registered addresses,
 * so a forged Host cannot send anyone elsewhere.
 */
function savaccount_redirect_uri(): string
{
    $configured = site_url(EA_SAVACCOUNT_PATH);
    $host = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
    if ($host === '' || !preg_match('/^[a-z0-9.-]+(:\d{1,5})?$/', $host)) {
        return $configured;
    }
    $configuredHost = strtolower((string)parse_url($configured, PHP_URL_HOST)) . (parse_url($configured, PHP_URL_PORT) ? ':' . parse_url($configured, PHP_URL_PORT) : '');
    if ($configuredHost === $host) {
        return $configured;
    }
    return (is_https() ? 'https' : 'http') . '://' . $host . EA_SAVACCOUNT_PATH;
}

/** The ?savaccount=… message to show, or ''. */
function savaccount_message(): string
{
    $code = $_GET['savaccount'] ?? '';
    return is_string($code) ? (EA_SAVACCOUNT_ERRORS[$code] ?? '') : '';
}

/** The official "Continue with SavAccount" picture in a submit button. $form: id of the form it sends, when it is outside it. */
function savaccount_button(string $form = ''): string
{
    return '<button type="submit" class="savaccount-button"' . ($form !== '' ? ' form="' . e($form) . '"' : '') . '>'
        . '<img src="' . e(asset('/images/savaccount/continue-en-brand.svg')) . '" width="280" height="54" alt="Continue with SavAccount"></button>';
}

/* ---------- Encoding ---------- */

function savaccount_b64u(string $bytes): string
{
    return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
}

/** Base64url without padding, strictly: null for anything else. */
function savaccount_b64u_decode(string $text): ?string
{
    if (!preg_match('/^[A-Za-z0-9_-]*$/', $text) || strlen($text) % 4 === 1) {
        return null;
    }
    $bytes = base64_decode(strtr($text, '-_', '+/'), true);
    return $bytes === false ? null : $bytes;
}

/* ---------- Requests to SavAccount ---------- */

/**
 * A GET (or a POST of $form, with the client authentication) to an address of the issuer: short timeouts, no redirects,
 * at most EA_SAVACCOUNT_MAX_BYTES. Returns [HTTP status (0 when the server did not answer), body].
 */
function savaccount_http(string $url, ?array $form = null): array
{
    $origin = savaccount_origin();
    if ($origin === '' || !str_starts_with($url, $origin . '/')) {
        return [0, ''];
    }
    $body = '';
    $headers = ['Accept: application/json'];
    $curl = curl_init($url);
    $options = [
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT => 8,
        CURLOPT_PROTOCOLS => str_starts_with($origin, 'https://') ? CURLPROTO_HTTPS : CURLPROTO_HTTP,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_USERAGENT => 'Emoji add-on website (+' . config('site_url') . ')',
        CURLOPT_WRITEFUNCTION => function ($curl, string $chunk) use (&$body): int {
            if (strlen($body) + strlen($chunk) > EA_SAVACCOUNT_MAX_BYTES) {
                return 0; // too long: the transfer stops
            }
            $body .= $chunk;
            return strlen($chunk);
        },
    ];
    if ($form !== null) {
        // client_secret_basic: both parts form-encoded before base64 (RFC 6749, 2.3.1)
        $headers[] = 'Content-Type: application/x-www-form-urlencoded';
        $headers[] = 'Authorization: Basic ' . base64_encode(urlencode(config('savaccount_client_id')) . ':' . urlencode(config('savaccount_client_secret')));
        $options[CURLOPT_POST] = true;
        $options[CURLOPT_POSTFIELDS] = http_build_query($form, '', '&');
    }
    $options[CURLOPT_HTTPHEADER] = $headers;
    curl_setopt_array($curl, $options);
    $ok = curl_exec($curl);
    $status = (int)curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    return [$ok === true ? $status : 0, $ok === true ? $body : ''];
}

/** A JSON object fetched from SavAccount, or null. */
function savaccount_get_json(string $url): ?array
{
    [$status, $body] = savaccount_http($url);
    $data = $status === 200 ? json_decode($body, true) : null;
    return is_array($data) ? $data : null;
}

/** A copy kept in the settings table (the settings page ignores names it does not know), with its time. */
function savaccount_cache_get(string $name): ?array
{
    try {
        $data = json_decode((string)db_value('SELECT value FROM ' . tbl('settings') . ' WHERE name = ?', [$name]), true);
    } catch (Throwable $e) {
        return null;
    }
    return is_array($data) && ($data['issuer'] ?? '') === savaccount_issuer() && is_int($data['at'] ?? null) && is_array($data['data'] ?? null) ? $data : null;
}

function savaccount_cache_put(string $name, array $data): void
{
    $value = json_encode(['issuer' => savaccount_issuer(), 'at' => time(), 'data' => $data], JSON_UNESCAPED_SLASHES);
    try {
        if ((int)db_value('SELECT COUNT(*) FROM ' . tbl('settings') . ' WHERE name = ?', [$name])) {
            db_run('UPDATE ' . tbl('settings') . ' SET value = ?, updated_at = ? WHERE name = ?', [$value, now_utc(), $name]);
        } else {
            db_run('INSERT INTO ' . tbl('settings') . ' (name, value, updated_at) VALUES (?, ?, ?)', [$name, $value, now_utc()]);
        }
    } catch (Throwable $e) {
        // not kept: fetched again next time
    }
}

/**
 * The addresses of SavAccount from its discovery document (kept a day): ['authorization_endpoint', 'token_endpoint',
 * 'jwks_uri', 'iss_parameter'], all on the issuer's own origin. Null when SavAccount cannot be reached and nothing is kept.
 */
function savaccount_discovery(): ?array
{
    $cached = savaccount_cache_get('savaccount_discovery');
    if ($cached && $cached['at'] > time() - 86400) {
        return $cached['data'];
    }
    $doc = savaccount_get_json(savaccount_issuer() . '/.well-known/openid-configuration');
    $origin = savaccount_origin() . '/';
    $found = null;
    if ($doc && ($doc['issuer'] ?? '') === savaccount_issuer()) {
        $found = ['iss_parameter' => ($doc['authorization_response_iss_parameter_supported'] ?? false) === true];
        foreach (['authorization_endpoint', 'token_endpoint', 'jwks_uri'] as $key) {
            $url = $doc[$key] ?? '';
            if (!is_string($url) || !str_starts_with($url, $origin) || preg_match('/[\s#]/', $url)) {
                $found = null;
                break;
            }
            $found[$key] = $url;
        }
        if ($found && !in_array('S256', (array)($doc['code_challenge_methods_supported'] ?? ['S256']), true)) {
            $found = null;
        }
    }
    if ($found) {
        savaccount_cache_put('savaccount_discovery', $found);
        return $found;
    }
    error_log('Emoji admin, SavAccount: the discovery document could not be read or is not valid');
    return $cached['data'] ?? null; // an older copy is better than nothing
}

/** The signing keys of SavAccount (kept an hour). $fresh: a key is missing, ask again unless the copy is a minute old. */
function savaccount_jwks(array $discovery, bool $fresh = false): ?array
{
    $cached = savaccount_cache_get('savaccount_jwks');
    if ($cached && $cached['at'] > time() - ($fresh ? 60 : 3600)) {
        return $cached['data'];
    }
    $jwks = savaccount_get_json($discovery['jwks_uri']);
    if ($jwks && is_array($jwks['keys'] ?? null)) {
        savaccount_cache_put('savaccount_jwks', $jwks);
        return $jwks;
    }
    error_log('Emoji admin, SavAccount: the signing keys could not be read');
    return $cached['data'] ?? null;
}

/* ---------- ID tokens ---------- */

/** PEM of an RSA public key of a JWKS (n and e), or null. Keys shorter than 2048 bits are refused. */
function savaccount_jwk_pem(array $jwk): ?string
{
    $n = is_string($jwk['n'] ?? null) ? savaccount_b64u_decode($jwk['n']) : null;
    $e = is_string($jwk['e'] ?? null) ? savaccount_b64u_decode($jwk['e']) : null;
    if ($n === null || $e === null || strlen(ltrim($n, "\0")) < 256 || ltrim($e, "\0") === '' || strlen($e) > 8) {
        return null;
    }
    // DER of SubjectPublicKeyInfo: SEQUENCE { SEQUENCE { rsaEncryption, NULL }, BIT STRING { SEQUENCE { n, e } } }
    $length = function (int $bytes): string {
        if ($bytes < 128) {
            return chr($bytes);
        }
        $packed = ltrim(pack('N', $bytes), "\0");
        return chr(0x80 | strlen($packed)) . $packed;
    };
    $integer = function (string $value) use ($length): string {
        $value = ltrim($value, "\0");
        if ($value === '' || ord($value[0]) > 0x7f) {
            $value = "\0" . $value;
        }
        return "\x02" . $length(strlen($value)) . $value;
    };
    $key = $integer($n) . $integer($e);
    $key = "\x30" . $length(strlen($key)) . $key;
    $bits = "\x03" . $length(strlen($key) + 1) . "\0" . $key;
    $algorithm = "\x30\x0d\x06\x09\x2a\x86\x48\x86\xf7\x0d\x01\x01\x01\x05\x00";
    $info = "\x30" . $length(strlen($algorithm . $bits)) . $algorithm . $bits;
    return "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($info), 64, "\n") . "-----END PUBLIC KEY-----\n";
}

/**
 * Checks an ID token (OpenID Connect Core 3.1.3.7). Returns its claims, or the name of the first check that failed
 * (format, alg, kid, signature, iss, aud, azp, exp, iat, nbf, nonce, sub, at_hash): words safe to write in a log.
 * 'kid' means no key of $jwks fits: the keys may have changed, ask for them again.
 */
function savaccount_verify_id_token(string $jwt, array $jwks, string $issuer, string $clientId, string $nonce, string $accessToken = '', ?int $now = null): array|string
{
    $now ??= time();
    $parts = explode('.', $jwt);
    if (strlen($jwt) > 16384 || count($parts) !== 3) {
        return 'format';
    }
    $header = json_decode((string)savaccount_b64u_decode($parts[0]), true);
    $claims = json_decode((string)savaccount_b64u_decode($parts[1]), true);
    $signature = savaccount_b64u_decode($parts[2]);
    if (!is_array($header) || !is_array($claims) || $signature === null || $signature === '') {
        return 'format';
    }
    // only RS256, as SavAccount signs: never "none" nor a shared-secret algorithm
    if (($header['alg'] ?? '') !== 'RS256' || isset($header['crit'])) {
        return 'alg';
    }
    $keys = array_values(array_filter((array)($jwks['keys'] ?? []), fn($k) => is_array($k) && ($k['kty'] ?? '') === 'RSA'
        && ($k['use'] ?? 'sig') === 'sig' && ($k['alg'] ?? 'RS256') === 'RS256'));
    $kid = $header['kid'] ?? null;
    if (is_string($kid)) {
        $keys = array_values(array_filter($keys, fn($k) => ($k['kid'] ?? null) === $kid));
    }
    if (count($keys) !== 1) {
        return 'kid';
    }
    $pem = savaccount_jwk_pem($keys[0]);
    if ($pem === null || openssl_verify($parts[0] . '.' . $parts[1], $signature, $pem, OPENSSL_ALGO_SHA256) !== 1) {
        return 'signature';
    }
    if (($claims['iss'] ?? null) !== $issuer) {
        return 'iss';
    }
    $audience = $claims['aud'] ?? null;
    $audience = is_string($audience) ? [$audience] : (is_array($audience) ? $audience : []);
    if (!in_array($clientId, $audience, true)) {
        return 'aud';
    }
    if ((count($audience) > 1 || isset($claims['azp'])) && ($claims['azp'] ?? null) !== $clientId) {
        return 'azp';
    }
    foreach (['exp', 'iat'] as $time) {
        if (!is_int($claims[$time] ?? null) && !is_float($claims[$time] ?? null)) {
            return $time;
        }
    }
    if ($claims['exp'] <= $now - EA_SAVACCOUNT_LEEWAY) {
        return 'exp';
    }
    // made just now by the token endpoint: not in the future, not older than a quarter of an hour
    if ($claims['iat'] > $now + EA_SAVACCOUNT_LEEWAY || $claims['iat'] < $now - 900 - EA_SAVACCOUNT_LEEWAY) {
        return 'iat';
    }
    if (isset($claims['nbf']) && ((!is_int($claims['nbf']) && !is_float($claims['nbf'])) || $claims['nbf'] > $now + EA_SAVACCOUNT_LEEWAY)) {
        return 'nbf';
    }
    if ($nonce === '' || !is_string($claims['nonce'] ?? null) || !hash_equals($nonce, $claims['nonce'])) {
        return 'nonce';
    }
    // at most 255 ASCII characters (OpenID Connect Core 2)
    if (!is_string($claims['sub'] ?? null) || !preg_match('/^[\x21-\x7e]{1,255}$/', $claims['sub'])) {
        return 'sub';
    }
    if ($accessToken !== '' && isset($claims['at_hash'])
        && (!is_string($claims['at_hash']) || !hash_equals(savaccount_b64u(substr(hash('sha256', $accessToken, true), 0, 16)), $claims['at_hash']))) {
        return 'at_hash';
    }
    return $claims;
}

/* ---------- The way to SavAccount and back ---------- */

/** The PHP session of one sign-in: its own cookie, only for /admin/login/savaccount/, sent back by the redirect of SavAccount (Lax). */
function savaccount_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');
    session_name(EA_SAVACCOUNT_COOKIE);
    session_set_cookie_params(['lifetime' => 0, 'path' => EA_SAVACCOUNT_PATH, 'secure' => is_https(), 'httponly' => true, 'samesite' => 'Lax']);
    session_cache_limiter(''); // the pages send their own Cache-Control
    session_start();
}

/**
 * Starts a sign-in ('login') or the link of a SavAccount to the signed-in $admin ('link'). Returns the address of
 * SavAccount to send the browser to, or null when SavAccount cannot be reached.
 */
function savaccount_start(string $intent, ?array $admin): ?string
{
    $discovery = savaccount_discovery();
    if (!$discovery) {
        return null;
    }
    $flow = [
        'intent' => $intent === 'link' ? 'link' : 'login',
        'state' => savaccount_b64u(random_bytes(32)),
        'nonce' => savaccount_b64u(random_bytes(32)),
        'verifier' => savaccount_b64u(random_bytes(48)),
        'admin_id' => $admin ? (int)$admin['id'] : 0,
        'session_id' => $admin ? (int)$admin['session_id'] : 0,
        'at' => time(),
    ];
    savaccount_session();
    session_regenerate_id(true); // a new session for every sign-in
    $_SESSION['savaccount'] = $flow;
    session_write_close();
    $endpoint = $discovery['authorization_endpoint'];
    return $endpoint . (str_contains($endpoint, '?') ? '&' : '?') . http_build_query([
        'response_type' => 'code',
        'client_id' => config('savaccount_client_id'),
        'redirect_uri' => savaccount_redirect_uri(),
        'scope' => EA_SAVACCOUNT_SCOPE,
        'state' => $flow['state'],
        'nonce' => $flow['nonce'],
        'code_challenge' => savaccount_b64u(hash('sha256', $flow['verifier'], true)),
        'code_challenge_method' => 'S256',
        'ui_locales' => 'en',
    ], '', '&', PHP_QUERY_RFC3986);
}

/** The sign-in this browser started, taken out of its session (it works once), or null when there is none or it is too old. */
function savaccount_take_flow(): ?array
{
    $id = $_COOKIE[EA_SAVACCOUNT_COOKIE] ?? '';
    if (!is_string($id) || $id === '') {
        return null;
    }
    savaccount_session();
    $flow = $_SESSION['savaccount'] ?? null;
    $_SESSION = [];
    session_destroy();
    setcookie(EA_SAVACCOUNT_COOKIE, '', ['expires' => time() - 3600, 'path' => EA_SAVACCOUNT_PATH, 'secure' => is_https(), 'httponly' => true, 'samesite' => 'Lax']);
    if (!is_array($flow) || !is_int($flow['at'] ?? null) || $flow['at'] < time() - EA_SAVACCOUNT_MINUTES * 60) {
        return null;
    }
    foreach (['state', 'nonce', 'verifier'] as $key) {
        if (!is_string($flow[$key] ?? null) || $flow[$key] === '') {
            return null;
        }
    }
    return $flow;
}

/**
 * Exchanges the code for the tokens and checks the ID token. Returns ['sub' => …, 'email' => … or ''], or the reason
 * it failed (no secrets in it: it is written in the log).
 */
function savaccount_identity(array $flow, string $code): array|string
{
    $discovery = savaccount_discovery();
    if (!$discovery) {
        return 'discovery';
    }
    [$status, $body] = savaccount_http($discovery['token_endpoint'], [
        'grant_type' => 'authorization_code',
        'code' => $code,
        'redirect_uri' => savaccount_redirect_uri(),
        'code_verifier' => $flow['verifier'],
    ]);
    $tokens = json_decode($body, true);
    if ($status !== 200 || !is_array($tokens) || !is_string($tokens['id_token'] ?? null)) {
        $error = is_array($tokens) && is_string($tokens['error'] ?? null) ? preg_replace('/[^a-z_]/', '', substr($tokens['error'], 0, 40)) : '';
        return trim('token endpoint ' . $status . ' ' . $error);
    }
    if (strcasecmp((string)($tokens['token_type'] ?? ''), 'Bearer') !== 0) {
        return 'token_type';
    }
    $accessToken = is_string($tokens['access_token'] ?? null) ? $tokens['access_token'] : '';
    $jwks = savaccount_jwks($discovery);
    if (!$jwks) {
        return 'jwks';
    }
    $claims = savaccount_verify_id_token($tokens['id_token'], $jwks, savaccount_issuer(), config('savaccount_client_id'), $flow['nonce'], $accessToken);
    if ($claims === 'kid') {
        // SavAccount may have a new signing key
        $jwks = savaccount_jwks($discovery, true);
        $claims = $jwks ? savaccount_verify_id_token($tokens['id_token'], $jwks, savaccount_issuer(), config('savaccount_client_id'), $flow['nonce'], $accessToken) : 'jwks';
    }
    if (is_string($claims)) {
        return 'ID token: ' . $claims;
    }
    $email = is_string($claims['email'] ?? null) ? mb_strtolower(trim($claims['email'])) : '';
    if (mb_strlen($email) > 255 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $email = '';
    }
    // SavAccount verifies every address; an explicit "false" is still refused for the list of administrators
    $verified = $email !== '' && ($claims['email_verified'] ?? true) !== false;
    return ['sub' => $claims['sub'], 'email' => $email, 'verified' => $verified];
}

/* ---------- Administrators ---------- */

/**
 * The administrator for a SavAccount address of the private list (config savaccount_admin_emails): the one already
 * holding that address, or a new one (username from the address, a random password nobody knows: SavAccount only).
 * Null when the address is not in the list or not verified.
 */
function savaccount_admin_by_email(array $who): ?array
{
    $list = (array)($GLOBALS['ea_config']['savaccount_admin_emails'] ?? []);     // a list: config() returns text
    if (empty($who['verified']) || $who['email'] === '' || !in_array($who['email'], $list, true)) {
        return null;
    }
    $admin = db_row('SELECT * FROM ' . tbl('admins') . ' WHERE savaccount_email = ? AND savaccount_sub IS NULL', [$who['email']]);
    if (!$admin) {
        $base = substr(preg_replace('/[^a-z0-9._-]+/', '', strtolower(strstr($who['email'], '@', true))) ?: 'admin', 0, 32);
        $base = strlen($base) < 3 ? 'admin-' . $base : $base;
        $username = $base;
        for ($n = 2; (int)db_value('SELECT COUNT(*) FROM ' . tbl('admins') . ' WHERE username = ?', [$username]); $n++) {
            $username = $base . '-' . $n;
        }
        if (admin_create($username, bin2hex(random_bytes(24))) !== null) {
            return null;
        }
        $admin = db_row('SELECT * FROM ' . tbl('admins') . ' WHERE username = ?', [$username]);
    }
    if (!$admin || !savaccount_link((int)$admin['id'], $who['sub'], $who['email'])) {
        return null;
    }
    return savaccount_admin($who['sub']);
}

/** The administrator linked to this identifier, or null. */
function savaccount_admin(string $sub): ?array
{
    $admin = db_row('SELECT * FROM ' . tbl('admins') . ' WHERE savaccount_sub = ?', [$sub]);
    return $admin && hash_equals((string)$admin['savaccount_sub'], $sub) ? $admin : null;
}

/** True when the session of the portal that started a link is still open (its cookie does not come back from SavAccount). */
function savaccount_session_alive(array $flow): bool
{
    $row = db_row('SELECT admin_id, last_seen_at, expires_at FROM ' . tbl('admin_sessions') . ' WHERE id = ?', [(int)$flow['session_id']]);
    if (!$row || (int)$row['admin_id'] !== (int)$flow['admin_id'] || (int)$flow['admin_id'] === 0) {
        return false;
    }
    $idle = time() - (int)strtotime($row['last_seen_at'] . ' UTC');
    return $row['expires_at'] > now_utc() && $idle <= EA_SESSION_IDLE_HOURS * 3600;
}

/** Links a SavAccount to an administrator. False when it is already linked to another one. */
function savaccount_link(int $adminId, string $sub, string $email): bool
{
    $other = savaccount_admin($sub);
    if ($other && (int)$other['id'] !== $adminId) {
        return false;
    }
    try {
        db_run('UPDATE ' . tbl('admins') . ' SET savaccount_sub = ?, savaccount_email = ? WHERE id = ?', [$sub, $email !== '' ? $email : null, $adminId]);
    } catch (Throwable $e) {
        return false; // linked to another administrator in the meantime (unique index)
    }
    return true;
}

function savaccount_unlink(int $adminId): void
{
    db_run('UPDATE ' . tbl('admins') . ' SET savaccount_sub = NULL, savaccount_email = NULL WHERE id = ?', [$adminId]);
}

/**
 * A page of this site that goes on at once to $path. The browser starts that visit from here, so it carries the
 * portal's SameSite=Strict cookie, which it leaves out of every redirect that began on SavAccount.
 */
function savaccount_continue(string $path): never
{
    header('Referrer-Policy: no-referrer');
    admin_head('Signing in', true, $path);
    ?>
<main class="admin-gate">
    <div class="admin-gate-card glass">
        <a class="brand" href="/"><img src="/images/icon.svg" width="44" height="44" alt=""><span>Emoji <small>admin</small></span></a>
        <p>One moment…</p>
        <sav-button href="<?= e($path) ?>" block icon="arrow-right">Continue</sav-button>
    </div>
</main>
</body>
</html>
<?php
    exit;
}
