<?php
/** Admin portal: the emoji of one week — change it, edit its curiosity, elect it again, fetch its pictures again. */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/include/layout.php';
require_once EA_ROOT . '/include/emoji-week.php';

$admin = admin_require();
if (!emoji_week_ready()) {
    redirect('/admin/emoji-week/');
}
$week = strtoupper((string)($_GET['week'] ?? ''));
if (!emoji_week_valid($week)) {
    redirect('/admin/emoji-week/');
}
$currentWeek = emoji_week_id();
$past = $week < $currentWeek;
$entry = emoji_week_get($week);
if ($past && !$entry) {
    redirect('/admin/emoji-week/');
}
$self = '/admin/emoji-week/edit/?week=' . rawurlencode($week);

$errors = [];
$warnings = [];
$form = ['emoji' => (string)($entry['emoji'] ?? ''), 'curiosity' => (string)($entry['curiosity'] ?? '')];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = post_param('action');
    if ($action === 'reelect' && !$past) {
        emoji_week_reelect($week);
        redirect($self . '&ok=updated');
    }
    if ($action === 'pictures' && $entry) {
        emoji_fonts_fetch((string)$entry['emoji'], true);
        redirect($self . '&ok=updated');
    }
    if ($action === 'save') {
        // the past keeps its emoji: only the curiosity can be corrected
        $emoji = $past ? (string)$entry['emoji'] : post_param('emoji');
        $curiosity = post_param('curiosity');
        // a new emoji with the text of the old one: take the curiosity of the new emoji from the pool instead
        if ($entry && emoji_key(trim($emoji)) !== emoji_key((string)$entry['emoji']) && sanitize_html($curiosity) === sanitize_html((string)$entry['curiosity'])) {
            $curiosity = '';
        }
        $form = ['emoji' => $emoji, 'curiosity' => $curiosity];
        try {
            [$errors, $warnings] = emoji_week_set($week, $emoji, $curiosity, $past ? (string)$entry['chosen_by'] : 'admin');
            if (!$errors && !$warnings) {
                redirect($self . '&ok=saved');
            }
            if (!$errors) {
                $entry = emoji_week_get($week);
                $form = ['emoji' => (string)$entry['emoji'], 'curiosity' => (string)$entry['curiosity']];
            }
        } catch (Throwable $e) {
            $errors[] = 'The database refused the change: ' . $e->getMessage();
        }
    }
}

$events = emoji_week_events($week);
$month = (int)gmdate('n', emoji_week_monday($week) + 3 * EA_DAY);
$fitting = array_values(array_filter(emoji_week_pool(), static fn($candidate) => array_intersect($candidate['event_list'], $events) || in_array($month, $candidate['month_list'], true)));
$pictures = $entry ? emoji_font_pictures((string)$entry['emoji']) : [];

admin_start('Emoji of ' . $week, 'emoji-week', $admin);
admin_title('Emoji of ' . str_replace('-', ' · ', $week), e(emoji_week_dates($week)) . ($week === $currentWeek ? ' — this week' : ($past ? ' — past: only the curiosity can change' : '')),
    '<sav-button appearance="ghost" variant="neutral" href="/admin/emoji-week/" icon="arrow-left">All weeks</sav-button>'
    . ($entry && !($week > $currentWeek) ? '<sav-button appearance="outline" variant="neutral" href="' . e($entry['url']) . '" target="_blank" icon="external-link">View</sav-button>' : ''));
admin_errors($errors);
if ($warnings && !$errors): ?>
<sav-alert variant="warning" heading="Saved, with a note"><ul class="admin-error-list"><?php foreach ($warnings as $warning): ?><li><?= e($warning) ?></li><?php endforeach; ?></ul></sav-alert>
<?php endif; ?>
<form method="post" class="admin-form">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save">
    <div class="admin-form-main">
        <section class="admin-card glass">
