<?php
/**
 * Newsletter: the subscription form of SavNewsletters (a widget in a frame: the address typed in it never
 * reaches this site). It shows up once the slug of the group is set in the admin portal (Settings → Newsletter).
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/include/app.php';

$slug = setting('newsletter_slug');
$widget = newsletter_origin() !== '' ? setting('newsletter_widget_url') : '';
$social = [
    'github' => [setting('github_url'), 'GitHub'],
    'telegram' => [setting('telegram_url'), 'Telegram'],
    'linkedin' => [setting('linkedin_url'), 'LinkedIn'],
    'instagram' => [setting('instagram_url'), 'Instagram'],
];

$page = [
    'title' => t('newsletter.title'),
    'description' => t('newsletter.description'),
    'canonical' => '/newsletter/',
    'menu' => 'newsletter',
];
require EA_ROOT . '/include/header.php';
?>
<section class="wrap section">
    <div class="newsletter">
        <header class="section-head">
            <span class="eyebrow"><sav-icon name="mail"></sav-icon><?= te('nav.newsletter') ?></span>
            <h1 style="font-size:clamp(2.3rem,6vw,3.6rem);margin-top:.7rem"><?= te('home.newsletter_title') ?> <?= emoji_img('💌', 'inline') ?></h1>
            <p><?= te('newsletter.lead') ?></p>
            <ul class="newsletter-points">
<?php foreach (t_list('newsletter.points') as $point): ?>
                <li><sav-icon name="check"></sav-icon><?= e($point) ?></li>
<?php endforeach; ?>
            </ul>
        </header>
        <div>
            <div class="newsletter-box glass">
<?php if ($widget !== ''): ?>
                <div data-savnewsletters="<?= e($slug) ?>" data-lang="<?= e(substr(current_lang(), 0, 2)) ?>" data-style="<?= e(setting('newsletter_style')) ?>" data-max-width="<?= e((string)max(280, min(800, (int)setting('newsletter_max_width')))) ?>"></div>
                <script src="<?= e($widget) ?>" async></script>
<?php else: ?>
                <div class="newsletter-soon">
                    <span class="orb" aria-hidden="true"><?= emoji_img('📮') ?></span>
                    <h2><?= te('newsletter.soon_title') ?></h2>
                    <p><?= te('newsletter.soon_text') ?></p>
                </div>
<?php endif; ?>
            </div>
<?php if ($widget !== ''): ?>
            <p class="newsletter-note"><?= t('newsletter.privacy_note') ?></p>
<?php endif; ?>
            <p class="footnote" style="margin:1.5rem 0 .6rem;font-weight:700"><?= te('newsletter.follow') ?></p>
            <ul class="social">
<?php foreach ($social as $id => [$url, $name]): if ($url !== ''): ?>
                <li><a href="<?= e($url) ?>" target="_blank" rel="noopener" aria-label="<?= e($name) ?>" title="<?= e($name) ?>"><span class="bi bi-<?= e($id) ?>" aria-hidden="true"></span></a></li>
<?php endif; endforeach; ?>
            </ul>
        </div>
    </div>
</section>
<?php require EA_ROOT . '/include/footer.php'; ?>
