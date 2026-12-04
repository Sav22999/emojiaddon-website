<?php
/**
 * What the emoji of the week shows about an emoji besides the add-on's own data:
 *  - its official data (CLDR name, code points, the Emoji version that added it, its category), from
 *    emojis/data/unicode.json (built by setup/build-unicode.php from the emoji-test.txt of Unicode);
 *  - how other emoji fonts draw it: Twemoji, Noto Color Emoji and OpenMoji.
 *
 * The pictures of the other fonts are downloaded by the server, once per emoji, into uploads/emoji-fonts/<set>/ and
 * served from there: visitors' browsers never contact anyone else (the site promises no tracking). When a download
 * fails, that font is simply not shown, and the server tries again later.
 */

declare(strict_types=1);

require_once EA_ROOT . '/include/emoji-data.php';

const EA_FONT_MAX = 400 * 1024;          // bytes: an emoji is a small drawing
const EA_FONT_RETRY_ERROR = 86400;       // a download that failed (network, invalid file) is tried again after a day
const EA_FONT_RETRY_ABSENT = 30 * 86400; // an emoji the set does not have is looked for again after a month

/* ---------- Official data ---------- */

/** emoji => [name, version, group, subgroup, code points] for every fully-qualified emoji, read once per request. */
function unicode_data(): array
{
    static $data = null;
    if ($data === null) {
        $file = emoji_data_dir() . '/unicode.json';
        $decoded = is_file($file) ? json_decode((string)file_get_contents($file), true) : null;
        $data = is_array($decoded) ? $decoded : [];
    }
    return $data;
}

/**
 * The official data of an emoji, found also when the variation selector (fe0f) is missing or extra:
 * ['emoji' => fully-qualified, 'name', 'version', 'group', 'subgroup', 'points' => ['1F383', …]] or null.
 */
function unicode_info(string $emoji): ?array
{
    static $byKey = null;
    $data = unicode_data();
    if ($byKey === null) {
        $byKey = [];
        foreach (array_keys($data) as $full) {
            $byKey[emoji_key((string)$full)] ??= (string)$full;
        }
    }
    $full = isset($data[$emoji]) ? $emoji : ($byKey[emoji_key($emoji)] ?? null);
    if ($full === null) {
        return null;
    }
    [$name, $version, $group, $subgroup, $points] = $data[$full];
    return ['emoji' => $full, 'name' => $name, 'version' => $version, 'group' => $group, 'subgroup' => $subgroup, 'points' => explode(' ', $points)];
}

/**
 * When an emoji was added: [year, label]. The first emojis (E0.6, E0.7) came with Unicode 6.0 and 7.0, before the
 * Emoji versions had their own numbers.
 */
function unicode_since(string $version): array
{
    $years = ['0.6' => 2010, '0.7' => 2014, '1.0' => 2015, '2.0' => 2015, '3.0' => 2016, '4.0' => 2016, '5.0' => 2017,
        '11.0' => 2018, '12.0' => 2019, '12.1' => 2019, '13.0' => 2020, '13.1' => 2020, '14.0' => 2021, '15.0' => 2022,
        '15.1' => 2023, '16.0' => 2024, '17.0' => 2025, '18.0' => 2026];
    $year = $years[$version] ?? null;
    if (str_starts_with($version, '0.')) {
        return [$year, 'Unicode ' . substr($version, 2) . '.0'];
    }
    return [$year, 'Emoji ' . $version];
}

/** The Emoji version of the data: the newest version found in it ("18.0"). */
function unicode_version(): string
{
    $newest = '';
    foreach (unicode_data() as $row) {
        if ($newest === '' || version_compare((string)$row[1], $newest, '>')) {
            $newest = (string)$row[1];
        }
    }
    return $newest;
}

/** "U+1F383", "U+2764 U+FE0F" */
function unicode_points_label(array $points): string
{
    return implode(' ', array_map(static fn($point) => 'U+' . $point, $points));
}

/** A CLDR name for a title: "jack-o-lantern" -> "Jack-O-Lantern", "face with tears of joy" -> "Face with Tears of Joy". */
function emoji_title(string $name): string
{
    $small = ['a', 'an', 'and', 'at', 'for', 'in', 'of', 'on', 'or', 'the', 'to', 'with', 'without'];
    $words = preg_split('/(\s+|-)/u', $name, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$name];
    foreach ($words as $index => $word) {
        if ($word === '' || preg_match('/^(\s+|-)$/u', $word) || ($index > 0 && in_array($word, $small, true))) {
            continue;
        }
        $words[$index] = mb_strtoupper(mb_substr($word, 0, 1)) . mb_substr($word, 1);
    }
    return implode('', $words);
}

