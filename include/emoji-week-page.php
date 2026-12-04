<?php
/**
 * The page of an emoji of the week. emojis/week/index.php (this week) and route.php (/emojis/week/2026-w48/) set
 * $entry (a week from emoji_week_prepare(), or null when there is none yet), $isCurrent and $canonical first.
 */

declare(strict_types=1);

/** @var ?array $entry */
/** @var bool $isCurrent */
/** @var string $canonical */

$currentWeek = emoji_week_id();
$isIndex = $canonical === '/emojis/week/';
$info = $entry['info'] ?? null;
$pictures = $entry ? emoji_font_pictures((string)$entry['emoji'], true) : [];
$shortcut = $entry ? emoji_shortcut((string)$entry['emoji']) : ['alias' => null, 'keywords' => []];
[$sinceYear, $sinceLabel] = $info ? unicode_since($info['version']) : [null, ''];
$curiosity = trim((string)($entry['curiosity'] ?? ''));

// the past weeks: all of them on /emojis/week/, the latest others on the page of a week
$archive = emoji_week_list($currentWeek);
$newer = $older = null;
if ($entry && !$isIndex) {
    $archive = array_slice(array_values(array_filter($archive, static fn($other) => $other['week'] !== $entry['week'])), 0, 6);
    $older = emoji_week_list($entry['week'], null, 1)[0] ?? null;
    $between = emoji_week_list(emoji_week_shift($currentWeek, 1), $entry['week']);
    $newer = $between ? end($between) : null;
}

$weekShort = $entry ? t('week.week_short', ['number' => (string)$entry['number'], 'year' => (string)$entry['year']]) : '';
if ($entry && !$isIndex) {
    $title = t('week.page_title', ['name' => $entry['title'], 'number' => (string)$entry['number'], 'year' => (string)$entry['year']]);
} else {
    $title = t('week.title') . ($entry ? ': ' . $entry['title'] : '');
}
$description = $curiosity !== '' ? excerpt($curiosity, 160)
    : ($entry ? t('week.page_description', ['name' => $entry['title'], 'emoji' => $entry['emoji'], 'dates' => $entry['dates']]) : t('week.description'));
$breadcrumb = [[t('nav.emojis'), '/emojis/'], [t('week.title'), '/emojis/week/']];
if ($entry && !$isIndex) {
    $breadcrumb[] = [$weekShort, $entry['url']];
}

$page = [
    'title' => $title,
    'description' => $description,
    'canonical' => $canonical,
    'menu' => 'emojis',
    'og_type' => 'article',
    'breadcrumb' => $breadcrumb,
    'json_ld' => $entry ? array_filter([
        '@context' => 'https://schema.org', '@type' => 'WebPage', 'name' => $title, 'description' => $description,
        'url' => site_url($canonical), 'datePublished' => gmdate('Y-m-d', $entry['monday']), 'dateModified' => substr((string)$entry['updated_at'], 0, 10),
        'isPartOf' => ['@id' => site_url('/') . '#website'],
        'about' => $info ? ['@type' => 'DefinedTerm', 'name' => $info['name'], 'termCode' => unicode_points_label($info['points']),
                            'inDefinedTermSet' => 'https://www.unicode.org/emoji/charts/emoji-list.html'] : null,
    ]) : ['@context' => 'https://schema.org', '@type' => 'CollectionPage', 'name' => t('week.title'), 'description' => t('week.description'), 'url' => site_url('/emojis/week/')],
];
require EA_ROOT . '/include/header.php';
?>
<div class="wrap section--tight" style="padding-top:clamp(1.5rem,5vw,3rem)">
    <sav-breadcrumb>
        <sav-breadcrumb-item href="/emojis/"><?= te('nav.emojis') ?></sav-breadcrumb-item>
<?php if ($entry && !$isIndex): ?>
        <sav-breadcrumb-item href="/emojis/week/"><?= te('week.title') ?></sav-breadcrumb-item>
        <sav-breadcrumb-item><?= e($weekShort) ?></sav-breadcrumb-item>
<?php else: ?>
        <sav-breadcrumb-item><?= te('week.title') ?></sav-breadcrumb-item>
<?php endif; ?>
    </sav-breadcrumb>
