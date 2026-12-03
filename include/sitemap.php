<?php
/** Sitemap (/sitemap.xml): the pages, the posts and the events. */

declare(strict_types=1);

require_once EA_ROOT . '/include/events.php';

header('Content-Type: application/xml; charset=utf-8');
header('Cache-Control: public, max-age=3600');
$x = static fn(string $s): string => htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
$urls = [];
foreach (['/', '/emojis/', '/emojis/events/', '/install/', '/help/', '/news/', '/release-notes/', '/donate/', '/newsletter/', '/privacy/'] as $path) {
    $urls[] = [$path, null];
}
foreach (posts_find() as $post) {
    $urls[] = [post_url($post), substr($post['updated_at'], 0, 10)];
}
foreach (events_all() as $event) {
    $urls[] = ['/emojis/events/' . $event['slug'] . '/', substr($event['updated_at'], 0, 10)];
}
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
<?php foreach ($urls as [$path, $modified]): ?>
    <url><loc><?= $x(site_url($path)) ?></loc><?= $modified ? '<lastmod>' . $x($modified) . '</lastmod>' : '' ?></url>
<?php endforeach; ?>
</urlset>
