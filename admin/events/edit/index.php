<?php
/** Admin portal: create or edit an event. */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/include/layout.php';

$admin = admin_require();
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$row = $id ? db_row('SELECT * FROM ' . tbl('events') . ' WHERE id = ?', [$id]) : null;
if ($id && !$row) {
    redirect('/admin/events/');
}
$event = $row ? event_prepare($row) : null;

$form = [
    'slug' => $event['slug'] ?? '', 'icon' => $event['icon'] ?? '', 'emojis' => $event['emojis'] ?? '',
    'rule' => $event['rule'] ?? 'fixed:01-01', 'lead_days' => $event['lead_days'] ?? 7, 'duration_days' => $event['duration_days'] ?? 1,
    'enabled' => $event ? (int)$event['enabled'] : 1, 'home' => $event ? (int)$event['home'] : 1,
];
foreach (array_keys(EA_LANGS) as $lang) {
    $form['title_' . $lang] = $event['titles_list'][$lang] ?? '';
    $form['intro_' . $lang] = $event['intros_list'][$lang] ?? '';
}

$errors = [];
$unknown = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (array_keys($form) as $name) {
        $form[$name] = post_param($name);
    }
    // the day is typed in separate fields and stored as one rule
    $form['rule'] = match (post_param('rule_type')) {
        'easter' => 'easter:' . (int)post_param('easter_offset'),
        'weekday' => 'weekday:' . (int)post_param('weekday_month') . ':' . (int)post_param('weekday_day') . ':' . (int)post_param('weekday_nth'),
        'date' => 'date:' . post_param('date_value'),
        default => sprintf('fixed:%02d-%02d', (int)post_param('fixed_month'), (int)post_param('fixed_day')),
    };
    $form['enabled'] = post_param('enabled') === '1' ? 1 : 0;
    $form['home'] = post_param('home') === '1' ? 1 : 0;
    try {
        [$savedId, $errors, $unknown] = event_save($form, $id ?: null);
        if (!$errors && !$unknown) {
            redirect('/admin/events/edit/?id=' . (int)$savedId . '&ok=' . ($id ? 'saved' : 'created'));
        }
        if (!$errors) {
            $id = (int)$savedId;
            [$kept] = emoji_filter_known(emoji_split($form['emojis']));
            $form['emojis'] = implode(' ', $kept);
        }
    } catch (Throwable $e) {
        $errors[] = 'The database refused the event: ' . $e->getMessage();
    }
}

