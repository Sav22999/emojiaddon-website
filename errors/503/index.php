<?php
/** Error page 503. */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/include/app.php';

http_response_code(503);
$page = [
    'title' => t('errors.503_title'),
    'description' => t('errors.503_text'),
    'noindex' => true,
];
require EA_ROOT . '/include/header.php';
?>
<section class="wrap error-page">
    <div>
        <span class="error-emoji" aria-hidden="true"><?= emoji_img('🚧', '', false) ?></span>
        <p class="code">503</p>
        <h1><?= te('errors.503_title') ?></h1>
        <p><?= te('errors.503_text') ?></p>
        <p class="button-row">
            <sav-button href="/" icon="home"><?= te('errors.home') ?></sav-button>
            <sav-button appearance="outline" variant="neutral" href="/help/" icon="life-buoy"><?= te('errors.help') ?></sav-button>
        </p>
    </div>
</section>
<?php require EA_ROOT . '/include/footer.php'; ?>
