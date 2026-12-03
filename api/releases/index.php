<?php
/**
 * The release notes as JSON, newest first: for the add-on or anything else that wants to show them.
 *   /api/releases/            every release
 *   /api/releases/?limit=5    the latest five
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/include/app.php';

$options = ['type' => 'release'];
if (isset($_GET['limit'])) {
    $options['limit'] = max(1, min(100, (int)$_GET['limit']));
}
$releases = array_map(static fn(array $post) => [
    'version' => $post['version'],
    'title' => $post['title'],
    'date' => substr($post['published_at'], 0, 10),
    'url' => site_url(post_url($post)),
    'html' => $post['content'],
], posts_find($options));

header('Access-Control-Allow-Origin: *');
header('Cache-Control: public, max-age=600');
json_out(['current' => setting('addon_version'), 'releases' => $releases]);
