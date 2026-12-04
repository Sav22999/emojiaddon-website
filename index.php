<?php
/** Home page. */

declare(strict_types=1);

require_once __DIR__ . '/include/app.php';
require_once EA_ROOT . '/include/events.php';
require_once EA_ROOT . '/include/emoji-week.php';

$facts = addon_facts();
$latestRelease = posts_find(['type' => 'release', 'limit' => 1])[0] ?? null;
$latestNews = posts_find(['type' => ['news', 'help'], 'limit' => 3]);
$events = events_on_home();
$event = $events[0] ?? null;
$week = emoji_week_current();

// features: the four big ones first, then the others
$wide = ['search', 'insert', 'custom', 'safe'];
$features = t_list('home.features');
usort($features, static fn($a, $b) => (in_array($a['id'], $wide, true) ? 0 : 1) <=> (in_array($b['id'], $wide, true) ? 0 : 1));
$featureVars = ['{languages}' => e($facts['languages']), '{standard}' => e($facts['emoji_standard']), '{crowdin}' => e(setting('crowdin_url')), '{github}' => e(setting('github_url'))];

$page = [
    'canonical' => '/',
    'menu' => 'home',
    'scripts' => ['/js/emoji-engine.js', '/js/demo.js'],
    'client' => [
        'emojiData' => asset('/emojis/data/' . emoji_data_lang() . '.json'),
        'demoWords' => t_list('demo.words'),
        'demoRecent' => ['🥰', '😍', '😜', '😆'],
        'demoHint' => t('demo.hint'),
        'demoNoResults' => t('demo.no_results', ['count' => rtrim($facts['emojis'], '+')]),
        'demoSettings' => t('demo.settings_toast'),
        'demoError' => t('demo.error'),
        'demoCount' => t('demo.count'),
        'demoCountOne' => t('demo.count_one'),
    ],
    'json_ld' => [
        '@context' => 'https://schema.org',
        '@type' => 'SoftwareApplication',
        'name' => 'Emoji',
        'applicationCategory' => 'BrowserApplication',
        'operatingSystem' => 'Firefox, Chrome, Edge, Opera, Thunderbird',
        'softwareVersion' => $facts['version'],
        'url' => site_url('/'),
        'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'EUR'],
        'author' => ['@id' => site_url('/') . '#author'],
        'description' => t('meta.description'),
        'image' => site_url('/images/icon-512.png'),
        'screenshot' => array_map(static fn($i) => site_url("/images/screenshots/$i.png"), [1, 2, 3, 4]),
        'installUrl' => array_values(array_filter([setting('firefox_url'), setting('chrome_url'), setting('edge_url')])),
        'featureList' => ['Search every emoji by keyword, colour or gender', 'Copy or insert an emoji with one click',
                          'Skin tones', 'Most used emojis', 'Emoji styles: SavEmojis Color, Twemoji, Noto Color Emoji, OpenMoji',
                          'Light and dark theme', 'Translated into 30+ languages', 'No data collected'],
        'isAccessibleForFree' => true,
        'license' => 'https://www.mozilla.org/MPL/2.0/',
        'codeRepository' => setting('github_url'),
    ],
];
require EA_ROOT . '/include/header.php';
?>
<section class="hero wrap">
    <div class="hero-copy">
        <span class="eyebrow"><?= te('home.eyebrow') ?></span>
        <h1><?= t('home.title') ?></h1>
        <p class="lead"><?= t('home.lead') ?></p>
        <div class="button-row">
            <?= install_button() ?>
            <sav-button size="lg" appearance="outline" variant="neutral" href="/emojis/" icon="search"><?= te('home.browse') ?></sav-button>
        </div>
        <p class="trust">
            <sav-rating value="<?= e((string)round((float)$facts['rating'])) ?>" readonly aria-label="<?= te('common.rating', ['rating' => $facts['rating']]) ?>"></sav-rating>
            <span><?= t('home.trust', ['users' => e($facts['users']), 'rating' => e($facts['rating'])]) ?></span>
<?php if (setting_on('firefox_recommended')): ?>
            <span class="pill"><sav-icon name="award"></sav-icon><?= te('common.recommended_firefox') ?></span>