<?php if ($past): ?>
            <p><span style="font-size:2.4rem;vertical-align:middle"><?= emoji_img((string)$entry['emoji']) ?></span> <strong><?= e($entry['title']) ?></strong></p>
<?php else: ?>
            <sav-input label="Emoji" name="emoji" value="<?= e($form['emoji']) ?>" required class="emoji-field" help="One emoji that the add-on has. It does not need to be in the pool."></sav-input>
<?php endif; ?>
            <sav-textarea label="Curiosity" name="curiosity" rows="9" value="<?= e($form['curiosity']) ?>" help="HTML: paragraphs (&lt;p&gt;), &lt;strong&gt;, &lt;em&gt;, links. Empty: the curiosity of the pool for this emoji. Two to four short sentences of facts you are sure of."></sav-textarea>
        </section>
<?php if (!$past && $fitting): ?>
        <section class="admin-card glass">
            <h2>Candidates that fit this week</h2>
            <p class="footnote">Events: <?= e(implode(', ', $events) ?: 'none') ?> · month: <?= e(gmdate('F', gmmktime(0, 0, 0, $month, 1, 2024))) ?>. Copy one into the field above.</p>
            <p class="emoji-field" style="font-size:1.8rem;line-height:1.5"><?php foreach ($fitting as $candidate): ?><span title="<?= e(excerpt($candidate['curiosity'], 120)) ?>"><?= e($candidate['emoji']) ?></span> <?php endforeach; ?></p>
        </section>
<?php endif; ?>
    </div>

    <aside class="admin-form-side">
        <section class="admin-card glass">
            <h2><?= $entry ? 'Now' : 'Not elected yet' ?></h2>
<?php if ($entry): ?>
            <p style="font-size:3.5rem;line-height:1;margin:0"><?= emoji_img((string)$entry['emoji']) ?></p>
            <p class="footnote"><?= e($entry['title']) ?> · <?= $entry['chosen_by'] === 'admin' ? 'chosen by an admin' : 'elected automatically' ?> · updated <?= e(admin_date((string)$entry['updated_at'])) ?></p>
<?php else: ?>
            <p class="footnote">Save an emoji to choose it yourself, or let the site elect one when the week begins.</p>
<?php endif; ?>
            <sav-button type="submit" block icon="save">Save</sav-button>
        </section>
    </aside>
</form>

<div class="admin-columns">
<?php if (!$past): ?>
    <section class="admin-card glass">
        <h2>Elect automatically</h2>
        <p class="footnote">Picks another emoji from the pool, with the same rules as the site (events, month, not used within <?= EA_WEEK_GAP ?> weeks).</p>
        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="reelect">
            <sav-button type="submit" appearance="soft" icon="shuffle"><?= $entry ? 'Elect another one' : 'Elect now' ?></sav-button>
        </form>
    </section>
<?php endif; ?>
<?php if ($entry): ?>
    <section class="admin-card glass">
        <h2>Other fonts</h2>
        <p class="footnote">Downloaded by the server from the sets’ own repositories and served from <code>uploads/emoji-fonts/</code>. A set that does not appear could not be downloaded: the site tries again a day later.</p>
        <p style="display:flex;gap:1rem;flex-wrap:wrap;align-items:center">
<?php foreach (emoji_font_sets() as $set => $font): ?>
            <span style="display:grid;justify-items:center;gap:.2rem" class="footnote">
                <?= isset($pictures[$set]) ? '<img src="' . e($pictures[$set]) . '" width="44" height="44" alt="">' : '<sav-icon name="image-off" style="font-size:2.75rem"></sav-icon>' ?>
                <?= e($font['name']) ?>
            </span>
<?php endforeach; ?>
        </p>
        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="pictures">
            <sav-button type="submit" appearance="outline" variant="neutral" icon="refresh-cw">Download the missing ones now</sav-button>
        </form>
    </section>
<?php endif; ?>
</div>
<?php admin_end(); ?>
