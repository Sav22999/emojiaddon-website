<?php
/**
 * The emojis of the add-on, as the website knows them.
 *
 * The source is the add-on itself: js/emojis.js (English) and js/languages/<code>/emojis.js. This file turns them
 * into emojis/data/<lang>.json, which the pages and the search read. Rebuild with `php setup/build-emojis.php`
 * or from the admin portal (Emoji data) after each release of the add-on.
 */

declare(strict_types=1);

/** Sections of the add-on, by the index they have in emojis.js. */
const EA_EMOJI_SECTIONS = [
    2 => 'smileys', 3 => 'people', 4 => 'animals', 5 => 'symbols', 6 => 'food', 7 => 'flags',
    8 => 'sports', 9 => 'travel', 10 => 'tech', 11 => 'clothes', 12 => 'hands', 13 => 'other',
];

/** Placeholder of the skin tone inside an emoji of the dataset (the add-on writes {{skin_tone}}). */
const EA_TONE_MARK = '{t}';

/** Emojis that are text by default: with no skin tone they take U+FE0F where the tone would go (☝️, 🕵️‍♂️…). */
const EA_TEXT_DEFAULT = ["\u{261D}", "\u{26F9}", "\u{270C}", "\u{270D}", "\u{1F3CB}", "\u{1F3CC}", "\u{1F574}", "\u{1F575}", "\u{1F590}"];

/** The emoji written by a template, as the add-on writes it. */
function emoji_render(string $template, string $tone = ''): string
{
    $parts = explode(EA_TONE_MARK, $template);
    $out = '';
    foreach ($parts as $i => $part) {
        $out .= $part;
        if ($i < count($parts) - 1) {
            $before = $part !== '' ? mb_substr($part, -1) : '';
            $out .= $tone !== '' ? $tone : (in_array($before, EA_TEXT_DEFAULT, true) ? "\u{FE0F}" : '');
        }
    }
    return $out;
}

function emoji_data_dir(): string
{
    return EA_ROOT . '/emojis/data';
}

function emoji_data_file(string $lang): string
{
    return emoji_data_dir() . '/' . $lang . '.json';
}

/** The language of the dataset to use for a language of the site: its own when it exists, otherwise English. */
function emoji_data_lang(?string $lang = null): string
{
    $lang ??= current_lang();
    return preg_match('/^[a-z]{2}(-[A-Z]{2})?$/', $lang) && is_file(emoji_data_file($lang)) ? $lang : 'en';
}

/** The whole dataset of a language: ['version' => …, 'count' => …, 'sections' => [...]] or null when it was never built. */
function emoji_data(?string $lang = null): ?array
{
    static $cache = [];
    $lang = emoji_data_lang($lang);
    if (!array_key_exists($lang, $cache)) {
        $file = emoji_data_file($lang);
        $data = is_file($file) ? json_decode((string)file_get_contents($file), true) : null;
        $cache[$lang] = is_array($data) && isset($data['sections']) ? $data : null;
    }
    return $cache[$lang];
}

/** emoji (without skin tone) => [name, section id, supports skin tones] for every emoji of the dataset. */
function emoji_index(?string $lang = null): array
{
    static $cache = [];
    $lang = emoji_data_lang($lang);
    if (!isset($cache[$lang])) {
        $index = [];
        foreach (emoji_data($lang)['sections'] ?? [] as $section) {
            foreach ($section['emojis'] as $entry) {
                $index[emoji_render($entry[0])] = [$entry[1][0] ?? '', $section['id'], str_contains($entry[0], EA_TONE_MARK)];
            }
        }
        $cache[$lang] = $index;
    }
    return $cache[$lang];
}

/** Compares emojis without caring about the "emoji presentation" mark some keyboards add or leave out. */
function emoji_key(string $emoji): string
{
    return str_replace("\u{FE0F}", '', $emoji);
}

/**
 * Keeps only the emojis the add-on has. Returns [known emojis as written in the dataset, the ones that were dropped].
 */
function emoji_filter_known(array $emojis): array
{
    static $byKey = null;
    if ($byKey === null) {
        $byKey = [];
        foreach (array_keys(emoji_index('en')) as $emoji) {
            $byKey[emoji_key($emoji)] = $emoji;
        }
    }
    $known = $unknown = [];
    foreach ($emojis as $emoji) {
        $key = emoji_key($emoji);
        if (isset($byKey[$key])) {
            $known[$byKey[$key]] = true;
        } elseif ($emoji !== '') {
            $unknown[$emoji] = true;
        }
    }
    return [array_keys($known), array_keys($unknown)];
}

