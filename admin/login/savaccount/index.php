<?php
/**
 * Admin portal: "Continue with SavAccount" (see admin/include/savaccount.php).
 *
 *   POST intent=login            from the sign-in page: off to SavAccount
 *   POST intent=link             from Admin → Account (signed in, with the password again): off to SavAccount to link it
 *   GET  ?code=…&state=…&iss=…   SavAccount comes back here (or with ?error=…): this is the redirect address registered
 *                                in SavAccount, <site_url>/admin/login/savaccount/
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/include/layout.php';
require_once EA_ROOT . '/admin/include/savaccount.php';

if (!db_ready() || admin_count() === 0) {
    redirect('/admin/setup/');
}
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $link = post_param('intent') === 'link';
    $back = $link ? '/admin/account/' : '/admin/login/';
    $admin = null;
    if ($link) {
        $admin = admin_require(); // signed in, and the CSRF token of the session
        if (!savaccount_ready()) {
            redirect($back . '?savaccount=off');
        }
        // a new way to sign in to this account: its password first, as for changing it
        if (too_many_attempts('login', 8, 15)) {
            redirect($back . '?savaccount=locked');
        }
        if (!admin_password_ok($admin, post_param('password'))) {
            record_attempt('login');
            redirect($back . '?savaccount=password');
        }
    } else {
        if (!admin_same_origin()) {
            http_response_code(403);
            header('Content-Type: text/plain; charset=utf-8');
            exit('This form expired. Go back, reload the page and try again.');
        }
        if (admin_current()) {
            redirect('/admin/');
        }
        if (!savaccount_ready()) {
            redirect($back . '?savaccount=off');
        }
    }
    if (too_many_attempts('savaccount_go', 30, 15)) {
        redirect($back . '?savaccount=locked');
    }
    record_attempt('savaccount_go');
    $url = savaccount_start($link ? 'link' : 'login', $admin);
    if ($url === null) {
        redirect($back . '?savaccount=failed');
    }
    header('Referrer-Policy: no-referrer');
    redirect($url, 303);
}

// ---------- back from SavAccount

if (!isset($_GET['state']) && !isset($_GET['code']) && !isset($_GET['error'])) {
    redirect('/admin/login/');
}
$flow = savaccount_take_flow(); // whatever happens next, it cannot be used again
$link = ($flow['intent'] ?? '') === 'link';

/** Back to the sign-in page, or to the account page (through a page of this site: it needs the cookie of the session). */
$finish = function (string $result) use ($link): never {
    if ($link) {
        savaccount_continue('/admin/account/?' . ($result === 'linked' ? 'ok=linked' : 'savaccount=' . $result));
    }
    redirect('/admin/login/?savaccount=' . $result);
};
/** A failed answer: counted, and the reason written in the log (never a code, a token or the secret). */
$refuse = function (string $result, string $reason) use ($finish): never {
    record_attempt('savaccount');
    if ($reason !== '') {
        error_log('Emoji admin, SavAccount: ' . $reason);
    }
    $finish($result);
};

if (too_many_attempts('savaccount', 10, 15)) {
    $finish('locked');
}
if (!savaccount_ready()) {
    $finish('off');
}
$state = $_GET['state'] ?? '';
if (!$flow || !is_string($state) || !hash_equals($flow['state'], $state)) {
    $refuse('expired', '');
}
// the answer must come from the issuer this sign-in went to (RFC 9207)
$discovery = savaccount_discovery();
$iss = $_GET['iss'] ?? null;
if (!$discovery || ($iss !== null && $iss !== savaccount_issuer()) || ($iss === null && $discovery['iss_parameter'])) {
    $refuse('failed', 'the answer does not come from the issuer');
}
$error = $_GET['error'] ?? null;
if ($error !== null) {
    if ($error === 'access_denied') {
        $finish('cancelled');
    }
    $refuse('failed', 'SavAccount answered ' . (is_string($error) ? preg_replace('/[^a-z_]/', '', substr($error, 0, 40)) : 'an error'));
}
$code = $_GET['code'] ?? '';
if (!is_string($code) || !preg_match('/^[\x21-\x7e]{1,512}$/', $code)) {
    $refuse('failed', 'no valid code in the answer');
}
$who = savaccount_identity($flow, $code);
if (is_string($who)) {
    $refuse('failed', $who);
}

if ($link) {
    // the cookie of the portal stays behind on SavAccount's redirect: the session that started the link must still be open
    if (!savaccount_session_alive($flow)) {
        $finish('expired');
    }
    if (!savaccount_link((int)$flow['admin_id'], $who['sub'], $who['email'])) {
        $finish('taken');
    }
    $finish('linked');
}

// linked before, or one of the addresses of the private list of administrators (credentials.php); anyone else learns
// nothing about the administrators
$admin = savaccount_admin($who['sub']) ?? savaccount_admin_by_email($who);
if (!$admin) {
    $refuse('unknown', '');
}
if ($who['email'] !== '' && $who['email'] !== (string)$admin['savaccount_email']) {
    db_run('UPDATE ' . tbl('admins') . ' SET savaccount_email = ? WHERE id = ?', [$who['email'], $admin['id']]);
}
admin_session_start($admin);
savaccount_continue('/admin/');
