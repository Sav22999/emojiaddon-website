<?php
/** Admin portal: sign in. */

declare(strict_types=1);

require_once dirname(__DIR__) . '/include/layout.php';
require_once EA_ROOT . '/admin/include/savaccount.php';

if (!db_ready() || admin_count() === 0) {
    redirect('/admin/setup/');
}
if (admin_current()) {
    redirect('/admin/');
}

$error = savaccount_message();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $result = admin_login(post_param('username'), post_param('password'));
    if ($result === null) {
        redirect('/admin/');
    }
    $error = $result === 'locked' ? 'Too many attempts. Wait a quarter of an hour and try again.' : 'Wrong username or password.';
}
$savaccount = savaccount_ready();

admin_head('Sign in', true);
?>
<main class="admin-gate">
    <form method="post" class="admin-gate-card glass" autocomplete="on">
        <a class="brand" href="/"><img src="/images/icon.svg" width="44" height="44" alt=""><span>Emoji <small>admin</small></span></a>
        <h1>Sign in</h1>
<?php if ($error !== ''): ?>
        <sav-alert variant="danger"><?= e($error) ?></sav-alert>
<?php endif; ?>
        <sav-input label="Username" name="username" autocomplete="username" required autofocus value="<?= e(post_param('username')) ?>"></sav-input>
        <sav-input label="Password" name="password" type="password" password-toggle autocomplete="current-password" required></sav-input>
        <sav-button type="submit" block icon="log-in">Sign in</sav-button>
<?php if ($savaccount): ?>
        <p class="admin-or">or</p>
        <?= savaccount_button('savaccount-start') ?>
<?php endif; ?>
    </form>
<?php if ($savaccount): ?>
    <form method="post" action="<?= e(EA_SAVACCOUNT_PATH) ?>" id="savaccount-start" hidden>
        <input type="hidden" name="intent" value="login">
    </form>
<?php endif; ?>
</main>
</body>
</html>
