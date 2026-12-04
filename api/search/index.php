<?php
/**
 * The pages of the site for the search box of the header (js/search.js): the main pages, the help guides, the frequent
 * questions, the release notes, the news and the emoji events, in the language of the visitor. JSON, cached for an
 * hour; the search itself runs in the browser.
 *
 *   {"pages": [{"t": title, "u": address, "k": kind, "d": description, "x": more text to search in}, …]}
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/include/app.php';
require_once EA_ROOT . '/include/events.php';

$plain = static function (string $html, int $length = 0): string {
    $text = html_entity_decode(strip_tags((string)preg_replace('#<(br|/p|/li|/h[1-6])\b[^>]*>#i', ' ', $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $text = trim((string)preg_replace('/\s+/u', ' ', $text));
    return $length > 0 && mb_strlen($text) > $length ? mb_substr($text, 0, $length) : $text;
};
$facts = addon_facts();
$count = rtrim((string)$facts['emojis'], '+');

$pages = [];
$add = static function (string $title, string $url, string $kind, string $description = '', string $more = '') use (&$pages, $plain): void {
    $pages[] = ['t' => $plain($title), 'u' => $url, 'k' => $kind, 'd' => $plain($description, 180), 'x' => $plain($more, 2400)];
};

// the main pages, with the words people use for them
$add(t('nav.home'), '/', 'page', t('meta.description'), 'Emoji add-on home start');
$add(t('emojis.title'), '/emojis/', 'page', t('emojis.description', ['count' => $count]), 'all emojis list browse names keywords');
$add(t('font.title'), '/emojis/savemojis-color/', 'page', t('font.description', ['count' => $count]), 'font download svg style');
$add(t('animated.title'), '/emojis/savemojis-color/animated/', 'page', t('animated.description', ['count' => (string)count(emoji_animated_index()['names'])]), 'animated moving animation gif webp svg sticker');
$add(t('events.title'), '/emojis/events/', 'page', t('events.description'));
$add(t('week.title'), '/emojis/week/', 'page', t('week.description'));
$add(t('install.title'), '/install/', 'page', t('install.description'), 'download get Firefox Chrome Edge Opera Thunderbird store');
$add(t('help.title'), '/help/', 'page', t('help.description'), 'support questions guide faq');
$add(t('releases.title'), '/release-notes/', 'page', t('releases.description'), 'changelog what is new version');
$add(t('news.title'), '/news/', 'page', t('news.description'));
$add(t('donate.title'), '/donate/', 'page', t('donate.description'), 'donation Liberapay PayPal coffee support');
$add(t('newsletter.title'), '/newsletter/', 'page', t('newsletter.description'), 'email subscribe');
$add(t('privacy.title'), '/privacy/', 'page', t('privacy.description'), 'data cookies tracking');

// the frequent questions of the help page: /help/#faq-1 opens the right one (js/script.js)
foreach (t_list('help.faq') as $index => $item) {
    if (isset($item['q'], $item['a'])) {
        $add((string)$item['q'], '/help/#faq-' . ($index + 1), 'faq', (string)$item['a']);
    }
}

// the guides, the release notes and the news
foreach (['help' => 'guide', 'release' => 'release', 'news' => 'news'] as $type => $kind) {
    foreach (posts_find(['type' => $type, 'limit' => 200]) as $post) {
        $add((string)$post['title'], post_url($post), $kind, post_summary($post), (string)$post['content']);
    }
}

// the emoji events
foreach (events_all() as $event) {
    $add((string)$event['title'], '/emojis/events/' . $event['slug'] . '/', 'event', (string)($event['intro'] ?? ''), implode(' ', $event['emoji_list'] ?? []));
}

header('Cache-Control: public, max-age=3600');
header('Vary: Cookie, Accept-Language');
json_out(['pages' => $pages]);
