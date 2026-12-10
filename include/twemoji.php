<?php
/**
 * Emojis are drawn with SavEmojis Color (SVG files in emojis/svg/, see setup/build-emoji-svg.php), so they look the same on every
 * system and match the default style of the add-on. When a file is missing the emoji stays as text.
 */

declare(strict_types=1);

/** The names of the files that keep the variation selector (fe0f), by their name without it. */
function twemoji_index(): array
{
    static $index = null;
    if ($index === null) {
        $file = EA_ROOT . '/emojis/svg/index.json';
        $data = is_file($file) ? json_decode((string)file_get_contents($file), true) : null;
        $index = is_array($data) ? $data : ['fe0f' => []];
    }
    return $index;
}

/**
 * "?v=1.3": the version of the set (from index.json), added to the address of every SVG so a new version is downloaded
 * at once instead of waiting for the cache (30 days, see .htaccess) to run out. '' when the version is unknown.
 */
function twemoji_query(): string
{
    $version = (string)(twemoji_index()['version'] ?? '');
    return $version !== '' ? '?v=' . rawurlencode($version) : '';
}

/** The SVG of an emoji (/emojis/svg/1f600.svg?v=1.3), or '' when the set does not have it. */
function twemoji_url(string $emoji): string
{
    static $cache = [];
    if (isset($cache[$emoji])) {
        return $cache[$emoji];
    }
    $points = [];
    foreach (mb_str_split($emoji) as $char) {
        $code = mb_ord($char);
        if ($code !== 0xFE0F) {
            $points[] = dechex($code);
        }
    }
    $name = implode('-', $points);
    $name = twemoji_index()['fe0f'][$name] ?? $name;
    return $cache[$emoji] = ($name !== '' && is_file(EA_ROOT . '/emojis/svg/' . $name . '.svg')) ? '/emojis/svg/' . $name . '.svg' . twemoji_query() : '';
}

/**
 * SavEmojis Color Animated (emojis/animated/, see setup/build-emoji-animated.php): the emojis that have an animated
 * picture, by file name, and the version of the set. ['version' => '', 'names' => []] when there is none.
 */
function emoji_animated_index(): array
{
    static $index = null;
    if ($index === null) {
        $file = EA_ROOT . '/emojis/animated/index.json';
        $data = is_file($file) ? json_decode((string)file_get_contents($file), true) : null;
        $index = is_array($data) && is_array($data['names'] ?? null) ? $data : ['version' => '', 'names' => []];
    }
    return $index;
}

/** The file name of an emoji, without fe0f (😂 -> 1f602, ❤️ -> 2764). */
function emoji_file_name(string $emoji): string
{
    $points = [];
    foreach (mb_str_split(trim($emoji)) as $char) {
        $code = mb_ord($char);
        if ($code !== 0xFE0F) {
            $points[] = dechex($code);
        }
    }
    return implode('-', $points);
}

/** The animated picture of an emoji (/emojis/animated/svg/1f602.svg?v=…; kind svg, or webp / gif on GitHub), or '' when it has none. */
function emoji_animated_url(string $emoji, string $kind = 'svg'): string
{
    $index = emoji_animated_index();
    $name = emoji_file_name($emoji);
    if ($name === '' || !in_array($name, $index['names'], true)) {
        return '';
    }
    return emoji_animated_file($kind, $name, (string)$index['version']);
}

/**
 * Where an animated file is: the SVG on this site, the WebP and GIF in the repository of SavEmojis Color (the site
 * does not carry them).
 */
function emoji_animated_file(string $kind, string $name, string $version = ''): string
{
    if ($kind !== 'svg') {
        return 'https://github.com/Sav22999/savemojis-color/raw/main/animated/' . $kind . '/' . $name . '.' . $kind;
    }
    return '/emojis/animated/svg/' . $name . '.svg' . ($version !== '' ? '?v=' . rawurlencode($version) : '');
}

/** An emoji as a picture that moves (SavEmojis Color Animated), or the still picture when it has no animated one. */
function emoji_img_animated(string $emoji, string $class = '', bool $lazy = true): string
{
    $url = emoji_animated_url($emoji);
    if ($url === '') {
        return emoji_img($emoji, $class, $lazy);
    }
    return '<img class="tw tw--animated' . ($class !== '' ? ' ' . e($class) : '') . '" src="' . e($url) . '" alt="' . e(trim($emoji))
        . '" draggable="false"' . ($lazy ? ' loading="lazy"' : '') . ' decoding="async">';
}

/** An emoji as a picture (the emoji itself is its text alternative, so it is copied and read aloud as usual). */
function emoji_img(string $emoji, string $class = '', bool $lazy = true): string
{
    $emoji = trim($emoji);
    if ($emoji === '') {
        return '';
    }
    $url = twemoji_url($emoji);
    if ($url === '') {
        return '<span class="emoji' . ($class !== '' ? ' ' . e($class) : '') . '">' . e($emoji) . '</span>';
    }
    return '<img class="tw' . ($class !== '' ? ' ' . e($class) : '') . '" src="' . e($url) . '" alt="' . e($emoji) . '" draggable="false"' . ($lazy ? ' loading="lazy"' : '') . ' decoding="async">';
}

/**
 * Turns the emojis inside a piece of HTML (an article, a title already escaped) into pictures.
 * Tags are left alone: only the text between them changes.
 */
function twemojify(string $html): string
{
    // an emoji: a pair of regional indicators (a flag), a keycap, or a pictograph with its modifiers and ZWJ sequence
    $part = '(?:[\x{1F000}-\x{1FAFF}\x{2194}-\x{21AA}\x{231A}-\x{23FF}\x{24C2}\x{25AA}-\x{25FE}\x{2600}-\x{27BF}\x{2934}\x{2935}\x{2B05}-\x{2B55}\x{3030}\x{303D}\x{3297}\x{3299}\x{203C}\x{2049}\x{2139}]|[\x{00A9}\x{00AE}\x{2122}]\x{FE0F})'
        . '(?:\x{FE0F}|[\x{1F3FB}-\x{1F3FF}]|[\x{E0020}-\x{E007F}]+)*';
    $pattern = '/(?:[\x{1F1E6}-\x{1F1FF}]{2}|[#*0-9]\x{FE0F}?\x{20E3}|' . $part . '(?:\x{200D}' . $part . ')*)/u';
    $pieces = preg_split('/(<[^>]*>)/u', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
    if ($pieces === false) {
        return $html;
    }
    $inside = 0; // no pictures inside <code>, <pre>, <textarea>, <title>
    foreach ($pieces as $index => $piece) {
        if ($piece === '') {
            continue;
        }
        if ($piece[0] === '<') {
            if (preg_match('#^<(/?)(code|pre|textarea|title|script|style)\b#i', $piece, $m)) {
                $inside += $m[1] === '/' ? -1 : 1;
            }
            continue;
        }
        if ($inside > 0) {
            continue;
        }
        $pieces[$index] = preg_replace_callback($pattern, static function (array $match): string {
            $emoji = html_entity_decode($match[0], ENT_QUOTES | ENT_HTML5, 'UTF-8');
            return twemoji_url($emoji) !== '' ? emoji_img($emoji) : $match[0];
        }, $piece) ?? $piece;
    }
    return implode('', $pieces);
}
