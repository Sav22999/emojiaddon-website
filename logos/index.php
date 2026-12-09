<?php
/** How the name and logo of the Emoji add-on can be used, and the files to download. */

declare(strict_types=1);

require_once dirname(__DIR__) . '/include/app.php';

$contact = setting('contact_url') !== '' ? setting('contact_url') : 'https://www.saveriomorelli.com/contact';

$page = [
    'title' => t('logos.title'),
    'description' => t('logos.description'),
    'canonical' => '/logos/',
    'menu' => 'logos',
    'english_only' => true,
];
require EA_ROOT . '/include/header.php';
?>
<header class="page-head wrap wrap--narrow">
    <span class="eyebrow"><sav-icon name="image"></sav-icon>Last updated: 9 December 2026</span>
    <h1><?= te('logos.title') ?></h1>
    <p class="lead">You can use the name and logo of Emoji to talk about the add-on and to lead people to it, as they are. Here is what else to know.</p>
</header>

<section class="wrap wrap--narrow section--tight legal">
    <article class="article glass prose">
        <p>The name and logo of the Emoji add-on belong to Saverio Morelli. The code is free under the Mozilla Public License 2.0, but the licence of the code gives no rights to the name and logo: these rules say how you can use them.</p>

        <h2>You can, without asking</h2>
        <ul>
            <li>Use them to talk about Emoji: articles, reviews, guides, videos, presentations, lessons and lists of extensions.</li>
            <li>Use them to lead people to Emoji, this website or its page in the add-on stores.</li>
            <li>Use the logo as it is, downloading it from this page.</li>
        </ul>

        <h2>You cannot</h2>
        <ul>
            <li>Change the logo: colours, proportions, rotation, cropping, shadows or other effects, parts added or removed.</li>
            <li>Use the name or the logo, or a confusingly similar one, for your own product, extension, service, account, app or domain.</li>
            <li>Suggest that Emoji or Saverio Morelli supports, endorses or works with you, when that is not so.</li>
            <li>Use them on goods for sale (T-shirts, stickers, gadgets) or in advertising without written permission.</li>
            <li>Use them in unlawful, misleading or offensive content.</li>
        </ul>

        <h2>If you change the code</h2>
        <p>A modified version you publish must have a different name and logo and say clearly that it is not the Emoji add-on. You can write that it is based on it, with a link.</p>


        <h2>The emojis are another matter</h2>
        <p>The face in the logo is also an emoji of <a href="/emojis/savemojis-color/">SavEmojis Color</a>. As an emoji, like every other drawing of the set, it stays free under its own licence (CC BY 4.0, with credit); these rules only cover its use as the logo of the add-on.</p>

        <h2>Other uses</h2>
        <p>For anything these rules do not cover, write first from the <a href="<?= e($contact) ?>" target="_blank" rel="noopener">contact page</a>. Permission to use the name and logo can be withdrawn from anyone who does not follow these rules. The marks of browsers and add-on stores belong to their owners.</p>

        <?php readfile(EA_ROOT . '/images/brand/sheet-en.html'); // versions, colours, typeface, space, correct and wrong uses ?>
    </article>
</section>
<?php require EA_ROOT . '/include/footer.php'; ?>