<?php if ($isIndex): ?>
    <nav class="filter" style="margin:1.25rem 0 0" aria-label="<?= te('emojis.title') ?>">
        <sav-button size="sm" pill appearance="outline" variant="neutral" href="/emojis/" icon="search"><?= te('emojis.tab_all') ?></sav-button>
        <sav-button size="sm" pill appearance="outline" variant="neutral" href="/emojis/events/" icon="calendar-days"><?= te('emojis.tab_events') ?></sav-button>
        <sav-button size="sm" pill aria-current="page" href="/emojis/week/" icon="star"><?= te('emojis.tab_week') ?></sav-button>
        <sav-button size="sm" pill appearance="outline" variant="neutral" href="/emojis/savemojis-color/" icon="palette"><?= te('emojis.tab_font') ?></sav-button>
        <sav-button size="sm" pill appearance="outline" variant="neutral" href="/emojis/savemojis-color/animated/" icon="sparkles"><?= te('emojis.tab_animated') ?></sav-button>
    </nav>
<?php endif; ?>

<?php if (!$entry): ?>
    <header class="page-head" style="padding-top:1.5rem">
        <h1><?= te('week.title') ?></h1>
        <p class="lead"><?= te('week.lead') ?></p>
    </header>
    <sav-empty-state appearance="card" icon="star" heading="<?= te('week.empty_title') ?>" text="<?= te('week.empty_text') ?>" style="width:100%"></sav-empty-state>
<?php else: ?>
    <header class="week-hero glass">
        <span class="orb week-hero-orb" aria-hidden="true"><?= emoji_img_animated((string)$entry['emoji'], '', false) ?></span>
        <div class="week-hero-text">
            <p class="meta">
                <span class="tag<?= $isCurrent ? ' tag--news' : '' ?>"><?= $isCurrent ? te('week.this_week') : e($weekShort) ?></span>
                <time datetime="<?= e(gmdate('Y-m-d', $entry['monday'])) ?>"><?= $isCurrent ? te('week.week_label', ['number' => (string)$entry['number']]) . ' · ' : '' ?><?= e($entry['dates']) ?></time>
            </p>
            <h1><?= e($entry['title']) ?></h1>
<?php if ($isIndex): ?>
            <p class="lead"><?= te('week.lead') ?></p>
<?php endif; ?>
            <p class="button-row">
                <sav-copy-button value="<?= e((string)$entry['emoji']) ?>"><?= te('week.copy') ?></sav-copy-button>
                <sav-copy-button appearance="ghost" value="<?= e(site_url($entry['url'])) ?>"><?= te('week.share') ?></sav-copy-button>
            </p>
        </div>
    </header>

    <div class="week-columns">
        <article class="week-story glass">
            <h2><sav-icon name="sparkles"></sav-icon><?= te('week.curiosity') ?></h2>
<?php if ($curiosity !== ''): ?>
            <div class="prose"><?= twemojify($curiosity) ?></div>
<?php else: ?>
            <p class="footnote"><?= te('week.no_curiosity') ?></p>
<?php endif; ?>
        </article>

<?php if ($info): ?>
        <aside class="week-facts glass">
            <h2><sav-icon name="badge-check"></sav-icon><?= te('week.facts') ?></h2>
            <dl>
                <div><dt><?= te('week.fact_name') ?></dt><dd><?= e($info['name']) ?></dd></div>
                <div><dt><?= te('week.fact_codepoints') ?></dt><dd><code><?= e(unicode_points_label($info['points'])) ?></code></dd></div>
                <div><dt><?= te('week.fact_since') ?></dt><dd><?= e(($sinceYear ? $sinceYear . ' · ' : '') . $sinceLabel) ?></dd></div>
                <div><dt><?= te('week.fact_category') ?></dt><dd><?= e($info['group']) ?> › <?= e(str_replace('-', ' ', $info['subgroup'])) ?></dd></div>
            </dl>
            <p class="footnote"><?= te('week.facts_source', ['version' => unicode_version()]) ?></p>
        </aside>
<?php endif; ?>
    </div>

    <section class="week-addon glass">
        <span class="orb" aria-hidden="true"><img src="/images/icon.svg" width="30" height="30" alt=""></span>
        <div>
            <h2><?= te('week.addon') ?></h2>
<?php
$kbd = static fn(string $word): string => '<kbd>' . e($word) . '</kbd>';
$keywords = implode(', ', array_map($kbd, $shortcut['keywords']));
if ($shortcut['alias'] !== null && $keywords !== '') {
    $text = t('week.addon_both', ['alias' => $kbd($shortcut['alias']), 'keywords' => $keywords]);
} elseif ($shortcut['alias'] !== null) {
    $text = t('week.addon_alias', ['alias' => $kbd($shortcut['alias'])]);
} elseif ($keywords !== '') {
    $text = t('week.addon_keywords', ['keywords' => $keywords]);
} else {
    $text = te('week.addon_none');
}
$tryWord = $shortcut['keywords'][0] ?? ($shortcut['alias'] ?? '');
?>
            <p><?= $text ?></p>
        </div>
