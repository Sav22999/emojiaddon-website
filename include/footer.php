<?php
/**
 * Bottom of every public page: closes <main>, the footer, the end of the document.
 */

declare(strict_types=1);

$social = [
    'github' => [setting('github_url'), 'GitHub'],
    'telegram' => [setting('telegram_url'), 'Telegram'],
    'linkedin' => [setting('linkedin_url'), 'LinkedIn'],
    'instagram' => [setting('instagram_url'), 'Instagram'],
];
?>
</main>
<footer class="site-footer">
    <div class="wrap footer-grid">
        <div class="footer-brand">
            <a href="/" class="brand brand--footer"><img src="/images/icon.svg" width="40" height="40" alt=""><span>Emoji</span></a>
            <p><?= te('footer.tagline') ?></p>
            <ul class="social" aria-label="<?= te('footer.community') ?>">
<?php foreach ($social as $id => [$url, $name]): if ($url !== ''): ?>
                <li><a href="<?= e($url) ?>" target="_blank" rel="noopener me" aria-label="<?= e($name) ?>" title="<?= e($name) ?>"><span class="bi bi-<?= e($id) ?>" aria-hidden="true"></span></a></li>
<?php endif; endforeach; ?>
            </ul>
        </div>
        <nav aria-label="<?= te('footer.addon') ?>">
            <h2><?= te('footer.addon') ?></h2>
            <ul>
                <li><a href="/install/"><?= te('nav.install') ?></a></li>
                <li><a href="/emojis/"><?= te('nav.emojis') ?></a></li>
                <li><a href="/emojis/events/"><?= te('nav.events') ?></a></li>
                <li><a href="/news/?type=release"><?= te('nav.releases') ?></a></li>
                <li><a href="/help/"><?= te('nav.help') ?></a></li>
                <li><a href="/news/"><?= te('nav.news') ?></a></li>
            </ul>
        </nav>
        <nav aria-label="<?= te('footer.community') ?>">
            <h2><?= te('footer.community') ?></h2>
            <ul>
                <li><a href="/newsletter/"><?= te('nav.newsletter') ?></a></li>
<?php if (setting('crowdin_url') !== ''): ?>
                <li><a href="<?= e(setting('crowdin_url')) ?>" target="_blank" rel="noopener"><?= te('footer.translate') ?></a></li>
<?php endif; if (setting('github_url') !== ''): ?>
                <li><a href="<?= e(setting('github_url')) ?>" target="_blank" rel="noopener">GitHub</a></li>
<?php endif; if (setting('telegram_url') !== ''): ?>
                <li><a href="<?= e(setting('telegram_url')) ?>" target="_blank" rel="noopener">Telegram</a></li>
<?php endif; ?>
            </ul>
        </nav>
        <nav aria-label="<?= te('footer.project') ?>">
            <h2><?= te('footer.project') ?></h2>
            <ul>
                <li><a href="/donate/"><?= te('nav.donate') ?></a></li>
                <li><a href="/privacy/"><?= te('footer.privacy') ?></a></li>
                <li><a href="/logos/"><?= te('footer.logos') ?></a></li>
                <li><a href="/feed/"><?= te('footer.feed') ?></a></li>
            </ul>
        </nav>
    </div>
    <div class="wrap footer-bottom">
        <p class="footer-credit"><?= te('footer.developed_with') ?> <sav-icon name="heart" label="<?= te('footer.love') ?>" class="footer-heart"></sav-icon> <?= te('footer.by') ?> <a href="https://www.saveriomorelli.com" target="_blank" rel="noopener" class="footer-author">Saverio Morelli</a></p>
<?php if (i18n_multilingual()): ?>
        <p class="footer-langs">
<?php foreach (EA_LANGS as $code => $name): ?>
            <a href="<?= e(lang_url($code)) ?>" hreflang="<?= e($code) ?>" lang="<?= e($code) ?>"<?= $code === current_lang() ? ' aria-current="true"' : '' ?>><?= e($name) ?></a>
<?php endforeach; ?>
        </p>
<?php endif; ?>
        <p class="footer-small"><?= te('footer.version', ['version' => setting('addon_version')]) ?> · <?= te('footer.no_cookies') ?> <?= te('footer.icon_credit') ?> <a href="/emojis/savemojis-color/">SavEmojis Color</a> (CC BY 4.0). <?= te('footer.built_with') ?> <a href="https://www.savcomponents.com" target="_blank" rel="noopener">SavComponents</a>.</p>
    </div>
</footer>
</body>
</html>
