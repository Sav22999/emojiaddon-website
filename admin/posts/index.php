<?php
/** Admin portal: the posts of one kind (release notes, news, help articles). */

declare(strict_types=1);

require_once dirname(__DIR__) . '/include/layout.php';

$admin = admin_require();
$types = post_types();
$type = isset($_GET['type']) && is_string($_GET['type']) && isset($types[$_GET['type']]) ? $_GET['type'] : 'release';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && post_param('action') === 'delete') {
    post_delete((int)post_param('id'));
    redirect('/admin/posts/?type=' . $type . '&ok=deleted');
}

$search = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
$posts = posts_find(['type' => $type, 'public' => false, 'search' => $search]);
$now = now_utc();

admin_start($types[$type][0], $type, $admin);
admin_title($types[$type][0], count($posts) . ' ' . ($search !== '' ? 'found' : 'in total'),
    '<sav-button href="/admin/posts/edit/?type=' . e($type) . '" icon="plus">New ' . e(strtolower($types[$type][1])) . '</sav-button>');
?>
<form method="get" class="admin-search">
    <input type="hidden" name="type" value="<?= e($type) ?>">
    <sav-input type="search" name="q" value="<?= e($search) ?>" placeholder="Search in titles and text" clearable><sav-icon slot="prefix" name="search"></sav-icon></sav-input>
    <sav-button type="submit" appearance="soft" variant="neutral">Search</sav-button>
</form>

<?php if ($posts): ?>
<sav-table hover class="admin-table">
    <table>
        <thead>
            <tr>
<?php if ($type === 'release'): ?>
                <th>Version</th>
<?php endif; ?>
                <th>Title</th>
                <th>Status</th>
                <th>Date (UTC)</th>
                <th data-no-sort><span class="sr-only">Actions</span></th>
            </tr>
        </thead>
        <tbody>
<?php foreach ($posts as $post):
    $state = $post['status'] === 'draft' ? ['Draft', 'neutral'] : ($post['published_at'] > $now ? ['Scheduled', 'warning'] : ['Published', 'success']); ?>
            <tr>
<?php if ($type === 'release'): ?>
                <td><strong><?= e((string)$post['version']) ?></strong></td>
<?php endif; ?>
                <td><a href="/admin/posts/edit/?id=<?= (int)$post['id'] ?>"><?= e($post['title']) ?></a></td>
                <td><sav-badge variant="<?= $state[1] ?>" appearance="soft"><?= $state[0] ?></sav-badge></td>
                <td data-value="<?= e($post['published_at']) ?>"><?= e(admin_date($post['published_at'])) ?></td>
                <td class="admin-actions">
                    <sav-button size="sm" square appearance="ghost" variant="neutral" icon="pencil" label="Edit" href="/admin/posts/edit/?id=<?= (int)$post['id'] ?>"></sav-button>
<?php if ($state[0] === 'Published'): ?>
                    <sav-button size="sm" square appearance="ghost" variant="neutral" icon="external-link" label="View on the site" href="<?= e(post_url($post)) ?>" target="_blank"></sav-button>
<?php endif; ?>
                    <form method="post" data-confirm="Delete “<?= e($post['title']) ?>”? This cannot be undone.">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int)$post['id'] ?>">
                        <sav-button type="submit" size="sm" square appearance="ghost" variant="danger" icon="trash" label="Delete"></sav-button>
                    </form>
                </td>
            </tr>
<?php endforeach; ?>
        </tbody>
    </table>
</sav-table>
<?php else: ?>
<sav-empty-state appearance="card" icon="<?= e($types[$type][3]) ?>" heading="Nothing here yet" text="<?= $search !== '' ? 'No post matches the search.' : 'Create the first one.' ?>" style="width:100%">
    <sav-button href="/admin/posts/edit/?type=<?= e($type) ?>" icon="plus">New <?= e(strtolower($types[$type][1])) ?></sav-button>
</sav-empty-state>
<?php endif; ?>
<?php admin_end(); ?>
