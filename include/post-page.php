<?php
/**
 * One post: a release note, a news article or a guide. route.php sets $post before including this file.
 */

declare(strict_types=1);

/** @var array $post */
$type = $post['type'];
$menu = ['release' => 'releases', 'news' => 'news', 'help' => 'help'][$type];
$back = post_types()[$type][2];
[$newer, $older] = post_neighbours($post);
$url = site_url(post_url($post));
$showCover = $type !== 'release' && !empty($post['cover']);

$page = [
    'title' => $post['title'],
    'description' => post_summary($post, 160),
    'canonical' => post_url($post),
    'menu' => $menu,
    'og_type' => 'article',
    'og_image' => $post['cover'] ?: '/images/opengraph.png',
    'english_only' => true,
    'json_ld' => [
        '@context' => 'https://schema.org',
        '@type' => 'Article',
        'headline' => $post['title'],
        'datePublished' => str_replace(' ', 'T', $post['published_at']) . 'Z',
        'dateModified' => str_replace(' ', 'T', $post['updated_at']) . 'Z',
        'author' => ['@type' => 'Person', 'name' => 'Saverio Morelli', 'url' => 'https://www.saveriomorelli.com'],
        'mainEntityOfPage' => $url,
    ],
];
require EA_ROOT . '/include/header.php';
?>
<div class="wrap wrap--narrow section--tight" style="padding-top:clamp(1.5rem,5vw,3rem)">
    <sav-breadcrumb>
        <sav-breadcrumb-item href="/"><sav-icon slot="prefix" name="home"></sav-icon><?= te('nav.home') ?></sav-breadcrumb-item>
        <sav-breadcrumb-item href="<?= e($back) ?>"><?= te('nav.' . $menu) ?></sav-breadcrumb-item>
        <sav-breadcrumb-item><?= e($post['title']) ?></sav-breadcrumb-item>
    </sav-breadcrumb>

    <article class="article glass" style="margin-top:1.25rem">
        <header class="article-head">
<?php if ($type === 'release'): ?>
            <?= version_tile($post['version']) ?>
<?php endif; ?>
            <h1><?= e($post['title']) ?></h1>
            <p class="meta">
                <span class="tag tag--<?= e($type) ?>"><?= te('post.type_' . $type) ?></span>
                <time datetime="<?= e(substr($post['published_at'], 0, 10)) ?>"><?= te('post.published', ['date' => format_date($post['published_at'])]) ?></time>
            </p>
        </header>
<?php if ($showCover): ?>
        <img class="article-cover" src="<?= e($post['cover']) ?>" alt="" width="240" height="240">
<?php endif; ?>
        <div class="prose"><?= $post['content'] ?></div>
        <footer class="article-foot">
            <sav-button appearance="ghost" variant="neutral" href="<?= e($back) ?>" icon="arrow-left"><?= te('post.back_' . $type) ?></sav-button>
            <sav-copy-button value="<?= e($url) ?>" data-toast><?= te('common.copy_link') ?></sav-copy-button>
        </footer>
    </article>

<?php if ($newer || $older): ?>
    <nav class="post-nav" aria-label="<?= te('post.type_' . $type) ?>">
<?php if ($older): ?>
        <a class="glass" href="<?= e(post_url($older)) ?>"><small><sav-icon name="arrow-left"></sav-icon><?= te('post.older') ?></small><b><?= e($older['title']) ?></b></a>
<?php endif; if ($newer): ?>
        <a class="glass next" href="<?= e(post_url($newer)) ?>"><small><?= te('post.newer') ?><sav-icon name="arrow-right"></sav-icon></small><b><?= e($newer['title']) ?></b></a>
<?php endif; ?>
    </nav>
<?php endif; ?>

    <div class="band band--yellow glass" style="margin-top:1rem">
        <span class="orb" aria-hidden="true">😛</span>
        <div>
            <h2><?= te('post.install_cta') ?></h2>
            <p><?= te('footer.tagline') ?></p>
            <?= install_button('md') ?>
        </div>
    </div>
</div>
<?php require EA_ROOT . '/include/footer.php'; ?>
