<?php
/** Admin portal: the events ("Emojis by event"). */

declare(strict_types=1);

require_once dirname(__DIR__) . '/include/layout.php';

$admin = admin_require();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && post_param('action') === 'delete') {
    event_delete((int)post_param('id'));
    redirect('/admin/events/?ok=deleted');
}

/** A rule in words: "25 December", "47 days before Easter", "2nd Sunday of May". */
function event_rule_text(string $rule): string
{
    [$type, $value] = array_pad(explode(':', $rule, 2), 2, '');
    if ($type === 'fixed') {
        [$month, $day] = array_map('intval', explode('-', $value));
        return gmdate('j F', gmmktime(0, 0, 0, $month, $day, 2024)) . ', every year';
    }
    if ($type === 'easter') {
        $offset = (int)$value;
        return $offset === 0 ? 'Easter Sunday' : abs($offset) . ' days ' . ($offset < 0 ? 'before' : 'after') . ' Easter';
    }
    if ($type === 'weekday') {
        [$month, $weekday, $nth] = array_map('intval', explode(':', $value));
        $which = $nth === -1 ? 'Last' : ['', '1st', '2nd', '3rd', '4th', '5th'][$nth];
        return $which . ' ' . ['', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'][$weekday] . ' of ' . gmdate('F', gmmktime(0, 0, 0, $month, 1, 2024));
    }
    return 'Only on ' . $value;
}

$events = events_all(false);
admin_start('Events', 'events', $admin);
admin_title('Events', 'Sets of emojis for holidays and world days. While an event is on, it is shown on the home page.',
    '<sav-button href="/admin/events/edit/" icon="plus">New event</sav-button>');
?>
<sav-table hover sortable class="admin-table">
    <table>
        <thead>
            <tr><th data-no-sort></th><th>Event</th><th>Day</th><th>Shown</th><th>State</th><th data-no-sort><span class="sr-only">Actions</span></th></tr>
        </thead>
        <tbody>
<?php foreach ($events as $event): $occurrence = $event['occurrence']; ?>
            <tr>
                <td style="font-size:1.5rem"><?= emoji_img($event['icon']) ?></td>
                <td><a href="/admin/events/edit/?id=<?= (int)$event['id'] ?>"><?= e($event['title']) ?></a><br><span class="footnote"><?= implode('', array_map(static fn($emoji) => emoji_img($emoji), array_slice($event['emoji_list'], 0, 10))) ?></span></td>
                <td><?= e(event_rule_text($event['rule'])) ?></td>
                <td data-value="<?= $occurrence ? (int)$occurrence['start'] : 9999999999 ?>"><?= $occurrence ? e(gmdate('j M', $occurrence['start']) . ' – ' . gmdate('j M Y', $occurrence['end'])) : '—' ?></td>
                <td>
<?php if (!(int)$event['enabled']): ?>
                    <sav-badge variant="neutral" appearance="soft">Off</sav-badge>
<?php elseif (!$occurrence): ?>
                    <sav-badge variant="danger" appearance="soft">Date is over</sav-badge>
<?php elseif ($occurrence['active']): ?>
                    <sav-badge variant="success">On now</sav-badge>
<?php else: ?>
                    <sav-badge variant="neutral" appearance="outline">In <?= (int)round(($occurrence['start'] - gmmktime(0, 0, 0)) / 86400) ?> days</sav-badge>
<?php endif; ?>
<?php if (!(int)$event['home']): ?>
                    <sav-badge variant="neutral" appearance="soft">Not on home</sav-badge>
<?php endif; ?>
                </td>
                <td class="admin-actions">
                    <sav-button size="sm" square appearance="ghost" variant="neutral" icon="pencil" label="Edit" href="/admin/events/edit/?id=<?= (int)$event['id'] ?>"></sav-button>
                    <sav-button size="sm" square appearance="ghost" variant="neutral" icon="external-link" label="View on the site" href="/emojis/events/<?= e($event['slug']) ?>/" target="_blank"></sav-button>
                    <form method="post" data-confirm="Delete the event “<?= e($event['title']) ?>”?">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int)$event['id'] ?>">
                        <sav-button type="submit" size="sm" square appearance="ghost" variant="danger" icon="trash" label="Delete"></sav-button>
                    </form>
                </td>
            </tr>
<?php endforeach; ?>
        </tbody>
    </table>
</sav-table>
<?php admin_end(); ?>
