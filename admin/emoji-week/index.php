<?php
/** Admin portal: the emoji of the week — this week and the next four, the archive, and the pool of candidates. */

declare(strict_types=1);

require_once dirname(__DIR__) . '/include/layout.php';
require_once EA_ROOT . '/include/emoji-week.php';
require_once EA_ROOT . '/include/install.php';

$admin = admin_require();

// a site installed before this feature: its tables are created here (the setup page stops once an admin exists)
if (!emoji_week_ready()) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && post_param('action') === 'install') {
        site_install();
        redirect('/admin/emoji-week/?ok=created');
    }
    admin_start('Emoji of the week', 'emoji-week', $admin);
    admin_title('Emoji of the week');
    ?>
<section class="admin-card glass">
    <sav-alert variant="warning" heading="One more step">The emoji of the week keeps its weeks and its candidates in two new tables. Create them now: nothing else changes, and the candidates of <code>setup/seed/emoji-week.json</code> are imported.</sav-alert>
    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="install">
        <sav-button type="submit" icon="database">Create the tables</sav-button>
    </form>
</section>
<?php
    admin_end();
    exit;
}

$currentWeek = emoji_week_id();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $week = post_param('week');
    $action = post_param('action');
    if ($action === 'pool_delete') {
        emoji_week_pool_delete((int)post_param('id'));
        redirect('/admin/emoji-week/?ok=deleted#pool');
    }
    // only this week and the future ones can change: the past stays as visitors saw it
    if (emoji_week_valid($week) && $week >= $currentWeek) {
        if ($action === 'elect') {
            emoji_week_ensure($week);
        } elseif ($action === 'reelect') {
            emoji_week_reelect($week);
        } elseif ($action === 'clear') {
            emoji_week_clear($week);
        }
    }
    redirect('/admin/emoji-week/?ok=updated');
}

$upcoming = [];
for ($i = 0; $i < 5; $i++) {
    $week = emoji_week_shift($currentWeek, $i);
    // this week always has its emoji, as on the site
    $upcoming[$week] = $i === 0 ? emoji_week_current() : emoji_week_get($week);
}
$archive = emoji_week_list($currentWeek);
$pool = emoji_week_pool(false);
$used = [];
foreach (emoji_week_list() as $entry) {
    $key = emoji_key((string)$entry['emoji']);
    $used[$key] ??= ['count' => 0, 'last' => $entry['week']];
    $used[$key]['count']++;
}
$monthNames = static fn(array $months): string => implode(', ', array_map(static fn($month) => gmdate('M', gmmktime(0, 0, 0, $month, 1, 2024)), $months));
$weekCell = static fn(string $week): string => '<b>' . e(str_replace('-', ' · ', $week)) . '</b><br><span class="footnote">' . e(emoji_week_dates($week)) . '</span>';

admin_start('Emoji of the week', 'emoji-week', $admin);
admin_title('Emoji of the week', 'Every week an emoji from the pool is elected for the time of the year (events first, then the month) and never comes back within ' . EA_WEEK_GAP . ' weeks. Change any week that has not passed yet.',
    '<sav-button appearance="outline" variant="neutral" href="/emojis/week/" target="_blank" icon="external-link">View</sav-button>'
    . '<sav-button href="/admin/emoji-week/pool/" icon="plus">New candidate</sav-button>');
?>
<section class="admin-card glass">
    <h2>This week and the next four</h2>
    <sav-table class="admin-table">
        <table>
            <thead>
                <tr><th>Week</th><th>Emoji</th><th>Events of the week</th><th>Chosen by</th><th><span class="sr-only">Actions</span></th></tr>
            </thead>
            <tbody>
<?php foreach ($upcoming as $week => $entry): $events = emoji_week_events($week); ?>
                <tr>
                    <td><?= $weekCell($week) ?><?php if ($week === $currentWeek): ?> <sav-badge variant="success">This week</sav-badge><?php endif; ?></td>
                    <td>
<?php if ($entry): ?>
                        <span style="font-size:1.6rem;vertical-align:middle"><?= emoji_img((string)$entry['emoji']) ?></span> <a href="/admin/emoji-week/edit/?week=<?= e($week) ?>"><?= e($entry['title']) ?></a>
<?php else: ?>
                        <sav-badge variant="neutral" appearance="outline">To be elected</sav-badge>
<?php endif; ?>
                    </td>
                    <td class="footnote"><?= e(implode(', ', $events)) ?: '—' ?></td>
                    <td><?php if ($entry): ?><sav-badge variant="<?= $entry['chosen_by'] === 'admin' ? 'warning' : 'neutral' ?>" appearance="soft"><?= $entry['chosen_by'] === 'admin' ? 'Admin' : 'Automatic' ?></sav-badge><?php endif; ?></td>
                    <td class="admin-actions">
                        <sav-button size="sm" square appearance="ghost" variant="neutral" icon="pencil" label="Change" href="/admin/emoji-week/edit/?week=<?= e($week) ?>"></sav-button>
<?php if ($entry): ?>
                        <form method="post">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="reelect">
                            <input type="hidden" name="week" value="<?= e($week) ?>">
                            <sav-button type="submit" size="sm" square appearance="ghost" variant="neutral" icon="shuffle" label="Elect another one automatically"></sav-button>
                        </form>
