<?php
/** SavEmojis Color: the emoji font of the add-on — what it is, downloads, every emoji of it, how to use it. */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/include/app.php';

const SAVEMOJIS_VERSION = '2.0.2';
const SAVEMOJIS_RELEASE = 'https://github.com/Sav22999/savemojis-color/releases/tag/' . SAVEMOJIS_VERSION;
const SAVEMOJIS_FILES = 'https://github.com/Sav22999/savemojis-color/releases/download/' . SAVEMOJIS_VERSION . '/';
const SAVEMOJIS_SOURCE = 'https://github.com/Sav22999/savemojis-color';

// the emojis of Unicode (the gallery shows the same ones; the font also has the skin tone swatches and the 26 flag letters)
$unicode = json_decode((string)@file_get_contents(EA_ROOT . '/emojis/data/unicode.json'), true) ?: [];
$count = number_format($unicode ? count($unicode) : 3963);
// file, label, what it is for, size
$downloads = [
    ['SavEmojisColor-' . SAVEMOJIS_VERSION . '-fonts.zip', t('font.dl_all'), t('font.dl_all_text'), 'package', true],
    ['SavEmojisColor.ttf', 'TTF', t('font.dl_ttf'), 'file-type', false],
    ['SavEmojisColor.otf', 'OTF', t('font.dl_otf'), 'file-type', false],
    ['SavEmojisColor.woff2', 'WOFF2', t('font.dl_woff2'), 'globe', false],
    ['SavEmojisColor-' . SAVEMOJIS_VERSION . '-svg.zip', 'SVG', t('font.dl_svg', ['count' => $count]), 'image', false],
];
$samples = ['😀', '🥳', '😍', '🦊', '🐧', '🍕', '🚀', '🌈', '❤️', '👍', '🎉', '🇮🇹'];

$page = [
    'title' => t('font.title'),
    'description' => t('font.description', ['count' => $count]),
    'canonical' => '/emojis/savemojis-color/',
    'menu' => 'emojis',
    'scripts' => ['/js/savemojis.js'],
    'client' => [
        'fontSearch' => t('font.search'),
        'fontNone' => t('font.none'),
        'fontCopied' => t('font.copied'),
        'fontCount' => t('font.count'),
        'fontSvg' => t('font.svg'),
        'fontSince' => t('font.since'),
    ],
    'breadcrumb' => [[t('emojis.title'), '/emojis/'], [t('font.title'), '/emojis/savemojis-color/']],
    'json_ld' => [
        '@context' => 'https://schema.org',
        '@type' => 'SoftwareApplication',
        'name' => 'SavEmojis Color',
        'applicationCategory' => 'DesignApplication',
        'operatingSystem' => 'Windows, macOS, Linux, Android, iOS, Web',
        'softwareVersion' => SAVEMOJIS_VERSION,
        'description' => t('font.description', ['count' => $count]),
        'downloadUrl' => SAVEMOJIS_RELEASE,
        'license' => 'https://openfontlicense.org',
        'isAccessibleForFree' => true,
        'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'EUR'],
        'author' => ['@id' => site_url('/') . '#author'],
    ],
];
require EA_ROOT . '/include/header.php';
?>
<header class="page-head wrap">
    <span class="eyebrow"><sav-icon name="palette"></sav-icon><?= te('font.eyebrow', ['version' => SAVEMOJIS_VERSION]) ?></span>
    <h1><?= te('font.title') ?></h1>
    <p class="lead"><?= te('font.lead', ['count' => $count]) ?></p>
    <p class="button-row page-repo"><sav-button size="sm" appearance="outline" variant="neutral" href="<?= e(SAVEMOJIS_SOURCE) ?>" target="_blank" rel="noopener"><span slot="prefix" class="bi bi-github"></span><?= te('font.repo') ?></sav-button></p>
    <nav class="filter" style="margin:1.5rem 0 0" aria-label="<?= te('emojis.title') ?>">
        <sav-button size="sm" pill appearance="outline" variant="neutral" href="/emojis/" icon="search"><?= te('emojis.tab_all') ?></sav-button>
        <sav-button size="sm" pill appearance="outline" variant="neutral" href="/emojis/events/" icon="calendar-days"><?= te('emojis.tab_events') ?></sav-button>
        <sav-button size="sm" pill appearance="outline" variant="neutral" href="/emojis/week/" icon="star"><?= te('emojis.tab_week') ?></sav-button>
        <sav-button size="sm" pill aria-current="page" href="/emojis/savemojis-color/" icon="palette"><?= te('emojis.tab_font') ?></sav-button>
        <sav-button size="sm" pill appearance="outline" variant="neutral" href="/emojis/savemojis-color/animated/" icon="sparkles"><?= te('emojis.tab_animated') ?></sav-button>
    </nav>
</header>

<section class="wrap section--tight">
    <div class="font-hero glass" data-reveal>
        <div class="font-samples" aria-hidden="true">
<?php foreach ($samples as $sample): ?>
            <span><?= emoji_img($sample, '', false) ?></span>
<?php endforeach; ?>
        </div>
        <div class="font-facts">
            <div><b><?= e($count) ?></b><span><?= te('font.fact_emojis') ?></span></div>
            <div><b>18.0</b><span><?= te('font.fact_unicode') ?></span></div>
            <div><b>6</b><span><?= te('font.fact_tones') ?></span></div>
            <div><b>OFL</b><span><?= te('font.fact_free') ?></span></div>
        </div>
    </div>
