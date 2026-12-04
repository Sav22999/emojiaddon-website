<?php
/** Donate: how to support the project. */

declare(strict_types=1);

require_once dirname(__DIR__) . '/include/app.php';

$links = [
    'install' => '/install/',
    'crowdin' => setting('crowdin_url'),
    'github' => setting('github_url'),
    'instagram' => setting('instagram_url'),
];
$projects = [
    ['Notefox', 'https://www.notefox.eu', '/images/projects/websites-notes.png'],
    ['Sav PDF Viewer', 'https://www.savpdfviewer.com', '/images/projects/sav-pdf-viewer.png'],
    ['Accented Letters', 'https://addons.mozilla.org/firefox/addon/accented-letters/', '/images/projects/accented-letters.svg'],
    ['Limite', 'https://addons.mozilla.org/firefox/addon/limite/', '/images/projects/limite.png'],
    ['Illerom', 'https://www.illerom.eu', '/images/projects/illerom.svg'],
    ['SavOffice', 'https://www.illerom.eu/savoffice/', '/images/projects/savoffice.png'],
];

$page = [
    'title' => t('donate.title'),
    'description' => t('donate.description'),
    'canonical' => '/donate/',
    'menu' => 'donate',
];
require EA_ROOT . '/include/header.php';
?>
<header class="page-head page-head--center wrap">
    <span class="eyebrow"><sav-icon name="heart"></sav-icon><?= te('nav.donate') ?></span>
    <h1><?= te('home.donate_title') ?> <?= emoji_img('☕', 'inline') ?></h1>
    <p class="lead"><?= t('donate.lead') ?></p>
</header>

<section class="wrap wrap--narrow section--tight">
    <div class="donate-methods">
<?php if (setting('liberapay_url') !== ''): ?>
        <article class="method glass band--yellow" data-reveal>
            <span class="bi bi-liberapay" aria-hidden="true"></span>
            <h2>Liberapay <sav-badge variant="success" pill><?= te('donate.recommended') ?></sav-badge></h2>
            <p><?= te('donate.liberapay_text') ?></p>
            <sav-button href="<?= e(setting('liberapay_url')) ?>" target="_blank" icon-end="external-link"><?= te('donate.liberapay_cta') ?></sav-button>
        </article>
<?php endif; if (setting('paypal_url') !== ''): ?>
        <article class="method glass" data-reveal>
            <span class="bi bi-paypal" aria-hidden="true"></span>
            <h2>PayPal</h2>
            <p><?= te('donate.paypal_text') ?></p>
            <sav-button appearance="soft" href="<?= e(setting('paypal_url')) ?>" target="_blank" icon-end="external-link"><?= te('donate.paypal_cta') ?></sav-button>
        </article>
<?php endif; ?>
    </div>
</section>

<section class="wrap section">
    <header class="section-head"><h2><?= te('donate.other_title') ?></h2></header>
    <div class="ways">
<?php foreach (t_list('donate.other') as $way): $href = $links[$way['link']] ?? ''; if ($href === '') continue; ?>
        <a class="way glass" href="<?= e($href) ?>"<?= str_starts_with($href, '/') ? '' : ' target="_blank" rel="noopener"' ?> data-reveal>
            <sav-icon name="<?= e($way['icon']) ?>"></sav-icon>
            <h3><?= e($way['title']) ?></h3>
            <p><?= e($way['text']) ?></p>
        </a>
<?php endforeach; ?>
    </div>
</section>

<section class="wrap section--tight">
    <header class="section-head"><h2><?= te('donate.projects_title') ?></h2></header>
    <p class="projects">
<?php foreach ($projects as [$name, $url, $icon]): ?>
        <a class="project glass" href="<?= e($url) ?>" target="_blank" rel="noopener"><img src="<?= e($icon) ?>" alt="" width="32" height="32" loading="lazy"><?= e($name) ?></a>
<?php endforeach; ?>
    </p>
</section>
<?php require EA_ROOT . '/include/footer.php'; ?>
