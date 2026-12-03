<?php
/** Admin portal: your account. */

declare(strict_types=1);

require_once dirname(__DIR__) . '/include/layout.php';

$admin = admin_require();
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (post_param('new') !== post_param('new2')) {
        $errors[] = 'The two new passwords are different.';
    } else {
        $problem = admin_change_password($admin, post_param('current'), post_param('new'));
        if ($problem === null) {
            redirect('/admin/account/?ok=password');
        }
        $errors[] = $problem;
    }
}
$sessions = db_all('SELECT id, ip, user_agent, created_at, last_seen_at FROM ' . tbl('admin_sessions') . ' WHERE admin_id = ? AND expires_at > ? ORDER BY last_seen_at DESC', [$admin['id'], now_utc()]);

admin_start('Account', 'account', $admin);
admin_title('Account', 'Signed in as <strong>' . e($admin['username']) . '</strong>.');
admin_errors($errors);
?>
<div class="admin-columns">
    <form method="post" class="admin-card glass admin-stack" autocomplete="off">
        <?= csrf_field() ?>
        <h2>Change password</h2>
        <sav-input label="Current password" name="current" type="password" password-toggle required autocomplete="current-password"></sav-input>
        <sav-password label="New password" name="new" required rules min-length="<?= EA_PASSWORD_MIN ?>" min-uppercase="0" min-digits="0" autocomplete="new-password"></sav-password>
        <sav-input label="New password, again" name="new2" type="password" required autocomplete="new-password"></sav-input>
        <p><sav-button type="submit" icon="key-round">Change password</sav-button></p>
        <p class="footnote">Changing it signs out every other session.</p>
    </form>
    <section class="admin-card glass">
        <h2>Open sessions</h2>
        <sav-list appearance="plain">
<?php foreach ($sessions as $session): ?>
            <sav-list-item description="<?= e(mb_substr($session['user_agent'], 0, 90)) ?>"><sav-icon slot="prefix" name="monitor"></sav-icon><?= e($session['ip']) ?> · last seen <?= e(admin_date($session['last_seen_at'])) ?><?= (int)$session['id'] === (int)$admin['session_id'] ? '<sav-badge slot="suffix" variant="success" appearance="soft">This one</sav-badge>' : '' ?></sav-list-item>
<?php endforeach; ?>
        </sav-list>
        <p class="footnote">A session ends after <?= EA_SESSION_IDLE_HOURS ?> hours without use, or <?= EA_SESSION_DAYS ?> days in any case.</p>
    </section>
</div>
<?php admin_end(); ?>
