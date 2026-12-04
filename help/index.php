<?php
/** Help: guides, frequent questions, how to get in touch. */

declare(strict_types=1);

require_once dirname(__DIR__) . '/include/app.php';

$guides = posts_find(['type' => 'help']);
$faq = t_list('help.faq');

$page = [
    'title' => t('help.title'),
    'description' => t('help.description'),
    'canonical' => '/help/',
    'menu' => 'help',
    'json_ld' => [
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => array_map(static fn($item) => [
            '@type' => 'Question',
            'name' => $item['q'],
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => strip_tags($item['a'])],
        ], $faq),
    ],
];
require EA_ROOT . '/include/header.php';
?>
<header class="page-head wrap">
    <span class="eyebrow"><sav-icon name="life-buoy"></sav-icon><?= te('nav.help') ?></span>
    <h1><?= te('help.title') ?></h1>
    <p class="lead"><?= te('help.lead') ?></p>
</header>

<?php if ($guides): ?>
<section class="wrap section--tight">
    <header class="section-head"><h2><?= te('help.guides_title') ?></h2></header>
    <div class="post-list post-list--grid">
<?php foreach ($guides as $post): ?>
        <?= post_card($post) ?>
<?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<section class="wrap section">
    <header class="section-head"><h2><?= te('help.faq_title') ?></h2></header>
    <sav-accordion exclusive class="faq">
<?php foreach ($faq as $index => $item): ?>
        <sav-details id="faq-<?= $index + 1 ?>" summary="<?= e($item['q']) ?>"<?= $index === 0 ? ' open' : '' ?>><div class="prose prose--compact"><p><?= $item['a'] ?></p></div></sav-details>
<?php endforeach; ?>
    </sav-accordion>
</section>

<section class="wrap section--tight">
    <div class="contact glass" data-reveal>
        <div>
            <h2><?= te('help.contact_title') ?></h2>
            <p><?= te('help.contact_text') ?></p>
        </div>
        <p class="button-row">
<?php if (setting('telegram_url') !== ''): ?>
            <sav-button href="<?= e(setting('telegram_url')) ?>" target="_blank"><span slot="prefix" class="bi bi-telegram"></span><?= te('help.contact_telegram') ?></sav-button>
<?php endif; if (setting('contact_url') !== ''): ?>
            <sav-button appearance="outline" variant="neutral" href="<?= e(setting('contact_url')) ?>" target="_blank" icon="mail"><?= te('help.contact_page') ?></sav-button>
<?php endif; if (filter_var(setting('contact_email'), FILTER_VALIDATE_EMAIL)): ?>
            <sav-button appearance="outline" variant="neutral" href="mailto:<?= e(setting('contact_email')) ?>" icon="at-sign"><?= te('help.contact_email') ?></sav-button>
<?php endif; if (setting('github_url') !== ''): ?>
            <sav-button appearance="ghost" variant="neutral" href="<?= e(rtrim(setting('github_url'), '/')) ?>/issues" target="_blank"><span slot="prefix" class="bi bi-github"></span><?= te('help.contact_issue') ?></sav-button>
<?php endif; ?>
        </p>
    </div>
</section>
<?php require EA_ROOT . '/include/footer.php'; ?>