[$ruleType, $ruleValue] = array_pad(explode(':', (string)$form['rule'], 2), 2, '');
$parts = explode(':', $ruleValue);
$fixed = $ruleType === 'fixed' ? array_map('intval', explode('-', $ruleValue)) : [1, 1];
$months = ['', 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
$monthOptions = static function (int $selected) use ($months): string {
    $html = '';
    for ($m = 1; $m <= 12; $m++) {
        $html .= '<option value="' . $m . '">' . $months[$m] . '</option>';
    }
    return $html;
};

admin_start($event ? 'Edit event' : 'New event', 'events', $admin);
admin_title($event ? 'Edit event' : 'New event', '',
    '<sav-button appearance="ghost" variant="neutral" href="/admin/events/" icon="arrow-left">All events</sav-button>'
    . ($event ? '<sav-button appearance="outline" variant="neutral" href="/emojis/events/' . e($event['slug']) . '/" target="_blank" icon="external-link">View</sav-button>' : ''));
admin_errors($errors);
if ($unknown && !$errors): ?>
<sav-alert variant="warning" heading="Saved, but some emojis were left out">The add-on does not have these, so they cannot be shown: <span class="emoji"><?= e(implode(' ', $unknown)) ?></span></sav-alert>
<?php endif; ?>
<form method="post" class="admin-form">
    <?= csrf_field() ?>
    <div class="admin-form-main">
        <section class="admin-card glass">
<?php foreach (EA_LANGS as $lang => $langName): $suffix = i18n_multilingual() ? ' (' . $langName . ')' : ''; ?>
            <sav-input label="Name<?= e($suffix) ?>" name="title_<?= e($lang) ?>" value="<?= e((string)$form['title_' . $lang]) ?>"<?= $lang === 'en' ? ' required' : '' ?> maxlength="120"></sav-input>
            <sav-textarea label="Short description<?= e($suffix) ?>" name="intro_<?= e($lang) ?>" rows="2" maxlength="300" counter value="<?= e((string)$form['intro_' . $lang]) ?>"></sav-textarea>
<?php endforeach; ?>
            <sav-textarea label="Emojis" name="emojis" rows="3" required value="<?= e((string)$form['emojis']) ?>" help="Separated by spaces. Only the emojis the add-on has are kept — copy them from the “All emojis” page." class="emoji-field"></sav-textarea>
            <div class="admin-row">
                <sav-input label="Icon" name="icon" value="<?= e((string)$form['icon']) ?>" help="One emoji for the banner. Empty: the first of the list." class="emoji-field"></sav-input>
                <sav-input label="Address" name="slug" value="<?= e((string)$form['slug']) ?>" help="/emojis/events/…/ Empty: made from the name."></sav-input>
            </div>
        </section>

        <section class="admin-card glass" data-rule>
            <h2>When</h2>
            <sav-radio-group appearance="buttons" name="rule_type" value="<?= e(in_array($ruleType, ['fixed', 'easter', 'weekday', 'date'], true) ? $ruleType : 'fixed') ?>" label="The day of the event" data-rule-type>
                <sav-radio value="fixed">Every year</sav-radio>
                <sav-radio value="easter">From Easter</sav-radio>
                <sav-radio value="weekday">Weekday</sav-radio>
                <sav-radio value="date">Exact date</sav-radio>
            </sav-radio-group>
            <div class="admin-row" data-rule-fields="fixed">
                <sav-number-input label="Day" name="fixed_day" min="1" max="31" value="<?= (int)($fixed[1] ?? 1) ?>"></sav-number-input>
                <sav-select label="Month" name="fixed_month" value="<?= (int)($fixed[0] ?? 1) ?>"><?= $monthOptions(1) ?></sav-select>
            </div>
            <div class="admin-row" data-rule-fields="easter">
                <sav-number-input label="Days from Easter Sunday" name="easter_offset" min="-120" max="120" value="<?= $ruleType === 'easter' ? (int)$ruleValue : 0 ?>" help="0 is Easter, -47 is Shrove Tuesday, 1 is Easter Monday, 49 is Pentecost."></sav-number-input>
            </div>
            <div class="admin-row" data-rule-fields="weekday">
                <sav-select label="Which" name="weekday_nth" value="<?= $ruleType === 'weekday' ? (int)($parts[2] ?? 1) : 1 ?>">
                    <option value="1">First</option><option value="2">Second</option><option value="3">Third</option><option value="4">Fourth</option><option value="-1">Last</option>
                </sav-select>
                <sav-select label="Weekday" name="weekday_day" value="<?= $ruleType === 'weekday' ? (int)($parts[1] ?? 7) : 7 ?>">
                    <option value="1">Monday</option><option value="2">Tuesday</option><option value="3">Wednesday</option><option value="4">Thursday</option><option value="5">Friday</option><option value="6">Saturday</option><option value="7">Sunday</option>
                </sav-select>
                <sav-select label="Of" name="weekday_month" value="<?= $ruleType === 'weekday' ? (int)($parts[0] ?? 1) : 1 ?>"><?= $monthOptions(1) ?></sav-select>
            </div>
            <div class="admin-row" data-rule-fields="date">
                <sav-date-picker label="Date" name="date_value" value="<?= $ruleType === 'date' ? e($ruleValue) : e(gmdate('Y-m-d')) ?>" help="For holidays that follow another calendar (Lunar New Year, Diwali, Hanukkah…): set the next date every year."></sav-date-picker>
            </div>
            <div class="admin-row">
                <sav-number-input label="Show it this many days before" name="lead_days" min="0" max="60" value="<?= (int)$form['lead_days'] ?>"></sav-number-input>
                <sav-number-input label="It lasts (days)" name="duration_days" min="1" max="60" value="<?= (int)$form['duration_days'] ?>"></sav-number-input>
            </div>
<?php if ($event && $event['occurrence']): ?>
            <p class="footnote">Next time on the site: <strong><?= e(gmdate('j F Y', $event['occurrence']['start'])) ?> – <?= e(gmdate('j F Y', $event['occurrence']['end'])) ?></strong> (the day is <?= e(gmdate('j F Y', $event['occurrence']['day'])) ?>).</p>
<?php endif; ?>
        </section>
    </div>

    <aside class="admin-form-side">
        <section class="admin-card glass">
            <h2>Visibility</h2>
            <input type="hidden" name="enabled" value="0">
            <sav-switch name="enabled" value="1"<?= $form['enabled'] ? ' checked' : '' ?> help="Off: hidden everywhere.">Enabled</sav-switch>
            <input type="hidden" name="home" value="0">
            <sav-switch name="home" value="1"<?= $form['home'] ? ' checked' : '' ?> help="A banner on the home page while the event is on.">Show on the home page</sav-switch>
            <sav-button type="submit" block icon="save">Save</sav-button>
        </section>
    </aside>
</form>
<?php admin_end(); ?>
