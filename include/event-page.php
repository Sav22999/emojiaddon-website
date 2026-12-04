<?php
/** The emojis of one event. route.php sets $event before including this file. */

declare(strict_types=1);

/** @var array $event */
$index = emoji_index();
$others = array_slice(array_values(array_filter(events_all(), static fn($other) => $other['slug'] !== $event['slug'] && $other['emoji_list'])), 0, 6);

$page = [
    'title' => t('events.title') . ': ' . $event['title'],
    'description' => $event['intro'] !== '' ? $event['intro'] : t('events.page_description', ['event' => $event['title']]),
    'canonical' => '/emojis/events/' . $event['slug'] . '/',
    'menu' => 'emojis',
    'breadcrumb' => [[t('nav.emojis'), '/emojis/'], [t('events.title'), '/emojis/events/'], [$event['title'], '/emojis/events/' . $event['slug'] . '/']],
    'json_ld' => ['@context' => 'https://schema.org', '@type' => 'CollectionPage', 'name' => $event['title'],
                  'description' => $event['intro'] !== '' ? $event['intro'] : t('events.page_description', ['event' => $event['title']]),
                  'url' => site_url('/emojis/events/' . $event['slug'] . '/')],
];
require EA_ROOT . '/include/header.php';
?>
<div class="wrap section--tight" style="padding-top:clamp(1.5rem,5vw,3rem)">
    <sav-breadcrumb>
        <sav-breadcrumb-item href="/emojis/"><?= te('nav.emojis') ?></sav-breadcrumb-item>
        <sav-breadcrumb-item href="/emojis/events/"><?= te('emojis.tab_events') ?></sav-breadcrumb-item>
        <sav-breadcrumb-item><?= e($event['title']) ?></sav-breadcrumb-item>
    </sav-breadcrumb>

    <header class="event-head">
        <span class="orb" aria-hidden="true"><?= emoji_img($event['icon'], '', false) ?></span>
        <div>
            <p class="meta"><?= event_badge($event) ?><time><?= e(event_day_label($event)) ?></time></p>
            <h1><?= e($event['title']) ?></h1>
<?php if ($event['intro'] !== ''): ?>
            <p class="lead"><?= e($event['intro']) ?></p>
<?php endif; ?>
        </div>
    </header>

    <div class="event-emojis glass" data-copy-emojis>
        <div class="emoji-grid emoji-grid--big">
<?php foreach ($event['emoji_list'] as $emoji): $name = $index[$emoji][0] ?? ''; ?>
            <button type="button" class="emoji-cell" title="<?= e($name) ?>" aria-label="<?= e($name) ?>" data-emoji="<?= e($emoji) ?>"><?= emoji_img($emoji) ?></button>
<?php endforeach; ?>
        </div>
        <p class="event-actions">
            <span class="footnote"><?= te('events.click_hint') ?></span>
            <sav-copy-button value="<?= e(implode('', $event['emoji_list'])) ?>"><?= te('events.copy_all') ?></sav-copy-button>
        </p>
    </div>

    <p class="button-row" style="margin-top:1.25rem">
        <?= install_button('md') ?>
        <sav-button appearance="outline" variant="neutral" href="/emojis/" icon="search"><?= te('home.browse') ?></sav-button>
    </p>
</div>

<?php if ($others): ?>
<section class="wrap section">
    <header class="section-head"><h2><?= te('events.more') ?></h2></header>
    <div class="event-grid">
<?php foreach ($others as $other): ?>
        <?= event_card($other) ?>
<?php endforeach; ?>
    </div>
    <p style="margin-top:1.25rem"><sav-button appearance="ghost" variant="neutral" href="/emojis/events/" icon="arrow-left"><?= te('events.back') ?></sav-button></p>
</section>
<?php endif; ?>
<?php require EA_ROOT . '/include/footer.php'; ?>
