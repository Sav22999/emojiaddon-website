<?php
/** Admin portal: create or edit a candidate for the emoji of the week. */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/include/layout.php';
require_once EA_ROOT . '/include/emoji-week.php';

$admin = admin_require();
if (!emoji_week_ready()) {
    redirect('/admin/emoji-week/');
}
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$row = $id ? db_row('SELECT * FROM ' . tbl('emoji_week_pool') . ' WHERE id = ?', [$id]) : null;
if ($id && !$row) {
    redirect('/admin/emoji-week/#pool');
}
$candidate = $row ? emoji_week_pool_prepare($row) : null;

$form = [
    'emoji' => $candidate['emoji'] ?? '', 'curiosity' => $candidate['curiosity'] ?? '',
    'months' => implode(', ', $candidate['month_list'] ?? []), 'events' => implode(', ', $candidate['event_list'] ?? []),
    'enabled' => $candidate ? (int)$candidate['enabled'] : 1,
];
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (array_keys($form) as $name) {
        $form[$name] = post_param($name);
    }
    $form['enabled'] = post_param('enabled') === '1' ? 1 : 0;
    try {
        [$savedId, $errors] = emoji_week_pool_save($form, $id ?: null);
        if (!$errors) {
            redirect('/admin/emoji-week/pool/?id=' . (int)$savedId . '&ok=' . ($id ? 'saved' : 'created'));
        }
    } catch (Throwable $e) {
        $errors[] = 'The database refused the candidate: ' . $e->getMessage();
    }
}
$slugs = array_column(db_all('SELECT slug FROM ' . tbl('events') . ' ORDER BY slug'), 'slug');

admin_start($candidate ? 'Edit candidate' : 'New candidate', 'emoji-week', $admin);
admin_title($candidate ? 'Edit candidate' : 'New candidate', 'A candidate for the emoji of the week, with its curiosity and the times of the year it fits.',
    '<sav-button appearance="ghost" variant="neutral" href="/admin/emoji-week/#pool" icon="arrow-left">Emoji of the week</sav-button>');
admin_errors($errors);
?>
<form method="post" class="admin-form">
    <?= csrf_field() ?>
    <div class="admin-form-main">
        <section class="admin-card glass">
            <sav-input label="Emoji" name="emoji" value="<?= e((string)$form['emoji']) ?>" required class="emoji-field" help="One emoji that the add-on has."></sav-input>
            <sav-textarea label="Curiosity" name="curiosity" rows="9" required value="<?= e((string)$form['curiosity']) ?>" help="HTML: paragraphs (&lt;p&gt;), &lt;strong&gt;, &lt;em&gt;, links. Two to four short sentences, original text, only facts you are sure of: history, meaning, how people use it, trivia."></sav-textarea>
        </section>
        <section class="admin-card glass">
            <h2>When it fits</h2>
            <div class="admin-row">
                <sav-input label="Months" name="months" value="<?= e((string)$form['months']) ?>" help="Numbers from 1 to 12, separated by commas: 10, 11. Empty: any time of the year."></sav-input>
                <sav-input label="Events" name="events" value="<?= e((string)$form['events']) ?>" help="Addresses (slugs) of the events, separated by commas. The weeks of these events choose it first."></sav-input>
            </div>
            <p class="footnote">Events: <?= e(implode(', ', $slugs)) ?></p>
        </section>
    </div>
    <aside class="admin-form-side">
        <section class="admin-card glass">
            <h2>Visibility</h2>
            <input type="hidden" name="enabled" value="0">
            <sav-switch name="enabled" value="1"<?= $form['enabled'] ? ' checked' : '' ?> help="Off: never elected automatically.">Can be elected</sav-switch>
            <sav-button type="submit" block icon="save">Save</sav-button>
        </section>
    </aside>
</form>
<?php admin_end(); ?>