<?php if ($week === $currentWeek): ?>
                        <sav-button size="sm" square appearance="ghost" variant="neutral" icon="external-link" label="View on the site" href="/emojis/week/" target="_blank"></sav-button>
<?php else: ?>
                        <form method="post" data-confirm="Forget the emoji of <?= e($week) ?>? It will be elected automatically when the week comes.">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="clear">
                            <input type="hidden" name="week" value="<?= e($week) ?>">
                            <sav-button type="submit" size="sm" square appearance="ghost" variant="danger" icon="x" label="Forget"></sav-button>
                        </form>
<?php endif; ?>
<?php else: ?>
                        <form method="post">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="elect">
                            <input type="hidden" name="week" value="<?= e($week) ?>">
                            <sav-button type="submit" size="sm" appearance="soft" icon="sparkles">Elect now</sav-button>
                        </form>
<?php endif; ?>
                    </td>
                </tr>
<?php endforeach; ?>
            </tbody>
        </table>
    </sav-table>
    <p class="footnote">A week that is not elected yet gets its emoji automatically when it begins. Electing early lets you check it, or change it, before visitors see it.</p>
</section>

<section class="admin-card glass">
    <h2>Archive</h2>
<?php if ($archive): ?>
    <sav-table hover sortable class="admin-table">
        <table>
            <thead>
                <tr><th>Week</th><th>Emoji</th><th>Chosen by</th><th data-no-sort><span class="sr-only">Actions</span></th></tr>
            </thead>
            <tbody>
<?php foreach ($archive as $entry): ?>
                <tr>
                    <td data-value="<?= e($entry['week']) ?>"><?= $weekCell($entry['week']) ?></td>
                    <td><span style="font-size:1.6rem;vertical-align:middle"><?= emoji_img((string)$entry['emoji']) ?></span> <?= e($entry['title']) ?></td>
                    <td><sav-badge variant="<?= $entry['chosen_by'] === 'admin' ? 'warning' : 'neutral' ?>" appearance="soft"><?= $entry['chosen_by'] === 'admin' ? 'Admin' : 'Automatic' ?></sav-badge></td>
                    <td class="admin-actions">
                        <sav-button size="sm" square appearance="ghost" variant="neutral" icon="pencil" label="Edit the curiosity" href="/admin/emoji-week/edit/?week=<?= e($entry['week']) ?>"></sav-button>
                        <sav-button size="sm" square appearance="ghost" variant="neutral" icon="external-link" label="View on the site" href="<?= e($entry['url']) ?>" target="_blank"></sav-button>
                    </td>
                </tr>
<?php endforeach; ?>
            </tbody>
        </table>
    </sav-table>
<?php else: ?>
    <p class="footnote">No past weeks yet: the archive grows every Monday.</p>
<?php endif; ?>
</section>

<section class="admin-card glass" id="pool">
    <h2>Pool of candidates (<?= count($pool) ?>)</h2>
    <p class="footnote">The emojis that can be elected, with their curiosity and when they fit. When a week is elected its curiosity is copied there, so editing it here changes only the weeks to come.</p>
    <sav-table hover sortable class="admin-table">
        <table>
            <thead>
                <tr><th data-no-sort></th><th>Curiosity</th><th>Months</th><th>Events</th><th>Used</th><th data-no-sort><span class="sr-only">Actions</span></th></tr>
            </thead>
            <tbody>
<?php foreach ($pool as $candidate): $use = $used[emoji_key($candidate['emoji'])] ?? null; ?>
                <tr>
                    <td style="font-size:1.6rem"><?= emoji_img($candidate['emoji']) ?></td>
                    <td><a href="/admin/emoji-week/pool/?id=<?= (int)$candidate['id'] ?>"><?= e(excerpt($candidate['curiosity'], 90)) ?></a><?php if (!(int)$candidate['enabled']): ?> <sav-badge variant="neutral" appearance="soft">Off</sav-badge><?php endif; ?></td>
                    <td data-value="<?= (int)($candidate['month_list'][0] ?? 13) ?>"><?= e($monthNames($candidate['month_list'])) ?: '<span class="footnote">Any</span>' ?></td>
                    <td class="footnote"><?= e(implode(', ', $candidate['event_list'])) ?></td>
                    <td data-value="<?= $use ? e($use['last']) : '' ?>"><?= $use ? e($use['count'] . '× · ' . $use['last']) : '<span class="footnote">Never</span>' ?></td>
                    <td class="admin-actions">
                        <sav-button size="sm" square appearance="ghost" variant="neutral" icon="pencil" label="Edit" href="/admin/emoji-week/pool/?id=<?= (int)$candidate['id'] ?>"></sav-button>
                        <form method="post" data-confirm="Remove <?= e($candidate['emoji']) ?> from the pool? The weeks that already had it keep their page.">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="pool_delete">
                            <input type="hidden" name="id" value="<?= (int)$candidate['id'] ?>">
                            <sav-button type="submit" size="sm" square appearance="ghost" variant="danger" icon="trash" label="Delete"></sav-button>
                        </form>
                    </td>
                </tr>
<?php endforeach; ?>
            </tbody>
        </table>
    </sav-table>
</section>
<?php admin_end(); ?>
