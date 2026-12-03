<?php
/** Admin portal: what visitors suggested (new emojis, keywords, problems). */

declare(strict_types=1);

require_once dirname(__DIR__) . '/include/layout.php';

$admin = admin_require();
$status = isset($_GET['status']) && is_string($_GET['status']) && isset(EA_SUGGESTION_STATUSES[$_GET['status']]) ? $_GET['status'] : (isset($_GET['status']) ? '' : 'new');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)post_param('id');
    $action = post_param('action');
    if ($action === 'delete') {
        suggestion_delete($id);
    } elseif ($action === 'clear-rejected') {
        db_run('DELETE FROM ' . tbl('suggestions') . " WHERE status = 'rejected'");
    } else {
        suggestion_set_status($id, $action);
    }
    redirect('/admin/suggestions/?status=' . $status . '&ok=' . (in_array($action, ['delete', 'clear-rejected'], true) ? 'deleted' : 'updated'));
}

$counts = suggestions_counts();
$list = suggestions_find($status, 200);
$variants = ['new' => 'primary', 'accepted' => 'warning', 'done' => 'success', 'rejected' => 'neutral'];
$known = emoji_index('en');

admin_start('Suggestions', 'suggestions', $admin);
admin_title('Suggestions', 'Sent by visitors from the “All emojis” page. They are anonymous.' . (setting_on('suggestions_enabled') ? '' : ' <strong>The form is closed.</strong>'),
    '<sav-button appearance="ghost" variant="neutral" href="/admin/settings/#suggestions" icon="settings">Settings</sav-button>');
?>
<nav class="filter" aria-label="Status">
    <sav-button size="sm" pill <?= $status === '' ? '' : 'appearance="outline" variant="neutral"' ?> href="/admin/suggestions/?status=">All <sav-badge pill variant="neutral"><?= $counts['all'] ?></sav-badge></sav-button>
<?php foreach (EA_SUGGESTION_STATUSES as $id => $label): ?>
    <sav-button size="sm" pill <?= $status === $id ? '' : 'appearance="outline" variant="neutral"' ?> href="/admin/suggestions/?status=<?= e($id) ?>"><?= e($label) ?> <sav-badge pill variant="neutral"><?= $counts[$id] ?></sav-badge></sav-button>
<?php endforeach; ?>
</nav>

<?php if ($list): ?>
<div class="suggestion-list">
<?php foreach ($list as $item): [$inAddon] = emoji_filter_known(emoji_split($item['emoji'])); ?>
    <article class="suggestion glass">
        <span class="orb" aria-hidden="true"><?= twemojify(e($item['emoji'] !== '' ? mb_substr($item['emoji'], 0, 12) : '❔')) ?></span>
        <div class="suggestion-body">
            <p class="meta">
                <sav-badge variant="<?= $variants[$item['status']] ?>" appearance="soft"><?= e(EA_SUGGESTION_STATUSES[$item['status']]) ?></sav-badge>
                <span class="tag"><?= e(EA_SUGGESTION_KINDS[$item['kind']] ?? $item['kind']) ?></span>
<?php if ($item['kind'] === 'new' && $inAddon): ?>
                <span class="tag tag--help">Already in the add-on</span>
<?php endif; ?>
                <time><?= e(admin_date($item['created_at'])) ?> UTC</time>
            </p>
<?php if ($item['detail'] !== ''): ?>
            <p><strong><?= $item['kind'] === 'keyword' ? 'Keyword' : 'Name' ?>:</strong> <?= e($item['detail']) ?></p>
<?php endif; if ($item['note'] !== ''): ?>
            <p class="suggestion-note"><?= e($item['note']) ?></p>
<?php endif; ?>
        </div>
        <form method="post" class="suggestion-actions">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
<?php foreach (['accepted' => ['Accept', 'check'], 'done' => ['Done', 'check-check'], 'rejected' => ['Reject', 'x']] as $action => [$label, $icon]): if ($item['status'] !== $action): ?>
            <sav-button type="submit" name="action" value="<?= $action ?>" size="sm" appearance="soft" variant="neutral" icon="<?= $icon ?>"><?= $label ?></sav-button>
<?php endif; endforeach; ?>
            <sav-button type="submit" name="action" value="delete" size="sm" square appearance="ghost" variant="danger" icon="trash" label="Delete"></sav-button>
        </form>
    </article>
<?php endforeach; ?>
</div>
<?php if ($status === 'rejected'): ?>
<form method="post" data-confirm="Delete every rejected suggestion?" style="margin-top:1rem">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="clear-rejected">
    <sav-button type="submit" appearance="outline" variant="danger" icon="trash">Delete all the rejected ones</sav-button>
</form>
<?php endif; ?>
<?php else: ?>
<sav-empty-state appearance="card" icon="lightbulb" heading="Nothing here" text="<?= $status === 'new' ? 'No new suggestions: you are up to date.' : 'No suggestion with this status.' ?>" style="width:100%"></sav-empty-state>
<?php endif; ?>
<?php admin_end(); ?>
