<?php
/**
 * The release notes as a timeline, grouped by year (News with the "Release notes" filter).
 * Needs $releases (posts_find(['type' => 'release'])).
 */

declare(strict_types=1);

/** @var array $releases */
$years = [];
foreach ($releases as $release) {
    $years[substr($release['published_at'], 0, 4)][] = $release;
}
$latestId = $releases[0]['id'] ?? null;
?>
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
