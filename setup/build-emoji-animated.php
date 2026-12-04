<?php
/**
 * Copies SavEmojis Color Animated into emojis/animated/ (svg/, webp/, gif/) and writes emojis/animated/index.json:
 * the emojis that have an animated picture and a version (from the files themselves), so a new drawing is not hidden by
 * the cache. Used by include/twemoji.php (emoji_animated_url()) and js/emoji-engine.js.
 *
 *   php setup/build-emoji-animated.php <folder>
 *
 * <folder> is the animated/ folder of SavEmojis Color (../emoji, branch savemojis-color, savemojis/animated/), made by
 * savemojis/tools/animate.py --export.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$source = rtrim($argv[1] ?? '', '/');
if ($source === '' || !glob($source . '/svg/*.svg')) {
    fwrite(STDERR, "Usage: php setup/build-emoji-animated.php <the animated/ folder of SavEmojis Color>\n");
    exit(1);
}

$target = dirname(__DIR__) . '/emojis/animated';
$names = [];
$hash = hash_init('sha1');
foreach (glob($source . '/svg/*.svg') ?: [] as $file) {
    $name = basename($file, '.svg');
    if (!preg_match('/^[0-9a-f]+(-[0-9a-f]+)*$/', $name)) {
        continue;
    }
    $svg = (string)file_get_contents($file);
    // drawings with a <style> of CSS animations: anything that could run or load something else is not welcome
    if (preg_match('/<script|\son[a-z]+\s*=|href\s*=|url\(\s*["\']?(?!#)|@import/i', $svg)) {
        fwrite(STDERR, "skipped $name.svg: unexpected content\n");
        continue;
    }
    foreach (['webp', 'gif'] as $kind) {
        if (!is_file("$source/$kind/$name.$kind")) {
            fwrite(STDERR, "skipped $name: $kind/$name.$kind is missing (run animate.py --export)\n");
            continue 2;
        }
    }
    $names[] = $name;
}
sort($names);

foreach (['svg', 'webp', 'gif'] as $kind) {
    if (!is_dir("$target/$kind")) {
        mkdir("$target/$kind", 0755, true);
    }
    $keep = [];
    foreach ($names as $name) {
        $from = "$source/$kind/$name.$kind";
        $to = "$target/$kind/$name.$kind";
        $bytes = (string)file_get_contents($from);
        hash_update($hash, $bytes);
        // only what changed is written (see build-emoji-svg.php: iCloud Drive and thousands of rewritten files)
        if (!is_file($to) || file_get_contents($to) !== $bytes) {
            file_put_contents($to, $bytes);
        }
        $keep["$name.$kind"] = true;
    }
    foreach (glob("$target/$kind/*.$kind") ?: [] as $old) {
        if (!isset($keep[basename($old)])) {
            unlink($old);
        }
    }
}

$index = ['version' => substr(hash_final($hash), 0, 10), 'names' => $names];
file_put_contents("$target/index.json", json_encode($index, JSON_UNESCAPED_SLASHES) . "\n");
echo 'SavEmojis Color Animated: ' . count($names) . " emojis (SVG, WebP, GIF) -> emojis/animated/\n";
