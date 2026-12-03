<?php
/** News: everything that was published, newest first, with a filter by kind. */

declare(strict_types=1);

require_once dirname(__DIR__) . '/include/app.php';

const NEWS_PER_PAGE = 12;

$filters = ['all' => ['news', 'release', 'help'], 'news' => ['news'], 'release' => ['release'], 'help' => ['help']];
$filter = isset($_GET['type']) && is_string($_GET['type']) && isset($filters[$_GET['type']]) ? $_GET['type'] : 'all';
$total = posts_count(['type' => $filters[$filter]]);
$pages = max(1, (int)ceil($total / NEWS_PER_PAGE));
$current = max(1, min($pages, (int)($_GET['page'] ?? 1)));
$posts = posts_find(['type' => $filters[$filter], 'limit' => NEWS_PER_PAGE, 'offset' => ($current - 1) * NEWS_PER_PAGE]);
$query = $filter === 'all' ? '' : 'type=' . $filter . '&';

$page = [
    'title' => t('news.title'),
    'description' => t('news.description'),
    'canonical' => '/news/',
    'menu' => 'news',
    'noindex' => $filter !== 'all' || $current > 1,
    'english_only' => true,
];
require EA_ROOT . '/include/header.php';
?>
<header class="page-head wrap">
    <span class="eyebrow"><sav-icon name="newspaper"></sav-icon><?= te('nav.news') ?></span>
    <h1><?= te('news.title') ?></h1>
    <p class="lead"><?= te('news.lead') ?></p>
</header>

<section class="wrap section--tight">
    <nav class="filter" aria-label="<?= te('news.title') ?>">
<?php foreach (array_keys($filters) as $id): ?>
        <sav-button size="sm" pill <?= $id === $filter ? 'aria-current="true"' : 'appearance="outline" variant="neutral"' ?> href="/news/<?= $id === 'all' ? '' : '?type=' . e($id) ?>"><?= te('news.tab_' . $id) ?></sav-button>
<?php endforeach; ?>
        <sav-button size="sm" pill appearance="ghost" variant="neutral" href="/feed/" icon="rss"><?= te('news.feed') ?></sav-button>
    </nav>

<?php if ($posts): ?>
    <div class="post-list post-list--grid">
<?php foreach ($posts as $post): ?>
        <?= post_card($post) ?>
<?php endforeach; ?>
    </div>
<?php if ($pages > 1): ?>
    <p style="margin-top:2rem"><sav-pagination pages="<?= $pages ?>" page="<?= $current ?>" href="/news/?<?= e($query) ?>page={page}" align="center" label="<?= te('news.pages') ?>" style="width:100%"></sav-pagination></p>
<?php endif; ?>
<?php else: ?>
    <sav-empty-state appearance="card" icon="newspaper" heading="<?= te('news.empty_title') ?>" text="<?= te('news.empty_text') ?>" style="width:100%"></sav-empty-state>
<?php endif; ?>
</section>
<?php require EA_ROOT . '/include/footer.php'; ?>
