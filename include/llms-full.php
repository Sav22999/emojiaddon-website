<?php
/**
 * /llms-full.txt: the whole site in one Markdown file for AI assistants and LLM-based search (https://llmstxt.org).
 * /llms.txt is the short index; this one is built from the database, so it always matches the site: facts, frequent
 * questions, the help guides, the latest release notes, the emoji events and the emojis of the week.
 */

declare(strict_types=1);

require_once EA_ROOT . '/include/events.php';
require_once EA_ROOT . '/include/emoji-week.php';

header('Content-Type: text/markdown; charset=utf-8');
header('Cache-Control: public, max-age=3600');
header('X-Robots-Tag: noindex');

$text = static function (string $html): string {
    // HTML -> plain Markdown-ish text: links kept as [text](url), lists as "- ", the rest as paragraphs
    $html = preg_replace_callback('#<a [^>]*href="([^"]+)"[^>]*>(.*?)</a>#is',
        static fn($m) => '[' . $m[2] . '](' . (str_starts_with($m[1], '/') ? site_url($m[1]) : $m[1]) . ')', $html) ?? $html;
    $html = preg_replace('#<li[^>]*>#i', "\n- ", $html) ?? $html;
    $html = preg_replace('#</(p|h[1-6]|ul|ol|div|figure)>|<br\s*/?>#i', "\n\n", $html) ?? $html;
    $plain = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $plain = preg_replace("/[ \t]+/", ' ', $plain) ?? $plain;
    return trim(preg_replace("/\n\s*\n\s*\n+/", "\n\n", $plain) ?? $plain);
};
$facts = addon_facts();
$out = [];
$out[] = '# Emoji add-on — full text';
$out[] = '> Emoji is a free, open-source browser add-on by Saverio Morelli to search and use emojis in the web browser: '
    . 'search by keyword, colour or gender, then copy or insert an emoji with one click. It collects no data. '
    . 'Available for Firefox, Chrome, Edge, Opera and Thunderbird. Website: ' . site_url('/');
$out[] = "## Key facts\n\n"
    . "- Current version: {$facts['version']}\n"
    . "- Emojis: {$facts['emojis']} (Emoji {$facts['emoji_standard']}), with skin tones\n"
    . "- Users: {$facts['users']}, average rating {$facts['rating']}/5 in the stores\n"
    . "- Languages: {$facts['languages']}, translated by volunteers on Crowdin\n"
    . "- Default emoji style: SavEmojis Color, an open-source emoji font made for the add-on (every emoji of Unicode 18.0); "
    . "also Twemoji, Noto Color Emoji, OpenMoji (colour or black) or the system emojis\n"
    . "- Search syntax: words (`heart`, `cat`), colours (`:red:`, `:blue:`, `:yellow:`…), gender (`:person:`, `:man:`, `:woman:`)\n"
    . "- Licence: MPL 2.0, source code: " . setting('github_url') . "\n"
    . "- Author: Saverio Morelli, https://www.saveriomorelli.com";
$stores = array_filter(['Firefox' => setting('firefox_url'), 'Chrome' => setting('chrome_url'), 'Edge' => setting('edge_url'),
    'Opera' => setting('opera_url'), 'Thunderbird' => setting('thunderbird_url')]);
$out[] = "## Install\n\n" . implode("\n", array_map(static fn($k, $v) => "- $k: $v", array_keys($stores), $stores));

$faq = t_list('help.faq');
if ($faq) {
    $out[] = "## Frequent questions\n\n" . implode("\n\n", array_map(static fn($item) => '### ' . $item['q'] . "\n\n" . $text($item['a']), $faq));
}
foreach (['help' => 'Help guides', 'release' => 'Release notes (latest)', 'news' => 'News (latest)'] as $type => $title) {
    $posts = posts_find(['type' => $type, 'limit' => $type === 'help' ? 50 : 12]);
    if (!$posts) {
        continue;
    }
    $parts = [];
    foreach ($posts as $post) {
        $parts[] = '### ' . $post['title'] . "\n\n" . 'Published ' . substr($post['published_at'], 0, 10) . ' · ' . site_url(post_url($post))
            . "\n\n" . $text($post['content']);
    }
    $out[] = "## $title\n\n" . implode("\n\n", $parts);
}
$events = events_all();
if ($events) {
    $out[] = "## Emojis by event\n\n" . implode("\n", array_map(static fn($ev) => '- ' . $ev['title'] . ': '
        . implode(' ', array_slice($ev['emoji_list'] ?? [], 0, 12)) . ' — ' . site_url('/emojis/events/' . $ev['slug'] . '/'), $events));
}
$week = emoji_week_current();
if ($week) {
    $lines = [];
    foreach (emoji_week_list(emoji_week_shift(emoji_week_id(), 1), null, 53) as $entry) {
        $lines[] = '- ' . $entry['week'] . ' (' . $entry['dates'] . '): ' . $entry['emoji'] . ' ' . $entry['title']
            . ($entry['info'] ? ' (' . unicode_points_label($entry['info']['points']) . ')' : '') . ' — ' . site_url($entry['url']);
    }
    $out[] = "## Emoji of the week\n\nEvery week one emoji of the add-on, picked for the time of the year, with a curiosity, its official "
        . "Unicode data, its shortcut in the add-on and how other emoji fonts draw it: " . site_url('/emojis/week/') . "\n\n"
        . '### This week: ' . $week['emoji'] . ' ' . $week['title'] . "\n\n" . $text((string)$week['curiosity']) . "\n\n" . implode("\n", $lines);
}
$out[] = "## Pages\n\n- Home: " . site_url('/') . "\n- All the emojis (names and keywords): " . site_url('/emojis/')
    . "\n- SavEmojis Color, the emoji font (downloads, every emoji): " . site_url('/emojis/savemojis-color/') . "\n- SavEmojis Color Animated, emojis that move (SVG, WebP, GIF): " . site_url('/emojis/savemojis-color/animated/') . "\n- Emojis by event: " . site_url('/emojis/events/') . "\n- Emoji of the week: " . site_url('/emojis/week/') . "\n- Install: " . site_url('/install/') . "\n- Help: " . site_url('/help/')
    . "\n- Release notes: " . site_url('/news/?type=release') . " (JSON: " . site_url('/api/releases/') . ")\n- News: " . site_url('/news/')
    . "\n- Privacy: " . site_url('/privacy/');
echo implode("\n\n", $out) . "\n";
