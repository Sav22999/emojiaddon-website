<?php
/**
 * Copies the Twemoji SVG files into emojis/svg/ and writes emojis/svg/index.json, which the site uses to find the file of
 * an emoji (see include/twemoji.php and js/emoji-engine.js).
 *
 *   php setup/build-twemoji.php <twemoji folder> [version]
 *
 * <twemoji folder> is a copy of https://github.com/jdecked/twemoji (the maintained Twemoji), the one that has assets/svg/.
 * Only assets/svg/ is needed, for example:
 *   git clone --depth 1 --filter=blob:none --sparse --branch v17.0.3 https://github.com/jdecked/twemoji.git
 *   cd twemoji && git sparse-checkout set --no-cone /assets/svg /LICENSE-GRAPHICS
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$source = rtrim($argv[1] ?? '', '/');
$version = $argv[2] ?? '';
if ($source === '' || !is_dir($source . '/assets/svg')) {
    fwrite(STDERR, "Usage: php setup/build-twemoji.php <twemoji folder> [version]\n(the folder must contain assets/svg/)\n");
    exit(1);
}
if ($version === '' && is_file($source . '/package.json')) {
    $version = (string)(json_decode((string)file_get_contents($source . '/package.json'), true)['version'] ?? '');
}

$target = dirname(__DIR__) . '/emojis/svg';
if (!is_dir($target)) {
    mkdir($target, 0755, true);
}
// start clean: an emoji removed from Twemoji must not stay behind
foreach (glob($target . '/*.svg') ?: [] as $old) {
    unlink($old);
}

$copied = 0;
$fe0f = [];
foreach (glob($source . '/assets/svg/*.svg') ?: [] as $file) {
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
    file_put_contents("$target/$name.svg", $svg);
    $copied++;
    // the files of some sequences keep the variation selector (fe0f): remember them by the name without it
    if (str_contains($name, 'fe0f')) {
        $plain = implode('-', array_filter(explode('-', $name), static fn($part) => $part !== 'fe0f'));
        $fe0f[$plain] = $name;
    }
}
ksort($fe0f);
file_put_contents("$target/index.json", json_encode(['version' => $version, 'count' => $copied, 'fe0f' => $fe0f], JSON_UNESCAPED_SLASHES));
foreach (['LICENSE-GRAPHICS', 'LICENSE'] as $licence) {
    if (is_file("$source/$licence")) {
        copy("$source/$licence", "$target/$licence.txt");
    }
}
echo "Twemoji $version: $copied SVG files, " . count($fe0f) . " names with fe0f -> emojis/svg/\n";