<?php endif; ?>
        </p>
    </div>
    <div class="hero-stage">
        <div class="popup-wrap">
        <div class="hero-float" aria-hidden="true">
            <span class="orb"><?= emoji_img_animated('😍') ?></span><span class="orb"><?= emoji_img_animated('🎉') ?></span><span class="orb"><?= emoji_img('🦊') ?></span><span class="orb"><?= emoji_img_animated('👍') ?></span><span class="orb"><?= emoji_img('🌈') ?></span>
        </div>
        <div class="popup-frame glass" role="img" aria-label="<?= te('demo.label') ?>">
        <div class="popup" data-demo="readonly" inert>
            <div class="popup-bar">
                <label class="popup-search">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                    <input type="search" placeholder="<?= te('demo.placeholder') ?>" readonly tabindex="-1">
                    <svg class="popup-clear" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" aria-hidden="true" hidden><path d="M18 6 6 18M6 6l12 12"/></svg>
                </label>
                <span class="popup-icon" data-demo-trash><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6M10 11v6M14 11v6"/></svg></span>
                <span class="popup-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/></svg></span>
            </div>
            <div class="popup-tabs">
                <span class="popup-tab" aria-selected="true">🕒</span>
            </div>
            <div class="popup-grid">
<?php foreach (['🥰', '😍', '😜', '😆'] as $emoji): ?>
                <span class="popup-emoji"><?= $emoji ?></span>
<?php endforeach; ?>
            </div>
            <p class="popup-status"><span class="popup-preview"></span><strong><?= te('demo.hint') ?></strong><span class="popup-brand"><img src="/images/icon.svg" alt="" width="16" height="16">Emoji <?= e($facts['version']) ?></span></p>
        </div>
        </div>
        </div>
        <p class="demo-try">
            <span><?= te('demo.caption') ?></span>
            <sav-button size="sm" pill appearance="soft" variant="neutral" href="/emojis/" icon-end="arrow-right"><?= te('demo.try') ?></sav-button>
        </p>
    </div>
</section>

<?php if ($event): ?>
<section class="wrap section--tight">
    <div class="season glass" data-reveal>
        <span class="orb" aria-hidden="true"><?= emoji_img($event['icon'], '', false) ?></span>
        <div class="season-text">
            <p class="meta"><?= event_badge($event) ?> <time class="footnote"><?= e(event_day_label($event)) ?></time></p>
            <h2><?= e($event['title']) ?></h2>
            <p><?= te('events.banner_text') ?></p>
        </div>
        <div class="season-emojis" data-copy-emojis>
<?php foreach (array_slice($event['emoji_list'], 0, 12) as $emoji): $name = emoji_index()[$emoji][0] ?? ''; ?>
            <button type="button" class="chip-emoji" title="<?= e($name) ?>" aria-label="<?= e($name) ?>" data-emoji="<?= e($emoji) ?>"><?= emoji_img($emoji) ?></button>
<?php endforeach; ?>
        </div>
        <div class="season-more">
            <sav-button appearance="soft" href="/emojis/events/<?= e($event['slug']) ?>/" icon-end="arrow-right"><?= te('events.see_all') ?></sav-button>
<?php foreach (array_slice($events, 1, 3) as $other): ?>
            <a class="pill" href="/emojis/events/<?= e($other['slug']) ?>/"><?= emoji_img($other['icon'], 'inline') ?><?= e($other['title']) ?></a>
<?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<?php if ($week): ?>
<section class="wrap section--tight"<?= $event ? ' style="padding-top:0"' : '' ?>>
    <div class="week-banner glass" data-reveal>
        <span class="orb" aria-hidden="true"><?= emoji_img_animated((string)$week['emoji'], '', false) ?></span>
        <div class="week-banner-text">
            <p class="meta"><span class="tag tag--news"><?= te('week.title') ?></span></p>
            <h2><?= e($week['title']) ?></h2>
            <p><?= te('week.home_text') ?></p>
        </div>
        <sav-button appearance="soft" href="/emojis/week/" icon-end="arrow-right"><?= te('week.home_cta') ?></sav-button>
    </div>
</section>
<?php endif; ?>

<section class="wrap section--tight">
    <div class="stats glass" data-reveal>
        <p class="stat"><b><?= e($facts['users']) ?></b><span><?= te('home.stats.users') ?></span></p>
        <p class="stat"><b><?= e($facts['rating']) ?><small>/5</small></b><span><?= te('home.stats.rating') ?></span></p>
        <p class="stat"><b><?= e($facts['emojis']) ?></b><span><?= te('home.stats.emojis') ?></span></p>
        <p class="stat"><b><?= e($facts['languages']) ?></b><span><?= te('home.stats.languages') ?></span></p>
    </div>
    <p class="footnote" style="margin-top:.6rem"><?= te('common.footnote_users') ?></p>
</section>

