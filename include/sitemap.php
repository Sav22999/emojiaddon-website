<?php
/** Sitemap (/sitemap.xml): the pages, the posts, the events and the emojis of the week. */

declare(strict_types=1);

require_once EA_ROOT . '/include/events.php';
require_once EA_ROOT . '/include/emoji-week.php';

header('Content-Type: application/xml; charset=utf-8');
header('Cache-Control: public, max-age=3600');
$x = static fn(string $s): string => htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
$urls = [];
foreach (['/', '/emojis/', '/emojis/events/', '/emojis/savemojis-color/', '/emojis/savemojis-color/animated/', '/emojis/week/', '/install/', '/help/', '/news/', '/news/?type=release', '/donate/', '/newsletter/', '/privacy/', '/logos/'] as $path) {
    $file = EA_ROOT . $path . 'index.php';
    $urls[] = [$path, is_file($file) ? gmdate('Y-m-d', (int)filemtime($file)) : null];
}
foreach (posts_find() as $post) {
    $urls[] = [post_url($post), substr($post['updated_at'], 0, 10)];
}
foreach (events_all() as $event) {
    $urls[] = ['/emojis/events/' . $event['slug'] . '/', substr($event['updated_at'], 0, 10)];
}
// this week (elected now if needed) and the past ones; the future weeks are not public
emoji_week_current();
foreach (emoji_week_list(emoji_week_shift(emoji_week_id(), 1)) as $entry) {
    $urls[] = [$entry['url'], substr((string)$entry['updated_at'], 0, 10)];
}
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
<?php foreach ($urls as [$path, $modified]): ?>
    <url><loc><?= $x(site_url($path)) ?></loc><?= $modified ? '<lastmod>' . $x($modified) . '</lastmod>' : '' ?></url>
<?php endforeach; ?>
</urlset>
