<?php
/** Admin portal: the dashboard. */

declare(strict_types=1);

require_once __DIR__ . '/include/layout.php';

$admin = admin_require();
$synced = posts_sync_seed();       // new release notes and guides uploaded with the site (setup/seed/posts.json)
$counts = suggestions_counts();
$latest = posts_find(['type' => 'release', 'limit' => 1])[0] ?? null;
$drafts = posts_find(['public' => false, 'status' => 'draft', 'limit' => 5]);
$scheduled = array_values(array_filter(posts_find(['public' => false, 'status' => 'published', 'limit' => 10]), static fn($post) => $post['published_at'] > now_utc()));
$events = events_all();
$onNow = array_values(array_filter($events, static fn($event) => $event['occurrence']['active'] ?? false));
$expired = array_values(array_filter(events_all(false), static fn($event) => !$event['occurrence']));
$emojiStatus = emoji_data_status();

// things that still need a hand
$todo = [];
if ($latest && version_compare((string)$latest['version'], setting('addon_version'), '<')) {
    $todo[] = ['rocket', 'The add-on is at ' . setting('addon_version') . ' but the latest release note is ' . $latest['version'] . '.', '/admin/posts/edit/?type=release', 'Write the release note'];
}
if (($emojiStatus['en']['version'] ?? '') !== setting('addon_version')) {
    $todo[] = ['database', 'The emoji data comes from version ' . (($emojiStatus['en']['version'] ?? '') ?: 'unknown') . ' of the add-on.', '/admin/emoji-data/', 'Update the emoji data'];
}
if (setting('newsletter_slug') === '') {
    $todo[] = ['mail', 'The newsletter form is not connected: visitors see “subscriptions open soon”.', '/admin/settings/#newsletter', 'Connect SavNewsletters'];
}
if (setting_on('suggestions_notify') && (setting('suggestions_email') === '' || !mail_ready())) {
    $todo[] = ['bell', setting('suggestions_email') === '' ? 'No address is set for the emails about new suggestions.' : 'Email is not configured in include/credentials.php ($mail_mode): suggestions arrive here only.', '/admin/settings/#suggestions', 'Suggestion settings'];
}
foreach ($expired as $event) {
    $todo[] = ['calendar-days', 'The event “' . $event['title'] . '” has a date that is over: set the next one.', '/admin/events/edit/?id=' . (int)$event['id'], 'Edit the event'];
}

admin_start('Dashboard', 'dashboard', $admin);
admin_title('Dashboard', 'Hello ' . e($admin['username']) . '. The add-on is at version <strong>' . e(setting('addon_version')) . '</strong>.',
    '<sav-button href="/admin/posts/edit/?type=release" icon="plus">New release note</sav-button>');
?>
<sav-grid min="13rem" class="admin-stats">
    <sav-stat label="Release notes" value="<?= posts_count(['type' => 'release', 'public' => false]) ?>" icon="rocket" caption="<?= $latest ? 'latest: ' . e($latest['version']) : '' ?>"></sav-stat>
    <sav-stat label="News and guides" value="<?= posts_count(['type' => ['news', 'help'], 'public' => false]) ?>" icon="newspaper"></sav-stat>
    <sav-stat label="New suggestions" value="<?= $counts['new'] ?>" icon="lightbulb" caption="<?= $counts['all'] ?> in total"><a href="/admin/suggestions/">Open</a></sav-stat>
    <sav-stat label="Events on now" value="<?= count($onNow) ?>" icon="calendar-days" caption="<?= count($events) ?> events"></sav-stat>
    <sav-stat label="Emojis" value="<?= number_format((int)($emojiStatus['en']['count'] ?? 0)) ?>" icon="smile-plus" caption="from add-on <?= e($emojiStatus['en']['version'] ?? '?') ?>"></sav-stat>
</sav-grid>

<?php if ($todo): ?>
<section class="admin-card glass">
    <h2>To do</h2>
    <sav-list appearance="plain">
<?php foreach ($todo as [$icon, $text, $href, $action]): ?>
        <sav-list-item href="<?= e($href) ?>" description="<?= e($action) ?>"><sav-icon slot="prefix" name="<?= e($icon) ?>"></sav-icon><?= e($text) ?><sav-icon slot="suffix" name="chevron-right"></sav-icon></sav-list-item>
<?php endforeach; ?>
    </sav-list>
</section>
<?php endif; ?>

<div class="admin-columns">
    <section class="admin-card glass">
        <h2>Drafts and scheduled</h2>
<?php if ($drafts || $scheduled): ?>
        <sav-list appearance="plain">
<?php foreach (array_merge($scheduled, $drafts) as $post): ?>
            <sav-list-item href="/admin/posts/edit/?id=<?= (int)$post['id'] ?>" description="<?= e(post_types()[$post['type']][1]) ?> · <?= e(admin_date($post['published_at'])) ?>"><?= e($post['title']) ?><sav-badge slot="suffix" variant="<?= $post['status'] === 'draft' ? 'neutral' : 'warning' ?>" appearance="soft"><?= $post['status'] === 'draft' ? 'Draft' : 'Scheduled' ?></sav-badge></sav-list-item>
<?php endforeach; ?>
        </sav-list>
<?php else: ?>
        <p class="footnote">Nothing waiting: everything is published.</p>
<?php endif; ?>
    </section>
    <section class="admin-card glass">
        <h2>Events on the home page now</h2>
<?php if ($onNow): ?>
        <sav-list appearance="plain">
<?php foreach ($onNow as $event): ?>
            <sav-list-item href="/admin/events/edit/?id=<?= (int)$event['id'] ?>" description="<?= e(gmdate('j M', $event['occurrence']['start'])) ?> – <?= e(gmdate('j M', $event['occurrence']['end'])) ?>"><span slot="prefix"><?= emoji_img($event['icon']) ?></span><?= e($event['title']) ?></sav-list-item>
<?php endforeach; ?>
        </sav-list>
<?php else: ?>
        <p class="footnote">No event is on today.</p>
<?php endif; ?>
    </section>
</div>
<?php admin_end(); ?>