/* ---------- The other emoji fonts ---------- */

/** The sets whose pictures are shown next to SavEmojis Color, with what their licences ask to say. */
function emoji_font_sets(): array
{
    return [
        'twemoji' => [
            'name' => 'Twemoji', 'author' => 'Twitter, Inc. and other contributors', 'licence' => 'CC BY 4.0',
            'licence_url' => 'https://creativecommons.org/licenses/by/4.0/', 'url' => 'https://github.com/jdecked/twemoji',
        ],
        'noto' => [
            'name' => 'Noto Color Emoji', 'author' => 'Google', 'licence' => 'Apache License 2.0',
            'licence_url' => 'https://www.apache.org/licenses/LICENSE-2.0', 'url' => 'https://github.com/googlefonts/noto-emoji',
        ],
        'openmoji' => [
            'name' => 'OpenMoji', 'author' => 'OpenMoji – the open-source emoji and icon project', 'licence' => 'CC BY-SA 4.0',
            'licence_url' => 'https://creativecommons.org/licenses/by-sa/4.0/', 'url' => 'https://openmoji.org',
        ],
    ];
}

/**
 * Where a set keeps the picture of an emoji: the likeliest address first. Each set names its files its own way:
 *   Twemoji   lowercase hex joined by "-", no leading zeros, fe0f only inside ZWJ sequences   (2764.svg, 23-20e3.svg)
 *   Noto      emoji_u + lowercase hex of at least 4 digits joined by "_", never fe0f; flags live apart
 *   OpenMoji  uppercase hex of at least 4 digits joined by "-", fe0f mostly kept               (0023-FE0F-20E3.svg, but 2764.svg)
 */
function emoji_font_urls(string $set, array $points): array
{
    $lower = array_map('strtolower', $points);
    $plain = array_values(array_filter($lower, static fn($point) => $point !== 'fe0f'));
    $urls = [];
    if ($set === 'twemoji') {
        $base = 'https://cdn.jsdelivr.net/gh/jdecked/twemoji@17.0.3/assets/svg/';
        $name = static fn(array $list) => implode('-', array_map(static fn($point) => ltrim($point, '0') ?: '0', $list));
        $first = in_array('200d', $lower, true) ? $lower : $plain;
        foreach ([$first, $lower, $plain] as $list) {
            $urls[] = $base . $name($list) . '.svg';
        }
    } elseif ($set === 'noto') {
        // the folder svg/ of the old versions became 2D/svg/ with the Unicode 18 release: the tag is pinned
        $base = 'https://raw.githubusercontent.com/googlefonts/noto-emoji/v2026-09-24-unicode18_0/';
        $name = 'emoji_u' . implode('_', array_map(static fn($point) => str_pad($point, 4, '0', STR_PAD_LEFT), $plain)) . '.svg';
        $flag = (bool)preg_match('/^(1f1[e-f][0-9a-f]-1f1[e-f][0-9a-f]|1f3f4(-e00[0-7][0-9a-f])+)$/', implode('-', $plain));
        $urls = $flag ? [$base . 'third_party/region-flags/waved-svg/' . $name, $base . '2D/svg/' . $name]
            : [$base . '2D/svg/' . $name];
    } elseif ($set === 'openmoji') {
        $base = 'https://cdn.jsdelivr.net/npm/openmoji@16.0.0/color/svg/';
        $name = static fn(array $list) => strtoupper(implode('-', array_map(static fn($point) => str_pad($point, 4, '0', STR_PAD_LEFT), $list)));
        $urls = [$base . $name($lower) . '.svg', $base . $name($plain) . '.svg'];
    }
    return array_values(array_unique($urls));
}

function emoji_font_dir(string $set): string
{
    return EA_ROOT . '/uploads/emoji-fonts/' . $set;
}

/** The name of the cached file: the fully-qualified code points (2764-fe0f), whatever the set calls it. */
function emoji_font_file_name(array $points): string
{
    return strtolower(implode('-', $points));
}

/**
 * The pictures of an emoji in the other sets that are on this server: [set => '/uploads/emoji-fonts/…svg'].
 * With $fetch the missing ones are downloaded first (unless a recent try failed).
 */
function emoji_font_pictures(string $emoji, bool $fetch = false): array
{
    $info = unicode_info($emoji);
    if (!$info) {
        return [];
    }
    if ($fetch) {
        emoji_fonts_fetch($emoji);
    }
    $name = emoji_font_file_name($info['points']);
    $pictures = [];
    foreach (array_keys(emoji_font_sets()) as $set) {
        $file = emoji_font_dir($set) . '/' . $name . '.svg';
        if (is_file($file)) {
            $pictures[$set] = '/uploads/emoji-fonts/' . $set . '/' . $name . '.svg?v=' . filemtime($file);
        }
    }
    return $pictures;
}

