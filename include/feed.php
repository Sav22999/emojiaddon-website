<?php
/** RSS feed of the latest posts (/feed/). */

declare(strict_types=1);

$posts = posts_find(['limit' => 30]);
header('Content-Type: application/rss+xml; charset=utf-8');
header('Cache-Control: public, max-age=900');
$x = static fn(string $s): string => htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">
<channel>
    <title>Emoji add-on</title>
    <link><?= $x(site_url('/')) ?></link>
    <atom:link href="<?= $x(site_url('/feed/')) ?>" rel="self" type="application/rss+xml"/>
    <description><?= $x(t('meta.description')) ?></description>
    <language>en</language>
<?php foreach ($posts as $post): $url = site_url(post_url($post)); ?>
    <item>
        <title><?= $x($post['title']) ?></title>
        <link><?= $x($url) ?></link>
        <guid isPermaLink="true"><?= $x($url) ?></guid>
        <pubDate><?= gmdate(DATE_RSS, (int)strtotime($post['published_at'] . ' UTC')) ?></pubDate>
        <category><?= $x(t('post.type_' . $post['type'])) ?></category>
        <description><![CDATA[<?= str_replace(']]>', ']]&gt;', str_replace('src="/', 'src="' . site_url('/'), $post['content'])) ?>]]></description>
    </item>
<?php endforeach; ?>
</channel>
</rss>