/** Splits a text of emojis ("🎃 👻 🦇") into a list. */
function emoji_split(string $text): array
{
    return array_values(array_filter(preg_split('/[\s,;]+/u', trim($text)) ?: [], static fn($part) => $part !== ''));
}

/* ---------- Building the dataset from the files of the add-on ---------- */

/**
 * Reads an emojis.js of the add-on. It is JavaScript, but a very regular one:
 *   titles_language[lang] = { "😀": "Smileys", … };
 *   emojis_language[lang][2] = { "😀": ["Grinning Face", ":grinning:", …], … };
 * Returns ['lang' => 'en', 'titles' => [icon => title, …], 'sections' => [index => [emoji => [names…]]]].
 * Throws when the file does not look like one.
 */
function emoji_parse_js(string $source): array
{
    $tokens = emoji_js_tokens($source);
    $count = count($tokens);
    $lang = '';
    $titles = [];
    $sections = [];

    for ($i = 0; $i < $count; $i++) {
        [$type, $value] = $tokens[$i];
        if ($type !== 'word') {
            continue;
        }
        // lang = "en"
        if ($value === 'lang' && ($tokens[$i + 1][1] ?? '') === '=' && ($tokens[$i + 2][0] ?? '') === 'string') {
            $lang = $tokens[$i + 2][1];
            continue;
        }
        if ($value !== 'titles_language' && $value !== 'emojis_language') {
            continue;
        }
        // what stands between the name and "=": [lang] or [lang][N]
        $index = null;
        $j = $i + 1;
        while ($j < $count && $tokens[$j][1] !== '=') {
            if ($tokens[$j][0] === 'number') {
                $index = (int)$tokens[$j][1];
            }
            $j++;
        }
        if (($tokens[$j + 1][1] ?? '') !== '{') {
            continue;
        }
        $j += 2;
        $object = [];
        while ($j < $count && $tokens[$j][1] !== '}') {
            if ($tokens[$j][0] === 'string' && ($tokens[$j + 1][1] ?? '') === ':') {
                $key = $tokens[$j][1];
                $j += 2;
                if ($tokens[$j][0] === 'string') {
                    $object[$key] = $tokens[$j][1];
                } elseif ($tokens[$j][1] === '[') {
                    $list = [];
                    $j++;
                    while ($j < $count && $tokens[$j][1] !== ']') {
                        if ($tokens[$j][0] === 'string') {
                            $list[] = $tokens[$j][1];
                        }
                        $j++;
                    }
                    $object[$key] = $list;
                }
            }
            $j++;
        }
        if ($value === 'titles_language') {
            $titles = $object;
        } elseif ($index !== null && isset(EA_EMOJI_SECTIONS[$index])) {
            $sections[$index] = $object;
        }
        $i = $j;
    }

    if ($lang === '' || count($sections) < 6) {
        throw new RuntimeException('This does not look like the emojis.js of the add-on.');
    }
    return ['lang' => $lang, 'titles' => $titles, 'sections' => $sections];
}

/** Splits JavaScript into strings, words, numbers and punctuation; comments are skipped. */
function emoji_js_tokens(string $source): array
{
    $tokens = [];
    $length = strlen($source);
    $i = 0;
    while ($i < $length) {
        $char = $source[$i];
        if ($char === '/' && ($source[$i + 1] ?? '') === '/') {
            $end = strpos($source, "\n", $i);
            $i = $end === false ? $length : $end;
            continue;
        }
        if ($char === '/' && ($source[$i + 1] ?? '') === '*') {
            $end = strpos($source, '*/', $i + 2);
            $i = $end === false ? $length : $end + 2;
            continue;
        }
        if ($char === '"' || $char === "'") {
            $text = '';
            $i++;
            while ($i < $length && $source[$i] !== $char) {
                if ($source[$i] === '\\' && $i + 1 < $length) {
                    $next = $source[$i + 1];
                    $text .= match ($next) {
                        'n' => "\n", 't' => "\t", default => $next,
                    };
                    $i += 2;
                    continue;
                }
                $text .= $source[$i];
                $i++;
            }
            $i++;
            $tokens[] = ['string', $text];
            continue;
        }
        if (ctype_alpha($char) || $char === '_') {
            $start = $i;
            while ($i < $length && (ctype_alnum($source[$i]) || $source[$i] === '_')) {
                $i++;
            }
            $tokens[] = ['word', substr($source, $start, $i - $start)];
            continue;
        }
        if (ctype_digit($char)) {
            $start = $i;
            while ($i < $length && ctype_digit($source[$i])) {
                $i++;
            }
            $tokens[] = ['number', substr($source, $start, $i - $start)];
            continue;
        }
        if (strpos('{}[]:,=;', $char) !== false) {
            $tokens[] = ['punct', $char];
        }
        $i++;
    }
    return $tokens;
}

