<?php
/**
 * All the emojis of the add-on: the same data and the same search as the popup, with the details of each emoji.
 * From here visitors can also suggest an emoji, a keyword or report a problem.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/include/app.php';
require_once EA_ROOT . '/include/suggestions.php';

$data = emoji_data();
$count = $data ? number_format((int)$data['count']) : setting('emojis_count');
$open = suggestions_open();

$page = [
    'title' => t('emojis.title'),
    'description' => t('emojis.description', ['count' => $count]),
    'canonical' => '/emojis/',
    'menu' => 'emojis',
    'breadcrumb' => [[t('emojis.title'), '/emojis/']],
    'json_ld' => ['@context' => 'https://schema.org', '@type' => 'CollectionPage', 'name' => t('emojis.title'),
                  'description' => t('emojis.description', ['count' => $count]), 'url' => site_url('/emojis/'),
                  'isPartOf' => ['@id' => site_url('/') . '#website']],
    'scripts' => ['/js/emoji-engine.js', '/js/emojis.js'],
    'client' => [
        'emojiData' => asset('/emojis/data/' . emoji_data_lang() . '.json'),
        'suggestOpen' => $open,
        'strings' => [
            'results' => t('emojis.results'),
            'noResultsTitle' => t('emojis.no_results_title'),
            'noResultsText' => t('emojis.no_results_text'),
            'error' => t('emojis.error'),
            'names' => t('emojis.detail_names'),
            'filters' => t('emojis.detail_filters'),
            'codepoints' => t('emojis.detail_codepoints'),
            'tones' => t('emojis.detail_tones'),
            'toneNames' => t_list('emojis.tones'),
            'hint' => t('emojis.detail_hint'),
            'copy' => t('emojis.detail_copy'),
            'suggestCta' => t('emojis.cta'),
            'kindNew' => [t('suggest.detail_new'), '', t('suggest.note_optional')],
            'kindKeyword' => [t('suggest.detail_keyword'), t('suggest.detail_keyword_help'), t('suggest.note_optional')],
            'kindProblem' => ['', '', t('suggest.note_problem')],
            'ok' => t('suggest.ok'),
            'errors' => t_list('suggest.errors'),
        ],
    ],
];
require EA_ROOT . '/include/header.php';
?>
<header class="page-head wrap">
    <span class="eyebrow"><?= te('emojis.facts', ['count' => $count, 'standard' => setting('emoji_standard'), 'version' => $data['version'] ?? setting('addon_version')]) ?></span>
    <h1><?= te('emojis.title') ?></h1>
    <p class="lead"><?= te('emojis.lead') ?></p>
    <nav class="filter" style="margin:1.5rem 0 0" aria-label="<?= te('emojis.title') ?>">
        <sav-button size="sm" pill aria-current="page" href="/emojis/"><?= te('emojis.tab_all') ?></sav-button>
        <sav-button size="sm" pill appearance="outline" variant="neutral" href="/emojis/events/" icon="calendar-days"><?= te('emojis.tab_events') ?></sav-button>
        <sav-button size="sm" pill appearance="outline" variant="neutral" href="/emojis/week/" icon="star"><?= te('emojis.tab_week') ?></sav-button>
        <sav-button size="sm" pill appearance="outline" variant="neutral" href="/emojis/savemojis-color/" icon="palette"><?= te('emojis.tab_font') ?></sav-button>
        <sav-button size="sm" pill appearance="outline" variant="neutral" href="/emojis/savemojis-color/animated/" icon="sparkles"><?= te('emojis.tab_animated') ?></sav-button>
<?php if ($open): ?>
        <sav-button size="sm" pill appearance="ghost" variant="neutral" icon="lightbulb" data-suggest="new"><?= te('emojis.cta') ?></sav-button>
<?php endif; ?>
    </nav>
</header>

<section class="wrap section--tight emoji-browser" data-emoji-browser>
    <div class="emoji-toolbar glass">
        <sav-input type="search" size="lg" clearable placeholder="<?= te('demo.placeholder') ?>" aria-label="<?= te('emojis.search_label') ?>" autocomplete="off" spellcheck="false" enterkeyhint="search" data-emoji-search>
            <sav-icon slot="prefix" name="search"></sav-icon>
        </sav-input>
        <div class="tone-picker" role="radiogroup" aria-label="<?= te('emojis.tone_label') ?>" data-emoji-tones>
<?php foreach (['✋', '✋🏻', '✋🏼', '✋🏽', '✋🏾', '✋🏿'] as $index => $hand): $toneName = t_list('emojis.tones')[$index] ?? ''; ?>
            <button type="button" role="radio" aria-checked="<?= $index === 0 ? 'true' : 'false' ?>" data-tone="<?= $index ?>" title="<?= e($toneName) ?>" aria-label="<?= e($toneName) ?>"><?= emoji_img($hand, '', false) ?></button>
<?php endforeach; ?>
        </div>
    </div>

    <nav class="emoji-sections" aria-label="<?= te('emojis.sections_label') ?>" data-emoji-sections></nav>
    <p class="emoji-count footnote" role="status" data-emoji-count></p>

    <div class="emoji-list" data-emoji-list>
        <p class="emoji-loading"><sav-spinner></sav-spinner> <?= te('emojis.loading') ?></p>
    </div>
    <noscript><p class="footnote"><?= te('emojis.noscript') ?></p></noscript>
</section>

<?php if ($open): ?>
<section class="wrap section--tight">
    <div class="band band--pink glass" data-reveal>
        <span class="orb" aria-hidden="true"><?= emoji_img('💡') ?></span>
        <div>
            <h2><?= te('emojis.cta_title') ?></h2>
            <p><?= te('emojis.cta_text') ?></p>
            <sav-button icon="lightbulb" data-suggest="new"><?= te('emojis.cta') ?></sav-button>
        </div>
    </div>
</section>
<?php endif; ?>

<sav-dialog id="emoji-detail" label="" sheet-on-mobile style="--width: 30rem">
    <div class="emoji-detail" data-emoji-detail></div>
    <sav-button slot="footer" appearance="ghost" variant="neutral" size="sm" icon="tag" data-detail-suggest="keyword"<?= $open ? '' : ' hidden' ?>><?= te('emojis.suggest_keyword') ?></sav-button>
    <sav-button slot="footer" appearance="ghost" variant="neutral" size="sm" icon="flag" data-detail-suggest="problem"<?= $open ? '' : ' hidden' ?>><?= te('emojis.report') ?></sav-button>
    <sav-button slot="footer" icon="copy" data-detail-copy><?= te('emojis.detail_copy') ?></sav-button>
</sav-dialog>

<?php if ($open): ?>
<sav-dialog id="suggest-dialog" label="<?= te('suggest.title') ?>" sheet-on-mobile style="--width: 30rem">
    <form class="suggest-form" data-suggest-form novalidate>
        <sav-radio-group appearance="buttons" label="<?= te('suggest.kind_label') ?>" name="kind" value="new" data-suggest-kind>
            <sav-radio value="new"><?= te('suggest.kind_new') ?></sav-radio>
            <sav-radio value="keyword"><?= te('suggest.kind_keyword') ?></sav-radio>
            <sav-radio value="problem"><?= te('suggest.kind_problem') ?></sav-radio>
        </sav-radio-group>
        <sav-input label="<?= te('suggest.emoji_label') ?>" help="<?= te('suggest.emoji_help') ?>" name="emoji" maxlength="40" autocomplete="off" data-suggest-emoji></sav-input>
        <sav-input label="<?= te('suggest.detail_new') ?>" name="detail" maxlength="120" autocomplete="off" data-suggest-detail></sav-input>
        <sav-textarea label="<?= te('suggest.note_optional') ?>" name="note" rows="3" maxlength="400" counter data-suggest-note></sav-textarea>
        <p class="hp" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></p>
        <sav-alert variant="danger" hidden data-suggest-error></sav-alert>
        <p class="footnote"><sav-icon name="shield-check"></sav-icon> <?= te('suggest.privacy') ?></p>
    </form>
    <sav-button slot="footer" appearance="ghost" variant="neutral" data-sav-close><?= te('suggest.cancel') ?></sav-button>
    <sav-button slot="footer" icon="send" data-suggest-send><?= te('suggest.send') ?></sav-button>
</sav-dialog>
<?php endif; ?>
<?php require EA_ROOT . '/include/footer.php'; ?>
