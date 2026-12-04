<?php
/**
 * Emoji add-on website — bootstrap. Every page includes this file first.
 */

declare(strict_types=1);

if (defined('EA_ROOT')) {
    return;
}

define('EA_ROOT', dirname(__DIR__));
define('EA_VERSION', '1.0.0');

// SavComponents: one place to change the version (the integrity hashes come from https://www.savcomponents.com/llms.txt)
define('SAV_VERSION', '1.3.6');
define('SAV_BASE', 'https://www.savcomponents.com/v/' . SAV_VERSION . '/');
define('SAV_CSS_SRI', 'sha384-8YgXYVn/7gS2ipG/sepzjJiZ0wtwjfIej2T3DP54CDIZGQrPlALDcn8/UShJ4Ep7');
define('SAV_JS_SRI', 'sha384-2IZt/Kzl99ZKKdWmaO2LcBvMGse3UAPW0FjqJKgDGoaRB8PGWFEGqX+/z+FAeTUe');

mb_internal_encoding('UTF-8');
date_default_timezone_set('UTC');

// Configuration (git-ignored). Without it the site still shows its static pages with the default settings.
$site_url = 'https://www.emojiaddon.com';
$db_driver = '';
$localhost_db = $username_db = $password_db = $database_emojiaddon = '';
$sqlite_file = EA_ROOT . '/data/emojiaddon.sqlite';
$tables_prefix = 'ea_';
$setup_key = '';
$mail_mode = 'off';
$smtp_host = $smtp_username = $smtp_password = $smtp_from = '';
$smtp_port = 465;
$smtp_from_name = 'Emoji add-on';
$savaccount_client_id = $savaccount_client_secret = '';
$savaccount_issuer = 'https://www.savaccount.eu';
$savaccount_admin_emails = [];
// (tests can point EA_CREDENTIALS to another file, for example to try the site on a throwaway database)
$credentials = getenv('EA_CREDENTIALS') ?: EA_ROOT . '/include/credentials.php';
if (is_file($credentials)) {
    require $credentials;
}
unset($credentials);
// a local address in a credentials.php copied to the server would put localhost in the canonical links, the sitemap and
// the Open Graph tags: when the visitor is not on a local host, the public address is used instead
$localHost = '#^https?://(localhost|127\.0\.0\.1|\[::1\]|[^/]+\.(localhost|test))(:\d+)?(/|$)#i';
$requestHost = strtolower(preg_replace('/:\d+$/', '', (string)($_SERVER['HTTP_HOST'] ?? '')));
if (preg_match($localHost, (string)$site_url) && $requestHost !== ''
    && !preg_match('/^(localhost|127\.0\.0\.1|\[::1\]|.+\.localhost|.+\.test)$/', $requestHost)) {
    $site_url = 'https://www.emojiaddon.com';
}
unset($localHost, $requestHost);
$GLOBALS['ea_config'] = [
    'site_url' => rtrim((string)$site_url, '/'),
    'db_driver' => (string)$db_driver,
    'db_host' => (string)$localhost_db,
    'db_user' => (string)$username_db,
    'db_pass' => (string)$password_db,
    'db_name' => (string)$database_emojiaddon,
    'sqlite_file' => (string)$sqlite_file,
    'prefix' => preg_replace('/[^a-z0-9_]/i', '', (string)$tables_prefix),
    'setup_key' => (string)$setup_key,
    'mail_mode' => (string)$mail_mode,
    'smtp_host' => (string)$smtp_host,
    'smtp_port' => (string)(int)$smtp_port,
    'smtp_user' => (string)$smtp_username,
    'smtp_pass' => (string)$smtp_password,
    'smtp_from' => (string)$smtp_from,
    'smtp_from_name' => (string)$smtp_from_name,
    'savaccount_client_id' => trim((string)$savaccount_client_id),
    'savaccount_client_secret' => trim((string)$savaccount_client_secret),
    'savaccount_issuer' => rtrim(trim((string)$savaccount_issuer), '/'),
    // the SavAccount addresses that are administrators (private: only in credentials.php)
    'savaccount_admin_emails' => array_values(array_filter(array_map(static fn($e) => mb_strtolower(trim((string)$e)),
        is_array($savaccount_admin_emails) ? $savaccount_admin_emails : [(string)$savaccount_admin_emails]))),
];
unset($site_url, $db_driver, $localhost_db, $username_db, $password_db, $database_emojiaddon, $sqlite_file, $tables_prefix, $setup_key,
    $mail_mode, $smtp_host, $smtp_port, $smtp_username, $smtp_password, $smtp_from, $smtp_from_name,
    $savaccount_client_id, $savaccount_client_secret, $savaccount_issuer, $savaccount_admin_emails);

require EA_ROOT . '/include/functions.php';
require EA_ROOT . '/include/db.php';
require EA_ROOT . '/include/settings.php';
require EA_ROOT . '/include/sanitizer.php';
require EA_ROOT . '/include/posts.php';
require EA_ROOT . '/include/i18n.php';
require EA_ROOT . '/include/twemoji.php';
require EA_ROOT . '/include/maintenance.php';
