<?php
/** Admin portal: sign in. */

declare(strict_types=1);

require_once dirname(__DIR__) . '/include/layout.php';

if (!db_ready() || admin_count() === 0) {
    redirect('/admin/setup/');
}
if (admin_current()) {
    redirect('/admin/');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $result = admin_login(post_param('username'), post_param('password'));
    if ($result === null) {
        redirect('/admin/');
    }
    $error = $result === 'locked' ? 'Too many attempts. Wait a quarter of an hour and try again.' : 'Wrong username or password.';
}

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
    </form>
</main>
</body>
</html>
