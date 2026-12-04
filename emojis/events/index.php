<?php
/** Emojis by event: every event with its emojis, the ones going on first. */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/include/app.php';
require_once EA_ROOT . '/include/events.php';

$events = array_values(array_filter(events_all(), static fn($event) => $event['emoji_list']));
$now = array_values(array_filter($events, static fn($event) => $event['occurrence']['active'] ?? false));
$later = array_values(array_filter($events, static fn($event) => !($event['occurrence']['active'] ?? false)));

$page = [
    'title' => t('events.title'),
    'description' => t('events.description'),
    'canonical' => '/emojis/events/',
    'menu' => 'emojis',
];
require EA_ROOT . '/include/header.php';
?>
<header class="page-head wrap">
    <span class="eyebrow"><sav-icon name="calendar-days"></sav-icon><?= te('nav.events') ?></span>
    <h1><?= te('events.title') ?></h1>
    <p class="lead"><?= te('events.lead') ?></p>
    <nav class="filter" style="margin:1.5rem 0 0" aria-label="<?= te('emojis.title') ?>">
        <sav-button size="sm" pill appearance="outline" variant="neutral" href="/emojis/" icon="search"><?= te('emojis.tab_all') ?></sav-button>
        <sav-button size="sm" pill aria-current="page" href="/emojis/events/"><?= te('emojis.tab_events') ?></sav-button>
        <sav-button size="sm" pill appearance="outline" variant="neutral" href="/emojis/week/" icon="star"><?= te('emojis.tab_week') ?></sav-button>
        <sav-button size="sm" pill appearance="outline" variant="neutral" href="/emojis/savemojis-color/" icon="palette"><?= te('emojis.tab_font') ?></sav-button>
        <sav-button size="sm" pill appearance="outline" variant="neutral" href="/emojis/savemojis-color/animated/" icon="sparkles"><?= te('emojis.tab_animated') ?></sav-button>
    </nav>
</header>

<?php if (!$events): ?>
<section class="wrap section--tight">
    <sav-empty-state appearance="card" icon="calendar-days" heading="<?= te('events.empty_title') ?>" text="<?= te('events.empty_text') ?>" style="width:100%"></sav-empty-state>
</section>
<?php endif; ?>

<?php foreach ([[t('events.on_now'), $now], [t('events.coming'), $later]] as [$heading, $group]): if (!$group) continue; ?>
<section class="wrap section--tight">
    <header class="section-head"><h2><?= e($heading) ?></h2></header>
    <div class="event-grid">
<?php foreach ($group as $event): ?>
        <?= event_card($event) ?>
<?php endforeach; ?>
    </div>
</section>
<?php endforeach; ?>
<?php require EA_ROOT . '/include/footer.php'; ?>
