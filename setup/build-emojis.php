<?php
/**
 * Rebuilds the emoji datasets of the website (emojis/data/<lang>.json) from the files of the add-on.
 *
 *   php setup/build-emojis.php [path-to-the-add-on-repository]
 *
 * The default path is ../emoji (the add-on next to this repository). Run it after each release of the add-on,
 * or upload the files from the admin portal (Emoji data), which does the same thing.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/include/app.php';
require EA_ROOT . '/include/emoji-data.php';

$addon = rtrim($argv[1] ?? dirname(EA_ROOT) . '/emoji', '/');
if (!is_file($addon . '/js/emojis.js')) {
    fwrite(STDERR, "The add-on was not found in $addon (js/emojis.js is missing).\n");
    exit(1);
}

$manifest = json_decode((string)@file_get_contents($addon . '/manifest.json'), true);
$version = (string)($manifest['version'] ?? '');

// English is the reference; the other languages of the site come from js/languages/<code>-XX/emojis.js
$sources = ['en' => $addon . '/js/emojis.js'];
foreach (array_keys(EA_LANGS) as $lang) {
    if ($lang === 'en') {
        continue;
    }
    $matches = glob($addon . '/js/languages/' . $lang . '*/emojis.js') ?: [];
    if ($matches) {
        $sources[$lang] = $matches[0];
    }
}

$english = null;
foreach ($sources as $lang => $file) {
    try {
        $parsed = emoji_parse_js((string)file_get_contents($file));
        $english ??= $parsed;
        $data = emoji_build($parsed, $version, $lang === 'en' ? null : $english);
        $data['lang'] = $lang;
        $count = emoji_save($data, $lang);
        echo str_pad($lang, 4) . "$count emojis  <- $file\n";
    } catch (Throwable $e) {
        fwrite(STDERR, "$lang: " . $e->getMessage() . "\n");
        exit(1);
    }
}
echo 'Add-on version: ' . ($version !== '' ? $version : 'unknown') . "\n";