/**
 * Builds the dataset of one language from a parsed emojis.js. For a translation pass the parsed English file too:
 * it fills what the translation does not have yet. Returns the array that is saved as JSON.
 */
function emoji_build(array $parsed, string $version, ?array $english = null): array
{
    $titles = array_values($parsed['titles']);
    $icons = array_keys(($english ?? $parsed)['titles']);
    $sections = [];
    $total = 0;
    foreach (EA_EMOJI_SECTIONS as $index => $id) {
        $emojis = [];
        // a translation may be behind the add-on: the English list decides which emojis exist and their order,
        // and lends its names to the ones that are not translated yet
        $source = $parsed['sections'][$index] ?? [];
        if ($english !== null) {
            $merged = [];
            foreach ($english['sections'][$index] ?? [] as $emoji => $names) {
                $merged[$emoji] = !empty($source[$emoji]) ? $source[$emoji] : $names;
            }
            $source = $merged;
        }
        foreach ($source as $emoji => $names) {
            $names = array_values(array_unique(array_filter(array_map('trim', (array)$names), static fn($name) => $name !== '')));
            if ($emoji === '' || !$names) {
                continue;
            }
            $emojis[] = [str_replace('{{skin_tone}}', EA_TONE_MARK, (string)$emoji), $names];
        }
        $total += count($emojis);
        $sections[] = [
            'id' => $id,
            'icon' => $icons[$index] ?? '',
            'title' => $titles[$index] ?? ucfirst($id),
            'emojis' => $emojis,
        ];
    }
    return [
        'lang' => $parsed['lang'],
        'version' => $version,
        'generated' => gmdate('Y-m-d'),
        'count' => $total,
        'results_title' => $titles[0] ?? 'Results',
        'recent_title' => $titles[1] ?? 'Most used emojis',
        'sections' => $sections,
    ];
}

/** Saves a dataset. Returns the number of emojis written. */
function emoji_save(array $data, string $lang): int
{
    if (!preg_match('/^[a-z]{2}(-[A-Z]{2})?$/', $lang)) {
        throw new RuntimeException('Unknown language code: ' . $lang);
    }
    if (!is_dir(emoji_data_dir())) {
        mkdir(emoji_data_dir(), 0755, true);
    }
    $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $file = emoji_data_file($lang);
    $tmp = $file . '.' . bin2hex(random_bytes(4)) . '.tmp';
    if (file_put_contents($tmp, $json) === false || !rename($tmp, $file)) {
        @unlink($tmp);
        throw new RuntimeException('Could not write ' . $file . ': check the permissions of the folder.');
    }
    return (int)$data['count'];
}

/** The languages of the site that have a dataset, with their facts: [lang => ['count' => …, 'version' => …, 'generated' => …]]. */
function emoji_data_status(): array
{
    $status = [];
    foreach (glob(emoji_data_dir() . '/*.json') ?: [] as $file) {
        // only the datasets of the languages (unicode.json is the official data of the emoji of the week)
        if (!preg_match('/^[a-z]{2}(-[A-Z]{2})?$/', basename($file, '.json'))) {
            continue;
        }
        $data = json_decode((string)file_get_contents($file), true);
        if (is_array($data)) {
            $status[basename($file, '.json')] = ['count' => (int)($data['count'] ?? 0), 'version' => (string)($data['version'] ?? ''), 'generated' => (string)($data['generated'] ?? '')];
        }
    }
    ksort($status);
    return $status;
}