<section class="wrap section" id="main-features">
    <header class="section-head section-head--center">
        <span class="eyebrow"><?= te('home.features_eyebrow') ?></span>
        <h2><?= te('home.features_title') ?></h2>
        <p><?= te('home.features_lead') ?></p>
    </header>
    <div class="features">
<?php foreach ($features as $feature): $isWide = in_array($feature['id'], $wide, true); ?>
        <article class="feature glass<?= $isWide ? ' feature--wide' : '' ?>" data-reveal>
            <span class="orb" aria-hidden="true"><?= emoji_img($feature['emoji']) ?></span>
            <div>
                <h3><?= e($feature['title']) ?></h3>
                <p><?= strtr($feature['text'], $featureVars) ?></p>
<?php if ($feature['id'] === 'search'): ?>
                <p class="feature-extra">
<?php foreach (t_list('demo.try_words') as $word): ?>
                    <sav-button size="sm" pill appearance="outline" variant="neutral" href="/emojis/?q=<?= e(rawurlencode($word)) ?>"><?= e($word) ?></sav-button>
<?php endforeach; ?>
                </p>
<?php endif; ?>
            </div>
        </article>
<?php endforeach; ?>
    </div>
    <p class="footnote" style="margin-top:1rem"><?= te('home.features_note') ?></p>
</section>

<section class="wrap section">
    <div class="shots">
        <header class="section-head">
            <span class="eyebrow"><?= te('home.shots_eyebrow') ?></span>
            <h2><?= te('home.shots_title') ?></h2>
            <p><?= te('home.shots_lead') ?></p>
            <p class="button-row" style="margin-top:1.5rem"><sav-button appearance="soft" href="/install/" icon="download"><?= te('nav.get') ?></sav-button></p>
        </header>
        <div class="shots-frame glass" data-reveal>
            <sav-carousel label="<?= te('home.shots_label') ?>" loop autoplay="6000">
<?php foreach (t_list('home.shots') as $index => $alt): ?>
                <sav-slide src="/images/screenshots/<?= $index + 1 ?>.png" alt="<?= e($alt) ?>" ratio="16:10"></sav-slide>
<?php endforeach; ?>
            </sav-carousel>
        </div>
    </div>
</section>

<?php if ($latestRelease || $latestNews): ?>
<section class="wrap section">
    <header class="section-head">
        <span class="eyebrow"><?= te('home.news_eyebrow') ?></span>
        <h2><?= te('home.news_title') ?></h2>
    </header>
    <div class="latest">
<?php if ($latestRelease): ?>
        <article class="release-card glass" data-reveal>
            <header>
                <?= version_tile($latestRelease['version']) ?>
                <div>
                    <span class="tag"><?= te('home.latest_release') ?></span>
                    <h3><a href="<?= e(post_url($latestRelease)) ?>"><?= e($latestRelease['title']) ?></a></h3>
                    <time datetime="<?= e(substr($latestRelease['published_at'], 0, 10)) ?>"><?= e(format_date($latestRelease['published_at'])) ?></time>
                </div>
            </header>
            <div class="prose prose--compact"><?= twemojify($latestRelease['content']) ?></div>
            <footer class="button-row">
                <sav-button appearance="soft" href="/news/?type=release" icon-end="arrow-right"><?= te('home.all_releases') ?></sav-button>
            </footer>
        </article>
<?php endif; ?>
        <div class="post-list">
<?php foreach ($latestNews as $post): ?>
            <?= post_card($post) ?>
<?php endforeach; ?>
            <p><sav-button appearance="ghost" variant="neutral" href="/news/" icon-end="arrow-right"><?= te('home.all_news') ?></sav-button></p>
        </div>
    </div>
</section>
<?php endif; ?>

<section class="wrap section">
    <div class="duo">
        <div class="band band--pink glass" data-reveal>
            <span class="orb" aria-hidden="true"><?= emoji_img('💌') ?></span>
            <div>
                <h2><?= te('home.newsletter_title') ?></h2>
                <p><?= te('home.newsletter_text') ?></p>
                <sav-button href="/newsletter/" icon="mail"><?= te('home.newsletter_cta') ?></sav-button>
            </div>
        </div>
        <div class="band band--yellow glass" data-reveal>
            <span class="orb" aria-hidden="true"><?= emoji_img('☕') ?></span>
            <div>
                <h2><?= te('home.donate_title') ?></h2>
                <p><?= te('home.donate_text') ?></p>
                <sav-button href="/donate/" icon="heart"><?= te('home.donate_cta') ?></sav-button>
            </div>
        </div>
    </div>
</section>
<?php require EA_ROOT . '/include/footer.php'; ?>
