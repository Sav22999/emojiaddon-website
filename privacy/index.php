<?php
/** Privacy policy of the add-on and of this website. */

declare(strict_types=1);

require_once dirname(__DIR__) . '/include/app.php';

$contact = setting('contact_url') !== '' ? setting('contact_url') : 'https://www.saveriomorelli.com/contact';

$page = [
    'title' => t('privacy.title'),
    'description' => t('privacy.description'),
    'canonical' => '/privacy/',
    'menu' => 'privacy',
    'english_only' => true,
];
require EA_ROOT . '/include/header.php';
?>
<header class="page-head wrap wrap--narrow">
    <span class="eyebrow"><sav-icon name="shield-check"></sav-icon>Last updated: 3 December 2026</span>
    <h1><?= te('privacy.title') ?></h1>
    <p class="lead">The short version: the add-on collects nothing, and this website does not track you.</p>
</header>

<section class="wrap wrap--narrow section--tight legal">
    <article class="article glass prose">
        <h2>1. Who is responsible</h2>
        <p>The Emoji add-on and this website (emojiaddon.com) are developed and run by Saverio Morelli, an independent developer based in Italy, who is the data controller. You can reach him through the <a href="<?= e($contact) ?>" target="_blank" rel="noopener">contact page</a>.</p>

        <h2>2. The add-on</h2>
        <p>The Emoji add-on <strong>does not collect, send or sell any personal data</strong>. Your settings and your most used emojis are saved on your device only. If you turn on the sync of your browser, they are synchronised between your browsers through your own Mozilla or Google account: that data never reaches the developer.</p>
        <p>On Firefox, the optional “insert directly” feature asks for the permission to access the pages you visit: it is used only to write the emoji you clicked into the text field you were typing in. Nothing is read or stored.</p>

        <h2>3. This website</h2>
        <ul>
            <li><strong>No analytics, no advertising, no tracking</strong>, and no profiling cookies.</li>
            <li>The theme you choose (light or dark) is remembered in your browser (local storage) and never sent to the server.</li>
            <li>Like every website, the hosting provider keeps technical logs (IP address, date, page requested) for security and for the time required by law.</li>
            <li>Fonts and images are served by this website. The interface components are loaded from savcomponents.com, a library by the same developer, which sets no cookies.</li>
        </ul>

        <h2>4. Suggestions</h2>
        <p>When you send a suggestion from the <a href="/emojis/">emojis page</a> (a new emoji, a keyword or a problem), only what you write is stored: no name and no email address are asked. To stop abuse, the IP address of who sends a suggestion is kept for about one day, apart from the suggestion itself, and then deleted.</p>

        <h2>5. Newsletter</h2>
        <p>The newsletter is optional. The subscription form is provided by SavNewsletters, a service by the same developer hosted on savoffice.eu in the European Union: the email address you type goes directly there and is used exclusively to send you the Emoji add-on newsletter. You confirm the subscription by email (double opt-in) and you can unsubscribe at any time with the link at the bottom of every message; your address is then removed from the list. It is never shared with third parties.</p>

        <h2>6. Your rights</h2>
        <p>Under the GDPR you can ask to access, correct or delete the personal data that concerns you, and you can lodge a complaint with your data protection authority (in Italy, the Garante per la protezione dei dati personali). To exercise your rights, use the <a href="<?= e($contact) ?>" target="_blank" rel="noopener">contact page</a>.</p>

        <h2>7. Changes</h2>
        <p>If this policy changes, the new version is published on this page with the date of the update.</p>
    </article>
</section>
<?php require EA_ROOT . '/include/footer.php'; ?>