<?php if ($tryWord !== ''): ?>
        <sav-button appearance="soft" href="/emojis/?q=<?= e(rawurlencode($tryWord)) ?>" icon-end="arrow-right"><?= te('week.try') ?></sav-button>
<?php endif; ?>
    </section>

    <section class="week-fonts">
        <header class="section-head">
            <h2><?= te('week.fonts') ?></h2>
            <p><?= te('week.fonts_lead') ?></p>
        </header>
        <div class="font-grid">
            <figure class="font-card glass">
                <span class="font-sample"><?= emoji_img((string)$entry['emoji'], '', false) ?></span>
                <figcaption><b>SavEmojis Color</b><span><?= te('week.font_savemojis_note') ?></span>
                    <small><?= te('week.font_by', ['author' => 'Saverio Morelli', 'licence' => 'CC BY 4.0']) ?></small></figcaption>
            </figure>
<?php if (emoji_animated_url((string)$entry['emoji']) !== ''): ?>
            <figure class="font-card glass">
                <span class="font-sample"><?= emoji_img_animated((string)$entry['emoji'], '', false) ?></span>
                <figcaption><b><a href="/emojis/savemojis-color/animated/#<?= e(emoji_file_name((string)$entry['emoji'])) ?>">SavEmojis Color Animated</a></b><span><?= te('week.font_animated_note') ?></span>
                    <small><?= te('week.font_by', ['author' => 'Saverio Morelli', 'licence' => 'CC BY 4.0']) ?></small></figcaption>
            </figure>
<?php endif; ?>
            <figure class="font-card glass">
                <span class="font-sample font-sample--system"><?= e((string)$entry['emoji']) ?></span>
                <figcaption><b><?= te('week.font_system') ?></b><span><?= te('week.font_system_note') ?></span></figcaption>
            </figure>
<?php foreach (emoji_font_sets() as $set => $font): if (!isset($pictures[$set])) continue; ?>
            <figure class="font-card glass">
                <span class="font-sample"><img src="<?= e($pictures[$set]) ?>" width="72" height="72" alt="<?= te('week.font_alt', ['emoji' => (string)$entry['emoji'], 'font' => $font['name']]) ?>" loading="lazy" decoding="async"></span>
                <figcaption><b><a href="<?= e($font['url']) ?>" target="_blank" rel="noopener"><?= e($font['name']) ?></a></b>
                    <small><?= t('week.font_by', ['author' => e($font['author']), 'licence' => '<a href="' . e($font['licence_url']) . '" target="_blank" rel="noopener">' . e($font['licence']) . '</a>']) ?></small></figcaption>
            </figure>
<?php endforeach; ?>
        </div>
        <p class="footnote" style="margin-top:.9rem"><sav-icon name="shield-check"></sav-icon> <?= te('week.fonts_privacy') ?></p>
    </section>

<?php if ($older || $newer || !$isIndex): ?>
    <nav class="week-nav" aria-label="<?= te('week.archive') ?>">
<?php if ($older): ?>
        <sav-button appearance="outline" variant="neutral" href="<?= e($older['url']) ?>" icon="arrow-left"><?= te('week.older') ?> · <?= e($older['title']) ?></sav-button>
<?php endif; ?>
<?php if (!$isIndex): ?>
        <sav-button appearance="soft" href="/emojis/week/" icon="star"><?= te('week.back') ?></sav-button>
<?php endif; ?>
<?php if ($newer): ?>
        <sav-button appearance="outline" variant="neutral" href="<?= e($newer['url']) ?>" icon-end="arrow-right"><?= te('week.newer') ?> · <?= e($newer['title']) ?></sav-button>
<?php endif; ?>
    </nav>
<?php endif; ?>
<?php endif; ?>
</div>

<?php if ($entry): ?>
<section class="wrap section">
    <header class="section-head"><h2><?= te('week.archive') ?></h2></header>
<?php if ($archive): ?>
    <div class="event-grid">
<?php foreach ($archive as $past): ?>
        <?= emoji_week_card($past) ?>
<?php endforeach; ?>
    </div>
<?php else: ?>
    <p class="footnote"><?= te('week.archive_empty') ?></p>
<?php endif; ?>
</section>
<?php endif; ?>
<?php require EA_ROOT . '/include/footer.php'; ?>