/**
 * Downloads the pictures of an emoji that are not on the server yet. Called when an emoji is elected, and by the
 * pages for what is still missing. $force tries again even after a recent failure (admin portal).
 * Returns [set => 'ok' | 'cached' | 'absent' | 'error' | 'waiting'].
 */
function emoji_fonts_fetch(string $emoji, bool $force = false): array
{
    $info = unicode_info($emoji);
    if (!$info) {
        return [];
    }
    $name = emoji_font_file_name($info['points']);
    $report = [];
    foreach (array_keys(emoji_font_sets()) as $set) {
        $dir = emoji_font_dir($set);
        $file = "$dir/$name.svg";
        $marker = "$dir/$name.missing";
        if (is_file($file)) {
            $report[$set] = 'cached';
            continue;
        }
        if (!$force && is_file($marker)) {
            $wait = trim((string)file_get_contents($marker)) === 'absent' ? EA_FONT_RETRY_ABSENT : EA_FONT_RETRY_ERROR;
            if (time() - (int)filemtime($marker) < $wait) {
                $report[$set] = 'waiting';
                continue;
            }
        }
        if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
            $report[$set] = 'error';
            continue;
        }
        $state = 'absent';
        foreach (emoji_font_urls($set, $info['points']) as $url) {
            [$status, $body] = emoji_font_download($url);
            if ($status === 404) {
                continue; // not under this name: try the next one
            }
            if ($status !== 200 || !emoji_svg_safe($body)) {
                $state = 'error';
                break;
            }
            $tmp = $file . '.' . bin2hex(random_bytes(4)) . '.tmp';
            $state = file_put_contents($tmp, $body) !== false && rename($tmp, $file) ? 'ok' : 'error';
            @unlink($tmp);
            break;
        }
        if ($state === 'ok') {
            @unlink($marker);
        } else {
            @file_put_contents($marker, $state);
        }
        $report[$set] = $state;
    }
    return $report;
}

/** GET over HTTPS with short timeouts and no redirects. Returns [HTTP status (0 when the server did not answer), body]. */
function emoji_font_download(string $url): array
{
    if (!str_starts_with($url, 'https://')) {
        return [0, ''];
    }
    if (function_exists('curl_init')) {
        $curl = curl_init($url);
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 6,
            CURLOPT_MAXFILESIZE => EA_FONT_MAX,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        $body = curl_exec($curl);
        $status = (int)curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        return [is_string($body) ? $status : 0, is_string($body) ? $body : ''];
    }
    $context = stream_context_create([
        'http' => ['method' => 'GET', 'timeout' => 6, 'follow_location' => 0, 'ignore_errors' => true],
        'ssl' => ['verify_peer' => true, 'verify_peer_name' => true],
    ]);
    $body = @file_get_contents($url, false, $context, 0, EA_FONT_MAX + 1);
    $headers = function_exists('http_get_last_response_headers') ? (http_get_last_response_headers() ?? []) : ($http_response_header ?? []);
    $status = preg_match('#^HTTP/\S+\s+(\d{3})#', (string)($headers[0] ?? ''), $m) ? (int)$m[1] : 0;
    return [is_string($body) ? $status : 0, is_string($body) ? $body : ''];
}

/**
 * True when a downloaded file is a plain SVG drawing: well-formed, <svg> at the root, small, and with nothing that
 * could run or load something else (the same rule as setup/build-emoji-svg.php, a bit stricter). Files that fail are
 * not stored: they are never changed, so the licences of the sets are respected as they are.
 */
function emoji_svg_safe(string $svg): bool
{
    if ($svg === '' || strlen($svg) > EA_FONT_MAX || !str_contains($svg, '</svg>')) {
        return false;
    }
    // (links may only point inside the file: href="#a", url(#b))
    if (preg_match('/<script|<foreignObject|<!DOCTYPE|<!ENTITY|<iframe|<embed|<object|\son[a-z]+\s*=|href\s*=\s*(?!["\']?\s*#)|javascript:|@import|url\(\s*(?!["\']?\s*#)/i', $svg)) {
        return false;
    }
    $doc = new DOMDocument();
    $previous = libxml_use_internal_errors(true);
    $loaded = $doc->loadXML($svg, LIBXML_NONET);
    libxml_clear_errors();
    libxml_use_internal_errors($previous);
    return $loaded && $doc->documentElement !== null && strtolower($doc->documentElement->localName) === 'svg';
}
