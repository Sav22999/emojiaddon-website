<?php
/**
 * Every address that is not a file or a folder of the site arrives here (see .htaccess):
 * single posts, events, the feed, the sitemap and the redirects from the old WordPress site.
 */

declare(strict_types=1);

require_once __DIR__ . '/include/app.php';

$path = request_path();
$trimmed = trim($path, '/');

$moved = [
    'privacy-policy' => '/privacy/',
    'newsletters-welcome' => '/newsletter/',
    'newsletters-goodbye' => '/newsletter/',
    'blog' => '/news/',
    'category/news' => '/news/',
    'category/news/release-notes' => '/release-notes/',
    'category/help' => '/help/',
    'category/help/getting-started' => '/help/',
    'category/help/features' => '/help/',
    'release-notes/feed' => '/feed/',
    'emoji' => '/emojis/',
    'events' => '/emojis/events/',
];
if (isset($moved[$trimmed])) {
    redirect($moved[$trimmed], 301);
}

// Single posts: /news/<slug>/ · /release-notes/<slug>/ · /help/<slug>/
if (preg_match('#^(news|release-notes|help)/([a-z0-9-]+)$#', $trimmed, $m)) {
    $post = post_by_slug($m[2]);
    if ($post) {
        if (post_url($post) !== '/' . $trimmed . '/') {
            redirect(post_url($post), 301);
        }
        require EA_ROOT . '/include/post-page.php';
        exit;
    }
    $old = post_by_old_slug($m[2]);
    if ($old) {
        redirect(post_url($old), 301);
    }
}

// Emojis of an event: /emojis/events/<slug>/
if (preg_match('#^emojis/events/([a-z0-9-]+)$#', $trimmed, $m)) {
    require_once EA_ROOT . '/include/events.php';
    $event = event_by_slug($m[1]);
    if ($event) {
        require EA_ROOT . '/include/event-page.php';
        exit;
    }
}

if ($trimmed === 'feed' || $trimmed === 'feed/rss' || $trimmed === 'rss') {
    require EA_ROOT . '/include/feed.php';
    exit;
}
if ($trimmed === 'sitemap.xml') {
    require EA_ROOT . '/include/sitemap.php';
    exit;
}

/* ---------- The old website ---------- */

// Posts were at /2024/slug/ (and /2024/11/slug/)
if (preg_match('#^\d{4}/(?:\d{2}/)?(?:\d{2}/)?([a-z0-9-]+)$#', $trimmed, $m)) {
    $post = post_by_old_slug($m[1]);
    if ($post) {
        redirect(post_url($post), 301);
    }
}

// Images of the media library kept their path under /uploads/ (sizes such as -300x200 point to the original)
if (preg_match('#^wp-content/uploads/(\d{4}/\d{2}/[^/]+)$#', $trimmed, $m)) {
    $file = preg_replace('/-\d+x\d+(\.[a-z]+)$/i', '$1', $m[1]);
    if (is_file(EA_ROOT . '/uploads/' . $file)) {
        redirect('/uploads/' . $file, 301);
    }
}

// What is left of WordPress is gone for good
if (preg_match('#^(wp-admin|wp-login\.php|wp-json|xmlrpc\.php|wp-content|wp-includes)#', $trimmed)) {
    http_response_code(410);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Gone.');
}

// Addresses end with a slash: try again with one before giving up
if ($trimmed !== '' && !str_ends_with($path, '/') && !str_contains(basename($path), '.')) {
    $query = (string)($_SERVER['QUERY_STRING'] ?? '');
    redirect($path . '/' . ($query !== '' ? '?' . $query : ''), 301);
}

http_response_code(404);
require EA_ROOT . '/errors/404/index.php';
