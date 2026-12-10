<?php
/** SavEmojis Color Animated: the smileys, animals, hands, food, flags, symbols and objects of SavEmojis Color, moving — its downloads, how to use them. */

declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/include/app.php';

const SAVEMOJIS_REPO = 'https://github.com/Sav22999/savemojis-color';
const SAVEMOJIS_ANIMATED_SOURCE = 'https://github.com/Sav22999/savemojis-color/tree/main/animated';

$index = emoji_animated_index();
$unicode = json_decode((string)@file_get_contents(EA_ROOT . '/emojis/data/unicode.json'), true) ?: [];
// file name -> the emoji and its name, in the order of Unicode
$order = array_flip(array_keys($unicode));
// the files are named without the variation selectors (30-20e3 is 0️⃣, U+0030 U+FE0F U+20E3): found by the emoji without them
$bare = [];
foreach (array_keys($unicode) as $k) {
    $bare[str_replace("\u{FE0F}", '', (string)$k)] ??= (string)$k;
}
$items = [];
foreach ($index['names'] as $name) {
    $emoji = implode('', array_map(static fn($hex) => mb_chr((int)hexdec($hex)), explode('-', $name)));
    $key = isset($unicode[$emoji]) ? $emoji : ($bare[str_replace("\u{FE0F}", '', $emoji)] ?? null);
    $items[] = [
        'file' => $name,
        'emoji' => $key ?? $emoji,
        'name' => $key !== null ? ucfirst((string)$unicode[$key][0]) : $emoji,
        'codes' => $key !== null ? 'U+' . str_replace(' ', ' U+', (string)$unicode[$key][4]) : '',
        'order' => $key !== null ? $order[$key] : PHP_INT_MAX,
    ];
}
usort($items, static fn($a, $b) => $a['order'] <=> $b['order']);
$count = count($items);
$version = (string)$index['version'];
$file = static fn(string $kind, string $name): string => emoji_animated_file($kind, $name, $version);

$page = [
    'title' => t('animated.title'),
    'description' => t('animated.description', ['count' => (string)$count]),
    'canonical' => '/emojis/savemojis-color/animated/',
    'menu' => 'emojis',
    'scripts' => ['/js/animated.js'],
    'client' => ['animatedPause' => t('animated.pause'), 'animatedPlay' => t('animated.play')],
    'breadcrumb' => [[t('emojis.title'), '/emojis/'], [t('font.title'), '/emojis/savemojis-color/'],
                     [t('animated.title'), '/emojis/savemojis-color/animated/']],
    'json_ld' => [
        '@context' => 'https://schema.org',
        '@type' => 'ImageGallery',
        'name' => t('animated.title'),
        'description' => t('animated.description', ['count' => (string)$count]),
        'url' => site_url('/emojis/savemojis-color/animated/'),
        'license' => 'https://creativecommons.org/licenses/by/4.0/',
        'author' => ['@id' => site_url('/') . '#author'],
        'isPartOf' => ['@id' => site_url('/') . '#website'],
    ],
];
require EA_ROOT . '/include/header.php';
?>
<header class="page-head wrap">
    <span class="eyebrow"><sav-icon name="sparkles"></sav-icon><?= te('animated.eyebrow', ['count' => (string)$count]) ?></span>
    <h1><?= te('animated.title') ?></h1>
    <p class="lead"><?= te('animated.lead') ?></p>
    <p class="button-row page-repo"><sav-button size="sm" appearance="outline" variant="neutral" href="<?= e(SAVEMOJIS_REPO) ?>" target="_blank" rel="noopener"><span slot="prefix" class="bi bi-github"></span><?= te('font.repo') ?></sav-button></p>
    <nav class="filter" style="margin:1.5rem 0 0" aria-label="<?= te('emojis.title') ?>">
        <sav-button size="sm" pill appearance="outline" variant="neutral" href="/emojis/" icon="search"><?= te('emojis.tab_all') ?></sav-button>
        <sav-button size="sm" pill appearance="outline" variant="neutral" href="/emojis/events/" icon="calendar-days"><?= te('emojis.tab_events') ?></sav-button>
        <sav-button size="sm" pill appearance="outline" variant="neutral" href="/emojis/week/" icon="star"><?= te('emojis.tab_week') ?></sav-button>
        <sav-button size="sm" pill appearance="outline" variant="neutral" href="/emojis/savemojis-color/" icon="palette"><?= te('emojis.tab_font') ?></sav-button>
        <sav-button size="sm" pill aria-current="page" href="/emojis/savemojis-color/animated/" icon="sparkles"><?= te('emojis.tab_animated') ?></sav-button>
    </nav>
