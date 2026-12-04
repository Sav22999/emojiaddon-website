<?php
/**
 * Copies the SVG pictures of the emojis into emojis/svg/ and writes emojis/svg/index.json, which the site uses to find the
 * file of an emoji (see include/twemoji.php and js/emoji-engine.js).
 *
 *   php setup/build-emoji-svg.php <folder> [version]
 *
 * <folder> is either the svg/ folder of SavEmojis Color (the emojis of the site: ../emoji, branch savemojis-color,
 * savemojis/svg/), or a copy of https://github.com/jdecked/twemoji with assets/svg/. Files are named by their code points
 * in hex joined by "-"; the ones that keep the variation selector (fe0f) are found through index.json.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$source = rtrim($argv[1] ?? '', '/');
$version = $argv[2] ?? '';
$svgDir = is_dir($source . '/assets/svg') ? $source . '/assets/svg' : $source;
$set = is_dir($source . '/assets/svg') ? 'Twemoji' : 'SavEmojis Color';
if ($source === '' || !glob($svgDir . '/*.svg')) {
    fwrite(STDERR, "Usage: php setup/build-emoji-svg.php <folder with the SVG files, or a Twemoji copy with assets/svg/> [version]\n");
    exit(1);
}
if ($version === '' && is_file($source . '/package.json')) {
    $version = (string)(json_decode((string)file_get_contents($source . '/package.json'), true)['version'] ?? '');
}

$target = dirname(__DIR__) . '/emojis/svg';
if (!is_dir($target)) {
    mkdir($target, 0755, true);
}
// only what changed is written, and only what the set no longer has is removed: rewriting thousands of files at once
// makes iCloud Drive (a folder inside Documents) leave conflict copies such as "1f600 2.svg"
$stale = array_flip(array_map(static fn($f) => basename($f), glob($target . '/*.svg') ?: []));

$copied = 0;
$fe0f = [];
foreach (glob($svgDir . '/*.svg') ?: [] as $file) {
    $name = basename($file, '.svg');
    if (!preg_match('/^[0-9a-f]+(-[0-9a-f]+)*$/', $name)) {
        continue;
    }
    $svg = (string)file_get_contents($file);
    // they are drawings: anything that could run or load something else is not welcome
    if (preg_match('/<script|\son[a-z]+\s*=|href\s*=\s*["\']?(?!#)/i', $svg)) {
        fwrite(STDERR, "skipped $name.svg: unexpected content\n");
        continue;
    }
    unset($stale["$name.svg"]);
    if (!is_file("$target/$name.svg") || file_get_contents("$target/$name.svg") !== $svg) {
        file_put_contents("$target/$name.svg", $svg);
    }
    $copied++;
    // the files of some sequences keep the variation selector (fe0f): remember them by the name without it
    if (str_contains($name, 'fe0f')) {
        $plain = implode('-', array_filter(explode('-', $name), static fn($part) => $part !== 'fe0f'));
        $fe0f[$plain] = $name;
    }
}
foreach (array_keys($stale) as $old) {
    unlink("$target/$old");
}
ksort($fe0f);
file_put_contents("$target/index.json", json_encode(['set' => $set, 'version' => $version, 'count' => $copied, 'fe0f' => $fe0f ?: new stdClass()], JSON_UNESCAPED_SLASHES));
foreach (glob($target . '/LICENSE*.txt') ?: [] as $old) {
    unlink($old);
}
if ($set === 'Twemoji') {
    foreach (['LICENSE-GRAPHICS', 'LICENSE'] as $licence) {
        if (is_file("$source/$licence")) {
            copy("$source/$licence", "$target/$licence.txt");
        }
    }
} else {
    file_put_contents("$target/LICENSE-GRAPHICS.txt", "SavEmojis Color — drawings by Saverio Morelli and the SavEmojis contributors.\n"
        . "Licensed under CC BY 4.0: https://creativecommons.org/licenses/by/4.0/\n"
        . "Source: https://github.com/Sav22999/emoji/tree/savemojis-color/savemojis\n");
}
echo "$set $version: $copied SVG files, " . count($fe0f) . " names with fe0f -> emojis/svg/\n";
