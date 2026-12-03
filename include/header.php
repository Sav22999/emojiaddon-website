<?php
/**
 * Top of every public page: <head>, the background, the menu and the opening of <main>.
 * The page sets $page before including it:
 *   title · description · canonical (path) · menu (current item) · noindex · og_image · og_type · scripts · client · json_ld
 */

declare(strict_types=1);

$page = ($page ?? []) + [
    'title' => '',
    'description' => t('meta.description'),
    'canonical' => request_path(),
    'menu' => '',
    'noindex' => false,
    'og_image' => '/images/opengraph.png',
    'og_type' => 'website',
    'scripts' => [],
    'english_only' => false,
    'json_ld' => null,
];

send_security_headers();

$lang = current_lang();
$fullTitle = $page['title'] !== '' ? $page['title'] . ' — ' . t('meta.suffix') : t('meta.title');
$canonical = site_url($page['canonical']);
$ogImage = preg_match('#^https?://#', $page['og_image']) ? $page['og_image'] : site_url($page['og_image']);
$navItems = [
    'home' => ['/', t('nav.home')],
    'emojis' => ['/emojis/', t('nav.emojis')],
    'install' => ['/install/', t('nav.install')],
    'help' => ['/help/', t('nav.help')],
    'news' => ['/news/', t('nav.news')],
    'releases' => ['/release-notes/', t('nav.releases')],
    'donate' => ['/donate/', t('nav.donate')],
];
$clientData = [
    'lang' => $lang,
    'copied' => t('demo.copied'),
    'copyFailed' => t('demo.copy_failed'),
    'linkCopied' => t('common.link_copied'),
] + ($page['client'] ?? []);
?>
<!DOCTYPE html>
<html lang="<?= e($lang) ?>" dir="<?= e(t('dir')) ?>" class="sav-style-glass sav-theme-auto">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($fullTitle) ?></title>
    <meta name="description" content="<?= e($page['description']) ?>">
<?php if ($page['noindex']): ?>
    <meta name="robots" content="noindex">
<?php else: ?>
    <link rel="canonical" href="<?= e($canonical) ?>">
<?php if (i18n_multilingual() && !$page['english_only']): foreach (array_keys(EA_LANGS) as $navLang): ?>
    <link rel="alternate" hreflang="<?= e($navLang) ?>" href="<?= e($canonical . '?lang=' . $navLang) ?>">
<?php endforeach; ?>
    <link rel="alternate" hreflang="x-default" href="<?= e($canonical) ?>">
<?php endif; endif; ?>
    <meta property="og:site_name" content="Emoji add-on">
    <meta property="og:type" content="<?= e($page['og_type']) ?>">
    <meta property="og:title" content="<?= e($fullTitle) ?>">
    <meta property="og:description" content="<?= e($page['description']) ?>">
    <meta property="og:url" content="<?= e($canonical) ?>">
    <meta property="og:image" content="<?= e($ogImage) ?>">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="theme-color" content="#ffcc4d">
    <link rel="icon" href="/images/icon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/images/icon-180.png">
    <link rel="manifest" href="/site.webmanifest">
    <link rel="alternate" type="application/rss+xml" title="Emoji add-on" href="/feed/">
    <link rel="preload" href="/css/fonts/fredoka-latin.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="/css/fonts/nunito-latin.woff2" as="font" type="font/woff2" crossorigin>
    <script src="<?= e(asset('/js/theme.js')) ?>"></script>
    <link rel="stylesheet" href="<?= e(SAV_BASE) ?>sav.css" integrity="<?= e(SAV_CSS_SRI) ?>" crossorigin="anonymous">
    <link rel="stylesheet" href="<?= e(asset('/css/style.css')) ?>">
    <script src="<?= e(SAV_BASE) ?>sav.js" defer integrity="<?= e(SAV_JS_SRI) ?>" crossorigin="anonymous"></script>
    <script src="<?= e(asset('/js/script.js')) ?>" defer></script>
<?php foreach ($page['scripts'] as $navScript): ?>
    <script src="<?= e(asset($navScript)) ?>" defer></script>
<?php endforeach; ?>
    <script type="application/json" id="ea-data"><?= json_encode($clientData, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<?php if ($page['json_ld']): ?>
    <script type="application/ld+json"><?= json_encode($page['json_ld'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>
<?php endif; ?>
</head>
<body class="sav-base page-<?= e($page['menu'] !== '' ? $page['menu'] : 'plain') ?>">
<div class="backdrop" aria-hidden="true"></div>
<a class="skip-link" href="#main"><?= te('nav.skip') ?></a>
<?php if ($GLOBALS['ea_maintenance_bypass']): ?>
<div class="maintenance-banner" role="status"><?= te('common.maintenance_banner') ?></div>
<?php endif; ?>
<div class="site-header">
    <sav-header appearance="floating" align="center" label="<?= te('nav.label') ?>">
        <a slot="logo" href="/" class="brand"><img src="/images/icon.svg" width="30" height="30" alt=""><span>Emoji</span></a>
<?php foreach ($navItems as $navId => [$navHref, $navLabel]): ?>
        <a href="<?= e($navHref) ?>"<?= $page['menu'] === $navId ? ' aria-current="page"' : '' ?>><?= e($navLabel) ?></a>
<?php endforeach; ?>
<?php if (i18n_multilingual()): ?>
        <sav-dropdown slot="actions" placement="bottom-end" class="lang-menu" label="<?= te('nav.language') ?>">
            <sav-button slot="trigger" size="sm" appearance="ghost" variant="neutral" icon="globe" caret label="<?= te('nav.language') ?>"><?= e(strtoupper($lang)) ?></sav-button>
<?php foreach (EA_LANGS as $navLang => $navLangName): ?>
            <sav-menu-item value="<?= e($navLang) ?>" data-href="<?= e(lang_url($navLang)) ?>"<?= $navLang === $lang ? ' current' : '' ?>><?= e($navLangName) ?></sav-menu-item>
<?php endforeach; ?>
        </sav-dropdown>
<?php endif; ?>
        <sav-theme-choice slot="actions" icons-only size="sm" label="<?= te('nav.theme') ?>" class="theme-menu"></sav-theme-choice>
        <sav-button slot="actions" size="sm" href="/install/" icon="download" class="header-cta"><?= te('nav.get') ?></sav-button>
    </sav-header>
</div>
<?php if (setting_on('announcement_enabled') && setting('announcement_text') !== ''): ?>
<div class="announcement">
    <p>
        <sav-icon name="megaphone"></sav-icon>
        <span><?= e(setting('announcement_text')) ?></span>
<?php $announcementUrl = sanitize_url(setting('announcement_url'), ['https']); if ($announcementUrl !== '' && setting('announcement_label') !== ''): ?>
        <a href="<?= e($announcementUrl) ?>"><?= e(setting('announcement_label')) ?> <sav-icon name="arrow-right"></sav-icon></a>
<?php endif; ?>
    </p>
</div>
<?php endif; ?>
<main id="main">
<?php if ($page['english_only'] && $lang !== 'en'): ?>
    <p class="lang-notice wrap"><sav-icon name="languages"></sav-icon> <?= te('common.english_only') ?></p>
<?php endif; ?>
