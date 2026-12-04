<?php
/**
 * First installation from the browser: creates the tables, imports the content and creates the first administrator.
 * It asks for the $setup_key written in include/credentials.php and stops working as soon as an administrator exists.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/include/layout.php';
require_once EA_ROOT . '/include/install.php';

$configured = db_configured();
$connection = '';
if ($configured) {
    try {
        db();
    } catch (Throwable $e) {
        $connection = 'The database did not answer: check the values in include/credentials.php.';
    }
}
if ($configured && $connection === '' && db_ready() && admin_count() > 0) {
    redirect('/admin/login/');
}

$key = config('setup_key');
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $configured && $connection === '' && $key !== '') {
    if (!hash_equals($key, post_param('setup_key'))) {
        sleep(2);
        $errors[] = 'The setup key is not the one written in include/credentials.php.';
    } elseif (post_param('password') !== post_param('password2')) {
        $errors[] = 'The two passwords are different.';
    } else {
        try {
            site_install();
            $problem = admin_create(post_param('username'), post_param('password'));
            if ($problem === null) {
                admin_login(post_param('username'), post_param('password'));
                redirect('/admin/?ok=welcome');
            }
            $errors[] = $problem;
        } catch (Throwable $e) {
            $errors[] = 'The installation failed: ' . $e->getMessage();
        }
    }
}

admin_head('Setup', true);
?>
<main class="admin-gate">
    <form method="post" class="admin-gate-card glass" autocomplete="off">
        <a class="brand" href="/"><img src="/images/icon.svg" width="44" height="44" alt=""><span>Emoji <small>setup</small></span></a>
        <h1>Install the site</h1>
<?php if (!$configured): ?>
        <sav-alert variant="warning" heading="Not configured yet">Copy <code>include/credentials-sample.php</code> to <code>include/credentials.php</code> and fill in the database, then reload this page.</sav-alert>
<?php elseif ($connection !== ''): ?>
        <sav-alert variant="danger" heading="No connection"><?= e($connection) ?></sav-alert>
<?php elseif ($key === ''): ?>
        <sav-alert variant="warning" heading="Setup key missing">Write a long random string in <code>$setup_key</code> inside <code>include/credentials.php</code>, then reload this page.</sav-alert>
<?php else: ?>
        <p class="footnote">This creates the tables (<?= e(db_driver()) ?>), imports the release notes and articles of the old site, adds the starter set of events and the candidates for the emoji of the week, and creates your account.</p>
<?php admin_errors($errors); ?>
        <sav-input label="Setup key" name="setup_key" type="password" required help="The value of $setup_key in include/credentials.php"></sav-input>
        <sav-input label="Username" name="username" required autocomplete="username" value="<?= e(post_param('username')) ?>"></sav-input>
        <sav-password label="Password" name="password" required rules min-length="<?= EA_PASSWORD_MIN ?>" min-uppercase="0" min-digits="0" autocomplete="new-password"></sav-password>
        <sav-input label="Password, again" name="password2" type="password" required autocomplete="new-password"></sav-input>
        <sav-button type="submit" block icon="rocket">Install</sav-button>
<?php endif; ?>
    </form>
</main>
</body>
</html>
