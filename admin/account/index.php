<?php
/** Admin portal: your account. */

declare(strict_types=1);

require_once dirname(__DIR__) . '/include/layout.php';
require_once EA_ROOT . '/admin/include/savaccount.php';

$admin = admin_require();
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = post_param('action');
    if ($action === 'savaccount_unlink') {
        if (savaccount_ready()) {
            savaccount_unlink((int)$admin['id']);
        }
        redirect('/admin/account/?ok=unlinked');
    }
    if ($action === 'savaccount_install') {
        // a site installed before SavAccount: the two columns of the link (the setup page stops once an admin exists)
        if (savaccount_enabled()) {
            db_install();
        }
        redirect('/admin/account/?ok=created');
    }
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
$savaccount = savaccount_ready() ? db_row('SELECT savaccount_sub, savaccount_email FROM ' . tbl('admins') . ' WHERE id = ?', [$admin['id']]) : null;
$savaccountMessage = savaccount_message();

admin_start('Account', 'account', $admin);
admin_title('Account', 'Signed in as <strong>' . e($admin['username']) . '</strong>.');
admin_errors($errors);
?>
<?php if ($savaccountMessage !== ''): ?>
<sav-alert variant="danger" heading="SavAccount"><?= e($savaccountMessage) ?></sav-alert>
<?php endif; ?>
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
<?php if (savaccount_enabled()): ?>
    <section class="admin-card glass" id="savaccount">
        <h2>SavAccount</h2>
<?php if (!savaccount_ready()): ?>
        <sav-alert variant="warning" heading="One more step">Signing in with SavAccount keeps the linked account in two new columns of the administrators' table. Create them now: nothing else changes.</sav-alert>
        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="savaccount_install">
            <sav-button type="submit" icon="database">Create the columns</sav-button>
        </form>
<?php elseif (!empty($savaccount['savaccount_sub'])): ?>
        <p><sav-badge variant="success" appearance="soft">Linked</sav-badge> You can sign in with the SavAccount<?= !empty($savaccount['savaccount_email']) ? ' <strong>' . e($savaccount['savaccount_email']) . '</strong>' : '' ?>.</p>
        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="savaccount_unlink">
            <sav-button type="submit" appearance="outline" variant="danger" icon="unlink">Unlink SavAccount</sav-button>
        </form>
        <p class="footnote">Your username and password keep working either way.</p>
<?php else: ?>
        <p>Link your SavAccount to sign in with it instead of typing your password. Only the account you link signs you in: never another one with the same email address.</p>
        <form method="post" action="<?= e(EA_SAVACCOUNT_PATH) ?>" class="admin-stack" autocomplete="off">
            <?= csrf_field() ?>
            <input type="hidden" name="intent" value="link">
            <sav-input label="Current password" name="password" type="password" password-toggle required autocomplete="current-password"></sav-input>
            <?= savaccount_button() ?>
        </form>
<?php endif; ?>
    </section>
<?php endif; ?>
</div>
<?php admin_end(); ?>