</section>

<?php $animatedCount = count(emoji_animated_index()['names']); if ($animatedCount > 0): ?>
<section class="wrap section--tight">
    <div class="font-animated glass" data-reveal>
        <div class="font-animated-row" aria-hidden="true">
<?php foreach (['😂', '😍', '🔥', '👍', '🎉'] as $sample): ?>
            <?= emoji_img_animated($sample, '', false) ?>
<?php endforeach; ?>
        </div>
        <div><h2><?= te('font.animated_title') ?></h2><p><?= te('font.animated_text', ['count' => (string)$animatedCount]) ?></p></div>
        <sav-button appearance="soft" href="/emojis/savemojis-color/animated/" icon="sparkles" icon-end="arrow-right"><?= te('font.animated_cta') ?></sav-button>
    </div>
</section>
<?php endif; ?>

<section class="wrap section--tight" id="download">
    <header class="section-head"><h2><?= te('font.download_title') ?></h2><p><?= te('font.download_lead') ?></p></header>
    <div class="font-downloads">
<?php foreach ($downloads as [$file, $label, $text, $icon, $main]): ?>
        <a class="font-download glass<?= $main ? ' font-download--main' : '' ?>" href="<?= e(SAVEMOJIS_FILES . $file) ?>" rel="noopener">
            <sav-icon name="<?= e($icon) ?>"></sav-icon>
            <span><b><?= e($label) ?></b><small><?= e($text) ?></small></span>
            <sav-icon name="download" class="font-download-arrow"></sav-icon>
        </a>
<?php endforeach; ?>
    </div>
    <p class="font-note"><?= t('font.download_note', ['release' => '<a href="' . e(SAVEMOJIS_RELEASE) . '" target="_blank" rel="noopener">GitHub</a>', 'source' => '<a href="' . e(SAVEMOJIS_SOURCE) . '" target="_blank" rel="noopener">' . te('font.source') . '</a>']) ?></p>
</section>

<section class="wrap section--tight">
    <div class="font-columns">
        <article class="glass sem-card">
            <h3><sav-icon name="sparkles"></sav-icon><?= te('font.style_title') ?></h3>
            <p><?= te('font.style_text') ?></p>
        </article>
        <article class="glass sem-card">
            <h3><sav-icon name="monitor-smartphone"></sav-icon><?= te('font.works_title') ?></h3>
            <ul>
                <li><?= t('font.works_colr0') ?></li>
                <li><?= t('font.works_colr1') ?></li>
                <li><?= t('font.works_svg') ?></li>
            </ul>
        </article>
        <article class="glass sem-card">
            <h3><sav-icon name="scale"></sav-icon><?= te('font.licence_title') ?></h3>
            <p><?= t('font.licence_text') ?></p>
            <p><?= te('font.ai_note') ?></p>
        </article>
    </div>
</section>

<section class="wrap section--tight" id="use">
    <header class="section-head"><h2><?= te('font.use_title') ?></h2></header>
    <div class="font-columns">
        <article class="glass sem-card">
            <h3><sav-icon name="laptop"></sav-icon><?= te('font.use_computer') ?></h3>
            <ul>
                <li><?= t('font.use_windows') ?></li>
                <li><?= t('font.use_mac') ?></li>
                <li><?= t('font.use_linux') ?></li>
            </ul>
        </article>
        <article class="glass sem-card sem-card--wide">
            <h3><sav-icon name="code"></sav-icon><?= te('font.use_web') ?></h3>
            <sav-code-block language="css" filename="style.css">@font-face {
    font-family: 'SavEmojis Color';
    src: url('SavEmojisColor.woff2') format('woff2');
}
.emoji {
    font-family: 'SavEmojis Color', 'Apple Color Emoji',
                 'Segoe UI Emoji', 'Noto Color Emoji', sans-serif;
}</sav-code-block>
        </article>
        <article class="glass sem-card">
            <h3><sav-icon name="puzzle"></sav-icon><?= te('font.use_addon') ?></h3>
            <p><?= t('font.use_addon_text') ?></p>
        </article>
    </div>
</section>

<section class="wrap section--tight" id="all">
    <header class="section-head"><h2><?= te('font.all_title', ['count' => $count]) ?></h2><p><?= te('font.all_lead') ?></p></header>
    <div class="font-toolbar">
        <sav-input type="search" icon="search" placeholder="<?= te('font.search') ?>" label="<?= te('font.search') ?>" data-font-search></sav-input>
        <label class="font-size"><sav-icon name="zoom-in"></sav-icon><input type="range" min="28" max="96" value="44" data-font-size aria-label="<?= te('font.size') ?>"></label>
        <span class="font-count" data-font-count aria-live="polite"></span>
    </div>
    <div class="font-gallery" data-font-gallery><noscript><p><?= te('font.noscript') ?></p></noscript></div>
    <sav-dialog data-font-dialog label="SavEmojis Color">
        <div class="font-detail" data-font-detail></div>
    </sav-dialog>
</section>
<?php require EA_ROOT . '/include/footer.php'; ?>