</header>

<section class="wrap section--tight">
    <div class="font-hero glass" data-reveal>
        <div class="font-samples anim-samples" aria-hidden="true">
<?php foreach (array_slice($items, 0, 12) as $item): ?>
            <span><img class="tw tw--animated" src="<?= e($file('svg', $item['file'])) ?>" data-still="<?= e(twemoji_url($item['emoji'])) ?>" alt="" draggable="false" decoding="async"></span>
<?php endforeach; ?>
        </div>
        <div class="font-facts">
            <div><b><?= e((string)$count) ?></b><span><?= te('animated.fact_emojis') ?></span></div>
            <div><b>3</b><span><?= te('animated.fact_formats') ?></span></div>
            <div><b>4.8</b><span><?= te('animated.fact_loop') ?></span></div>
            <div><b>CC BY</b><span><?= te('animated.fact_free') ?></span></div>
        </div>
    </div>
</section>

<section class="wrap section--tight" id="all">
    <header class="section-head anim-head">
        <div><h2><?= te('animated.gallery_title') ?></h2><p><?= te('animated.gallery_lead') ?></p></div>
        <sav-button size="sm" appearance="outline" variant="neutral" icon="pause" data-anim-toggle><?= te('animated.pause') ?></sav-button>
    </header>
    <div class="anim-grid" data-copy-emojis>
<?php foreach ($items as $item): ?>
        <figure class="anim-card glass" id="<?= e($item['file']) ?>">
            <button type="button" class="anim-picture" data-emoji="<?= e($item['emoji']) ?>" title="<?= te('animated.copy', ['emoji' => $item['emoji']]) ?>" aria-label="<?= te('animated.copy', ['emoji' => $item['name']]) ?>">
                <img class="tw tw--animated" src="<?= e($file('svg', $item['file'])) ?>" data-still="<?= e(twemoji_url($item['emoji'])) ?>" width="96" height="96" alt="<?= e($item['emoji']) ?>" loading="lazy" decoding="async" draggable="false">
            </button>
            <figcaption><b><?= e($item['name']) ?></b><code><?= e($item['codes']) ?></code></figcaption>
            <div class="anim-files">
<?php foreach (['svg' => 'SVG', 'webp' => 'WebP', 'gif' => 'GIF'] as $kind => $label): ?>
                <a href="<?= e($file($kind, $item['file'])) ?>" download="<?= e('savemojis-' . $item['file'] . '.' . $kind) ?>" aria-label="<?= te('animated.download', ['name' => $item['name'], 'format' => $label]) ?>"><sav-icon name="download"></sav-icon><?= e($label) ?></a>
<?php endforeach; ?>
            </div>
        </figure>
<?php endforeach; ?>
    </div>
    <p class="font-note"><?= te('animated.more') ?></p>
</section>

<section class="wrap section--tight" id="use">
    <header class="section-head"><h2><?= te('animated.use_title') ?></h2></header>
    <div class="font-columns">
        <article class="glass sem-card sem-card--wide">
            <h3><sav-icon name="code"></sav-icon><?= te('animated.use_web') ?></h3>
            <p><?= te('animated.use_web_text') ?></p>
            <sav-code-block language="html" filename="index.html">&lt;img src="1f602.svg" width="64" height="64" alt="😂"&gt;</sav-code-block>
        </article>
        <article class="glass sem-card">
            <h3><sav-icon name="message-circle"></sav-icon><?= te('animated.use_chat') ?></h3>
            <p><?= te('animated.use_chat_text') ?></p>
        </article>
        <article class="glass sem-card">
            <h3><sav-icon name="type"></sav-icon><?= te('animated.use_text') ?></h3>
            <p><?= te('animated.use_text_text') ?></p>
        </article>
        <article class="glass sem-card sem-card--wide">
            <h3><sav-icon name="scale"></sav-icon><?= te('font.licence_title') ?></h3>
            <p><?= t('animated.licence', ['source' => '<a href="' . e(SAVEMOJIS_ANIMATED_SOURCE) . '" target="_blank" rel="noopener">' . te('font.source') . '</a>']) ?></p>
            <p><?= te('animated.ai_note') ?></p>
        </article>
    </div>
    <p class="button-row" style="margin-top:1.5rem">
        <sav-button appearance="soft" href="/emojis/savemojis-color/" icon="palette" icon-end="arrow-right"><?= te('animated.back') ?></sav-button>
    </p>
</section>
<?php require EA_ROOT . '/include/footer.php'; ?>
