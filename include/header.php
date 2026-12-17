<?php
/**
 * Top of every public page: <head>, the background, the menu and the opening of <main>.
 * The page sets $page before including it:
 *   title · description · canonical (path) · menu (current item) · noindex · og_image · og_type · scripts · client · json_ld
 */

declare(strict_types=1);

require_once EA_ROOT . '/include/emoji-data.php';

$page = ($page ?? []) + [
    'title' => '',
    'description' => t('meta.description'),
    'canonical' => request_path(),
    'menu' => '',
    'noindex' => false,
    'og_image' => '/images/opengraph.jpg',
    'og_type' => 'website',
    'scripts' => [],
    'english_only' => false,
    'json_ld' => null,
    'og_image_alt' => '',
    'breadcrumb' => [],          // [[name, path], ...] after Home: BreadcrumbList for search engines
];

send_security_headers();

$lang = current_lang();
$fullTitle = $page['title'] !== '' ? $page['title'] . ' — ' . t('meta.suffix') : t('meta.title');
$canonical = site_url($page['canonical']);
$ogImage = preg_match('#^https?://#', $page['og_image']) ? $page['og_image'] : site_url($page['og_image']);
$ogDefault = $page['og_image'] === '/images/opengraph.jpg';
$ogAlt = $page['og_image_alt'] !== '' ? $page['og_image_alt'] : t('meta.og_alt');
// structured data shared by every page: the site (with its emoji search) and its author, plus the page's own and its path
$jsonLd = [
    ['@context' => 'https://schema.org', '@type' => 'WebSite', '@id' => site_url('/') . '#website', 'name' => 'Emoji add-on',
     'url' => site_url('/'), 'inLanguage' => $lang, 'publisher' => ['@id' => site_url('/') . '#author'],
     'potentialAction' => ['@type' => 'SearchAction', 'target' => site_url('/emojis/') . '?q={search_term_string}',
                           'query-input' => 'required name=search_term_string']],
    ['@context' => 'https://schema.org', '@type' => 'Person', '@id' => site_url('/') . '#author', 'name' => 'Saverio Morelli',
     'url' => 'https://www.saveriomorelli.com', 'sameAs' => array_values(array_filter([setting('github_url') !== '' ? 'https://github.com/Sav22999' : '',
        setting('linkedin_url'), setting('instagram_url')]))],
];
if ($page['json_ld']) {
    $jsonLd[] = $page['json_ld'];
}
if ($page['breadcrumb']) {
    $crumbs = array_merge([[t('nav.home'), '/']], $page['breadcrumb']);
    $jsonLd[] = ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => array_map(
        static fn($i, $c) => ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $c[0], 'item' => site_url($c[1])],
        array_keys($crumbs), $crumbs)];
}
$navItems = [
    'home' => ['/', t('nav.home')],
    'emojis' => ['/emojis/', t('nav.emojis')],
    'install' => ['/install/', t('nav.install')],
    'help' => ['/help/', t('nav.help')],
    'news' => ['/news/', t('nav.news')],
    'donate' => ['/donate/', t('nav.donate')],
];
$clientData = [
    'lang' => $lang,
    'copied' => t('demo.copied'),
    'copyFailed' => t('demo.copy_failed'),
    'linkCopied' => t('common.link_copied'),
    'svgQuery' => twemoji_query(), // "?v=1.3" for the SVGs of the emojis drawn by the scripts
    // SavEmojis Color Animated: the emojis that have a picture that moves (js/emoji-engine.js, img(…, animated))
    'animated' => ['names' => emoji_animated_index()['names'], 'version' => (string)emoji_animated_index()['version']],
    // the search box of the header (js/search.js): the emojis of the add-on and the pages of the site
    'search' => [
        'emojiData' => asset('/emojis/data/' . emoji_data_lang() . '.json'),
        'index' => '/api/search/?hl=' . rawurlencode($lang),
        'hint' => t('search.hint'),
        'emojis' => t('search.emojis'),
        'pages' => t('search.pages'),
        'allEmojis' => t('search.all_emojis'),
        'allEmojisOne' => t('search.all_emojis_one'),
        'none' => t('search.none'),
        'copied' => t('search.copied'),
        'shortcutMac' => t('search.shortcut_mac'),
        'kinds' => t_list('search.kinds'),
    ],
] + ($page['client'] ?? []);
// every page has the search box, so the emoji engine too (before the scripts of the page that use it)
$pageScripts = array_values(array_unique(array_merge(['/js/emoji-engine.js'], $page['scripts'], ['/js/search.js'])));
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
    <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1">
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
<?php if ($ogDefault): ?>
    <meta property="og:image:type" content="image/jpeg">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
