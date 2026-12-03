<?php
/** Admin portal: the settings of the site (see include/settings.php for the list). */

declare(strict_types=1);

require_once dirname(__DIR__) . '/include/layout.php';

$admin = admin_require();
$schema = settings_schema();
$groups = settings_groups();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = [];
    foreach ($schema as $name => $definition) {
        if (isset($_POST[$name]) && is_string($_POST[$name])) {
            $input[$name] = $_POST[$name];
        }
    }
    settings_save($input);
    redirect('/admin/settings/?ok=saved' . (preg_match('/^[a-z]+$/', post_param('tab')) ? '#' . post_param('tab') : ''));
}

$values = settings_all(true);
admin_start('Settings', 'settings', $admin);
admin_title('Settings', 'What the site shows without touching the code.');
?>
<form method="post" class="admin-settings" data-settings-form>
    <?= csrf_field() ?>
    <input type="hidden" name="tab" value="" data-settings-tab>
    <sav-tabs appearance="pills" data-settings-tabs>
<?php foreach ($groups as $group => [$label, $icon, $lead]): ?>
        <sav-tab label="<?= e($label) ?>" name="<?= e($group) ?>" icon="<?= e($icon) ?>">
            <section class="admin-card glass">
                <p class="footnote"><?= e($lead) ?></p>
<?php if ($group === 'newsletter'): ?>
                <sav-alert variant="<?= $values['newsletter_slug'] !== '' ? 'success' : 'neutral' ?>" heading="<?= $values['newsletter_slug'] !== '' ? 'Connected' : 'How to connect SavNewsletters' ?>">
                    In SavNewsletters create the group, set its SMTP account, then open <strong>Share</strong>: the slug is the word inside <code>data-savnewsletters="…"</code>. Write it below and the form appears on <a href="/newsletter/" target="_blank">/newsletter/</a>.
                </sav-alert>
<?php elseif ($group === 'suggestions'): ?>
                <sav-alert variant="<?= mail_ready() ? 'success' : 'warning' ?>" heading="<?= mail_ready() ? 'Email is configured (' . e(mail_config()['mode']) . ')' : 'Email is not configured' ?>">
                    <?= mail_ready() ? 'Messages go only to the address below.' : 'Set <code>$mail_mode</code> and the SMTP account in <code>include/credentials.php</code>. Until then suggestions arrive in the portal only.' ?>
                </sav-alert>
<?php endif; ?>
                <div class="admin-fields">
<?php foreach ($schema as $name => [$default, $inGroup, $type, $fieldLabel, $help]): if ($inGroup !== $group) continue; $value = $values[$name]; ?>
<?php if ($type === 'bool'): ?>
                    <div class="admin-field admin-field--wide">
                        <input type="hidden" name="<?= e($name) ?>" value="0">
                        <sav-switch name="<?= e($name) ?>" value="1"<?= $value === '1' ? ' checked' : '' ?><?= $help !== '' ? ' help="' . e($help) . '"' : '' ?>><?= e($fieldLabel) ?></sav-switch>
                    </div>
<?php elseif (str_starts_with($type, 'select:')): ?>
                    <sav-select class="admin-field" label="<?= e($fieldLabel) ?>" name="<?= e($name) ?>" value="<?= e($value) ?>"<?= $help !== '' ? ' help="' . e($help) . '"' : '' ?>>
<?php foreach (explode('|', substr($type, 7)) as $option): ?>
                        <option value="<?= e($option) ?>"><?= e(ucfirst($option)) ?></option>
<?php endforeach; ?>
                    </sav-select>
<?php else: ?>
                    <sav-input class="admin-field<?= in_array($type, ['url'], true) || $name === 'announcement_text' ? ' admin-field--wide' : '' ?>" label="<?= e($fieldLabel) ?>" name="<?= e($name) ?>" value="<?= e($value) ?>"
                        type="<?= $type === 'url' ? 'url' : ($type === 'email' ? 'email' : 'text') ?>"<?= $default !== '' ? ' placeholder="' . e($default) . '"' : '' ?><?= $help !== '' ? ' help="' . e($help) . '"' : '' ?>></sav-input>
<?php endif; ?>
<?php endforeach; ?>
                </div>
            </section>
        </sav-tab>
<?php endforeach; ?>
    </sav-tabs>
    <p class="admin-savebar"><sav-button type="submit" icon="save">Save the settings</sav-button></p>
</form>
<?php admin_end(); ?>
