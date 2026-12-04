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
$releases = $filter === 'release' ? posts_find(['type' => 'release']) : [];

// infinite scrolling (js/news.js) asks for the cards of the next page alone
if (($_GET['partial'] ?? '') === '1') {
    header('X-Robots-Tag: noindex');
    foreach ($posts as $post) {
        echo post_card($post), "\n";
    }
    exit;
}

$page = [
    'title' => $filter === 'release' ? t('releases.title') : t('news.title'),
    'description' => $filter === 'release' ? t('releases.description') : t('news.description'),
    'canonical' => $filter === 'release' ? '/news/?type=release' : '/news/',
    'menu' => 'news',
    // the release notes are a page of their own for search engines (they had /release-notes/); the other filters are not
    'noindex' => !in_array($filter, ['all', 'release'], true) || $current > 1,
    'english_only' => true,
    'scripts' => ['/js/news.js'],
    'breadcrumb' => $filter === 'release' ? [[t('nav.news'), '/news/'], [t('releases.title'), '/news/?type=release']] : [[t('nav.news'), '/news/']],
];
require EA_ROOT . '/include/header.php';
?>
<header class="page-head wrap">
    <span class="eyebrow"><sav-icon name="newspaper"></sav-icon><?= te('nav.news') ?></span>
    <h1><?= $filter === 'release' ? te('releases.title') : te('news.title') ?></h1>
    <p class="lead"><?= $filter === 'release' ? te('releases.current', ['version' => setting('addon_version')]) : te('news.lead') ?></p>
</header>

<section class="wrap section--tight">
    <nav class="filter" aria-label="<?= te('news.title') ?>">
<?php foreach (array_keys($filters) as $id): ?>
        <sav-button size="sm" pill <?= $id === $filter ? 'aria-current="true"' : 'appearance="outline" variant="neutral"' ?> href="/news/<?= $id === 'all' ? '' : '?type=' . e($id) ?>"><?= te('news.tab_' . $id) ?></sav-button>
<?php endforeach; ?>
        <sav-button size="sm" pill appearance="ghost" variant="neutral" href="/feed/" icon="rss"><?= te('news.feed') ?></sav-button>
    </nav>

<?php if ($releases): ?>
    <p class="releases-lead"><?= te('releases.lead', ['year' => substr((string)end($releases)['published_at'], 0, 4)]) ?></p>
<?php require EA_ROOT . '/include/releases-timeline.php'; ?>
<?php elseif ($posts): ?>
    <div class="post-list post-list--grid" data-news-list data-next="<?= $current < $pages ? e('/news/?' . $query . 'page=' . ($current + 1) . '&partial=1') : '' ?>">
<?php foreach ($posts as $post): ?>
        <?= post_card($post) ?>
<?php endforeach; ?>
    </div>
<?php if ($pages > 1): ?>
    <div class="news-more" data-news-more hidden><sav-spinner label="<?= te('news.loading') ?>"></sav-spinner></div>
    <!-- without JavaScript (and for search engines) the pages stay reachable -->
    <p class="news-pages" style="margin-top:2rem"><sav-pagination pages="<?= $pages ?>" page="<?= $current ?>" href="/news/?<?= e($query) ?>page={page}" align="center" label="<?= te('news.pages') ?>" style="width:100%"></sav-pagination></p>
<?php endif; ?>
<?php else: ?>
    <sav-empty-state appearance="card" icon="newspaper" heading="<?= te('news.empty_title') ?>" text="<?= te('news.empty_text') ?>" style="width:100%"></sav-empty-state>
<?php endif; ?>
</section>
<?php require EA_ROOT . '/include/footer.php'; ?>