<?php endif; ?>
    <meta property="og:image:alt" content="<?= e($ogAlt) ?>">
    <meta property="og:locale" content="<?= e(str_replace('-', '_', t('locale'))) ?>">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= e($fullTitle) ?>">
    <meta name="twitter:description" content="<?= e($page['description']) ?>">
    <meta name="twitter:image" content="<?= e($ogImage) ?>">
    <meta name="twitter:image:alt" content="<?= e($ogAlt) ?>">
    <meta name="author" content="Saverio Morelli">
    <meta name="application-name" content="Emoji">
    <meta name="apple-mobile-web-app-title" content="Emoji">
    <meta name="theme-color" content="#ffcc4d">
    <link rel="icon" href="/favicon.ico" sizes="32x32">
    <link rel="icon" href="/images/icon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/images/icon-180.png">
    <link rel="manifest" href="/site.webmanifest">
    <link rel="alternate" type="application/rss+xml" title="Emoji add-on" href="/feed/">
    <link rel="alternate" type="text/markdown" title="Emoji add-on for AI assistants" href="/llms.txt">
    <link rel="preload" href="/css/fonts/fredoka-latin.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="/css/fonts/nunito-latin.woff2" as="font" type="font/woff2" crossorigin>
    <script src="<?= e(asset('/js/theme.js')) ?>"></script>
    <link rel="stylesheet" href="<?= e(SAV_BASE) ?>sav.css" integrity="<?= e(SAV_CSS_SRI) ?>" crossorigin="anonymous">
    <link rel="stylesheet" href="<?= e(asset('/css/style.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('/images/brand/credit.css')) ?>">
    <script src="<?= e(SAV_BASE) ?>sav.js" defer integrity="<?= e(SAV_JS_SRI) ?>" crossorigin="anonymous"></script>
    <script src="<?= e(asset('/js/script.js')) ?>" defer></script>
<?php foreach ($pageScripts as $navScript): ?>
    <script src="<?= e(asset($navScript)) ?>" defer></script>
<?php endforeach; ?>
    <script type="application/json" id="ea-data"><?= json_encode($clientData, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
    <script type="application/ld+json"><?= json_encode(count($jsonLd) === 1 ? $jsonLd[0] : ['@context' => 'https://schema.org', '@graph' => array_map(static function ($item) { unset($item['@context']); return $item; }, $jsonLd)], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>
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
        <sav-button slot="actions" size="sm" appearance="outline" variant="neutral" icon="search" class="header-search" data-search-open label="<?= te('search.label') ?>"><span class="header-search-text"><?= te('search.open') ?></span><kbd class="header-search-key" data-search-key><?= te('search.shortcut') ?></kbd></sav-button>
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
<sav-dialog class="search-dialog" data-search label="<?= te('search.label') ?>" style="--width: 40rem">
    <sav-input type="search" data-search-input placeholder="<?= te('search.placeholder') ?>" enterkeyhint="search" autocomplete="off" spellcheck="false">
        <sav-icon slot="prefix" name="search"></sav-icon>
    </sav-input>
    <div class="search-results" data-search-results aria-live="polite"><p class="search-hint"><?= te('search.hint') ?></p></div>
</sav-dialog>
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
