<?php
/** Release notes: every version of the add-on, grouped by year. */

declare(strict_types=1);

require_once dirname(__DIR__) . '/include/app.php';

$releases = posts_find(['type' => 'release']);
$years = [];
foreach ($releases as $release) {
    $years[substr($release['published_at'], 0, 4)][] = $release;
}
$firstYear = $years ? (string)min(array_keys($years)) : '2019';
$latestId = $releases[0]['id'] ?? null;

$page = [
    'title' => t('releases.title'),
    'description' => t('releases.description'),
    'canonical' => '/release-notes/',
    'menu' => 'releases',
    'english_only' => true,
];
require EA_ROOT . '/include/header.php';
?>
<header class="page-head wrap">
    <span class="eyebrow"><sav-icon name="rocket"></sav-icon><?= te('releases.current', ['version' => setting('addon_version')]) ?></span>
    <h1><?= te('releases.title') ?></h1>
    <p class="lead"><?= te('releases.lead', ['year' => $firstYear]) ?></p>
</header>

<section class="wrap section--tight">
<?php if ($releases): ?>
    <nav class="year-nav" aria-label="<?= te('releases.jump') ?>">
        <span><?= te('releases.jump') ?></span>
<?php foreach (array_keys($years) as $year): ?>
        <sav-button size="sm" pill appearance="outline" variant="neutral" href="#y<?= e((string)$year) ?>"><?= e((string)$year) ?></sav-button>
<?php endforeach; ?>
    </nav>

<?php foreach ($years as $year => $list): ?>
    <section class="year-block" id="y<?= e((string)$year) ?>">
        <h2><?= e((string)$year) ?><small><?= count($list) === 1 ? te('releases.count_one') : te('releases.count', ['count' => (string)count($list)]) ?></small></h2>
        <div>
<?php foreach ($list as $release): ?>
            <article class="release glass" id="<?= e($release['slug']) ?>" data-reveal>
                <header>
                    <h3><a href="<?= e(post_url($release)) ?>" title="<?= te('releases.permalink') ?>"><?= e($release['title']) ?></a></h3>
<?php if ($release['id'] === $latestId): ?>
                    <sav-badge variant="success" pill><?= te('common.latest') ?></sav-badge>
<?php endif; ?>
                    <time datetime="<?= e(substr($release['published_at'], 0, 10)) ?>"><?= e(format_date($release['published_at'])) ?></time>
                </header>
                <div class="prose prose--compact"><?= twemojify($release['content']) ?></div>
            </article>
<?php endforeach; ?>
        </div>
    </section>
<?php endforeach; ?>
<?php else: ?>
    <sav-empty-state appearance="card" icon="rocket" heading="<?= te('releases.empty_title') ?>" text="<?= te('releases.empty_text') ?>" style="width:100%"></sav-empty-state>
<?php endif; ?>
</section>
<?php require EA_ROOT . '/include/footer.php'; ?>
