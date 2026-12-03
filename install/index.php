<?php
/** Install: the stores where Emoji lives. */

declare(strict_types=1);

require_once dirname(__DIR__) . '/include/app.php';

$stores = stores();
$current = detect_store();
$facts = addon_facts();
$storeNames = ['firefox' => t('install.store_firefox'), 'chrome' => t('install.store_chrome'), 'edge' => t('install.store_edge')];

$page = [
    'title' => t('install.title'),
    'description' => t('install.description'),
    'canonical' => '/install/',
    'menu' => 'install',
];
require EA_ROOT . '/include/header.php';
?>
<header class="page-head page-head--center wrap">
    <span class="eyebrow"><?= te('home.eyebrow') ?></span>
    <h1><?= te('install.title') ?></h1>
    <p class="lead"><?= te('install.lead') ?></p>
</header>

<section class="wrap section--tight">
    <div class="stores">
<?php foreach ($stores as $id => $store): ?>
        <article class="store glass<?= $id === $current ? ' is-current' : '' ?>" data-reveal>
<?php if ($id === $current): ?>
            <span class="badge-current"><?= te('install.your_browser') ?></span>
<?php endif; ?>
            <span class="bi bi-<?= e($id) ?>" aria-hidden="true"></span>
            <h2><?= e($store['name']) ?></h2>
            <p class="store-name"><?= e($storeNames[$id]) ?></p>
            <p class="store-facts">
<?php if ($store['rating'] !== ''): ?>
                <sav-rating value="<?= e((string)round((float)$store['rating'])) ?>" readonly aria-label="<?= te('common.rating', ['rating' => $store['rating']]) ?>"></sav-rating>
<?php endif; ?>
                <span><?= $store['users'] !== '' ? te('common.users', ['users' => $store['users']]) : '' ?><?= $store['users'] !== '' && $store['rating'] !== '' ? ' · ' : '' ?><?= $store['rating'] !== '' ? te('common.rating', ['rating' => $store['rating']]) : '' ?></span>
            </p>
            <sav-button href="<?= e($store['url']) ?>" target="_blank" <?= $id === $current ? '' : 'appearance="soft"' ?> icon="download"><?= te('common.add_to', ['browser' => $store['name']]) ?></sav-button>
<?php if ($id === 'firefox' && setting_on('firefox_recommended')): ?>
            <span class="pill"><sav-icon name="award"></sav-icon><?= te('common.recommended_firefox') ?></span>
<?php endif; ?>
        </article>
<?php endforeach; ?>
    </div>

    <div class="also glass" data-reveal>
        <div>
            <h2><?= te('install.also_title') ?></h2>
            <p><?= te('install.also_text') ?></p>
        </div>
        <p class="button-row">
<?php if (setting('opera_url') !== ''): ?>
            <sav-button appearance="outline" variant="neutral" href="<?= e(setting('opera_url')) ?>" target="_blank" icon-end="external-link"><?= te('install.opera') ?></sav-button>
<?php endif; if (setting('thunderbird_url') !== ''): ?>
            <sav-button appearance="outline" variant="neutral" href="<?= e(setting('thunderbird_url')) ?>" target="_blank" icon-end="external-link"><?= te('install.thunderbird') ?></sav-button>
<?php endif; if (setting('github_url') !== ''): ?>
            <sav-button appearance="outline" variant="neutral" href="<?= e(setting('github_url')) ?>" target="_blank"><span slot="prefix" class="bi bi-github"></span><?= te('install.github') ?></sav-button>
<?php endif; ?>
        </p>
    </div>
</section>

<section class="wrap section">
    <header class="section-head">
        <h2><?= te('install.steps_title') ?></h2>
    </header>
    <ol class="steps" style="list-style:none;padding:0;margin:0">
<?php foreach (t_list('install.steps') as $step): ?>
        <li class="step glass" data-reveal>
            <h3><?= e($step['title']) ?></h3>
            <p><?= e($step['text']) ?></p>
        </li>
<?php endforeach; ?>
    </ol>
</section>

<section class="wrap section--tight">
    <header class="section-head">
        <h2><?= te('install.numbers_title') ?></h2>
    </header>
    <div class="stats glass" data-reveal>
        <p class="stat"><b><?= e($facts['users']) ?></b><span><?= te('home.stats.users') ?></span></p>
        <p class="stat"><b><?= e($facts['rating']) ?><small>/5</small></b><span><?= te('home.stats.rating') ?></span></p>
        <p class="stat"><b><?= e($facts['emojis']) ?></b><span><?= te('home.stats.emojis') ?></span></p>
        <p class="stat"><b><?= e($facts['languages']) ?></b><span><?= te('home.stats.languages') ?></span></p>
    </div>
    <p class="footnote" style="margin-top:.6rem"><?= te('common.footnote_users') ?></p>
</section>
<?php require EA_ROOT . '/include/footer.php'; ?>
