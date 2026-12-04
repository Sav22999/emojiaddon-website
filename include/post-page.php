<?php
/**
 * One post: a release note, a news article or a guide. route.php sets $post before including this file.
 */

declare(strict_types=1);

/** @var array $post */
$type = $post['type'];
$menu = ['release' => 'news', 'news' => 'news', 'help' => 'help'][$type];
$back = $type === 'release' ? '/news/?type=release' : post_types()[$type][2];
$backLabel = $type === 'release' ? t('releases.title') : t('nav.' . $menu);
[$newer, $older] = post_neighbours($post);
$url = site_url(post_url($post));

$page = [
    'title' => $post['title'],
    'description' => post_summary($post, 160),
    'canonical' => post_url($post),
    'menu' => $menu,
    'og_type' => 'article',
    'english_only' => true,
    'json_ld' => [
        '@context' => 'https://schema.org',
        '@type' => 'Article',
        'headline' => $post['title'],
        'datePublished' => str_replace(' ', 'T', $post['published_at']) . 'Z',
        'dateModified' => str_replace(' ', 'T', $post['updated_at']) . 'Z',
        'author' => ['@id' => site_url('/') . '#author'],
        'publisher' => ['@id' => site_url('/') . '#author'],
        'description' => post_summary($post, 160),
        'image' => site_url('/images/opengraph.jpg'),
        'inLanguage' => 'en',
        'mainEntityOfPage' => $url,
    ],
    'breadcrumb' => [[$backLabel, $back], [$post['title'], post_url($post)]],
];
require EA_ROOT . '/include/header.php';
?>
<div class="wrap wrap--narrow section--tight" style="padding-top:clamp(1.5rem,5vw,3rem)">
    <sav-breadcrumb>
        <sav-breadcrumb-item href="/"><sav-icon slot="prefix" name="home"></sav-icon><?= te('nav.home') ?></sav-breadcrumb-item>
        <sav-breadcrumb-item href="<?= e($back) ?>"><?= e($backLabel) ?></sav-breadcrumb-item>
        <sav-breadcrumb-item><?= e($post['title']) ?></sav-breadcrumb-item>
    </sav-breadcrumb>

    <article class="article article--banner glass" style="margin-top:1.25rem">
        <header class="post-banner post-banner--<?= e($type) ?>">
            <div class="post-banner-text">
                <p class="post-banner-type"><?= te('post.type_' . $type) ?></p>
                <h1><?= twemojify(e($post['title'])) ?></h1>
                <p class="post-banner-meta"><time datetime="<?= e(substr($post['published_at'], 0, 10)) ?>"><?= te('post.published', ['date' => format_date($post['published_at'])]) ?></time></p>
            </div>
            <div class="post-banner-art" aria-hidden="true">
<?php if ($type === 'release'): ?>
                <span class="orb"><span class="post-banner-version<?= mb_strlen((string)$post['version']) > 4 ? ' is-long' : '' ?>"><small>v</small><?= e((string)$post['version']) ?></span></span>
<?php else: ?>
                <span class="orb"><?= emoji_img(post_emoji($post), '', false) ?></span>
<?php endif; ?>
                <span class="orb orb--a"><?= emoji_img('✨') ?></span><span class="orb orb--b"><?= emoji_img('😛') ?></span>
            </div>
        </header>
        <div class="article-body">
        <div class="prose"><?= twemojify($post['content']) ?></div>
        <footer class="article-foot">
            <sav-button appearance="ghost" variant="neutral" href="<?= e($back) ?>" icon="arrow-left"><?= te('post.back_' . $type) ?></sav-button>
            <sav-copy-button value="<?= e($url) ?>" data-toast><?= te('common.copy_link') ?></sav-copy-button>
        </footer>
        </div>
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
        <span class="orb" aria-hidden="true"><?= emoji_img('😛') ?></span>
        <div>
            <h2><?= te('post.install_cta') ?></h2>
            <p><?= te('footer.tagline') ?></p>
            <?= install_button('md') ?>
        </div>
    </div>
</div>
<?php require EA_ROOT . '/include/footer.php'; ?>
