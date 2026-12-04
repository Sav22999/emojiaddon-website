<?php
/**
 * Emoji add-on website — configuration.
 *
 * Copy this file to `credentials.php` (same folder) and fill it in.
 * `credentials.php` is git-ignored: never commit it.
 */

// Public address of the site, without the trailing slash (used for canonical links, the sitemap and the feed).
$site_url = "https://www.emojiaddon.com";

// "mysql" in production, "sqlite" for local development (no server needed: the file is created by itself).
$db_driver = "mysql";

// MySQL / MariaDB
$localhost_db = "localhost";
$username_db = "";
$password_db = "";
$database_emojiaddon = "";

// SQLite (only when $db_driver is "sqlite")
$sqlite_file = __DIR__ . "/../data/emojiaddon.sqlite";

// Prefix of the tables of this site. Keep it different from the old WordPress one (wp_emoji_).
$tables_prefix = "ea_";

// Asked once by /admin/setup/ to create the tables and the first administrator.
// Choose a long random string; once an administrator exists the setup page stops working.
$setup_key = "";

// Email notifications (new emoji suggestions). They are sent only to the address set in the admin portal.
//   "smtp"  through the SMTP account below (recommended)
//   "mail"  PHP's mail(), when the hosting allows it
//   "log"   written to data/mail.log instead of being sent (local development)
//   "off"   no email at all
$mail_mode = "off";
$smtp_host = "";            // e.g. smtps.aruba.it
$smtp_port = 465;           // 465 = SSL, 587 = STARTTLS
$smtp_username = "";
$smtp_password = "";
$smtp_from = "";            // the address the messages come from
$smtp_from_name = "Emoji add-on";

// "Continue with SavAccount" in the admin portal (optional). Register the site as a confidential service in the panel of
// https://www.savaccount.eu/services with the redirect address <$site_url>/admin/login/savaccount/ (exactly that, with
// the final slash), then copy its client ID and secret here. Empty: no SavAccount button, only username and password.
// Each administrator links their own SavAccount from Admin → Account; SavAccount never creates administrators.
$savaccount_client_id = "";
$savaccount_client_secret = "";     // secret: stays on the server, never in a page
$savaccount_issuer = "https://www.savaccount.eu";
// SavAccount addresses that are administrators: whoever signs in with SavAccount with one of these (verified) addresses
// becomes the administrator with that address, created the first time. Keep them only here: this file is git-ignored.
// Example: ["you@example.com"]. Empty: only the administrators who linked their SavAccount in Admin → Account.
$savaccount_admin_emails = [];
