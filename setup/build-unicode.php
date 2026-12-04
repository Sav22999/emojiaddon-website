<?php
/**
 * Writes emojis/data/unicode.json, the official data of every emoji, from the emoji-test.txt of the Unicode
 * Consortium (https://unicode.org/Public/emoji/latest/emoji-test.txt, Unicode License v3). The emoji of the week
 * shows it: official name, code points, the Emoji version that added it and its category.
 *
 *   php setup/build-unicode.php <path of emoji-test.txt>
 *
 * Only the fully-qualified emojis are kept: emoji => [CLDR name, Emoji version, group, subgroup, code points].
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$source = $argv[1] ?? '';
if ($source === '' || !is_file($source)) {
    fwrite(STDERR, "Usage: php setup/build-unicode.php <path of emoji-test.txt>\n");
    exit(1);
}

$group = $subgroup = $version = '';
$emojis = [];
foreach (file($source, FILE_IGNORE_NEW_LINES) ?: [] as $line) {
    if (preg_match('/^# group: (.+)$/', $line, $m)) {
        $group = trim($m[1]);
        continue;
    }
    if (preg_match('/^# subgroup: (.+)$/', $line, $m)) {
        $subgroup = trim($m[1]);
        continue;
    }
    if (preg_match('/^# Version: ([\d.]+)/', $line, $m)) {
        $version = $m[1];
        continue;
    }
    // 1F600 ; fully-qualified # 😀 E1.0 grinning face
    if (!preg_match('/^([0-9A-F ]+?)\s*;\s*fully-qualified\s*#\s*\S+\s+E(\d+\.\d+)\s+(.+)$/u', $line, $m)) {
        continue;
    }
    $points = preg_split('/\s+/', trim($m[1]));
    $emoji = implode('', array_map(static fn($hex) => mb_chr((int)hexdec($hex), 'UTF-8'), $points));
    $emojis[$emoji] = [trim($m[3]), $m[2], $group, $subgroup, implode(' ', $points)];
}
if (count($emojis) < 1000) {
    fwrite(STDERR, "This does not look like emoji-test.txt: only " . count($emojis) . " emojis found.\n");
    exit(1);
}

$target = dirname(__DIR__) . '/emojis/data/unicode.json';
file_put_contents($target, json_encode($emojis, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
echo 'Unicode ' . ($version !== '' ? $version : '?') . ': ' . count($emojis) . " fully-qualified emojis -> emojis/data/unicode.json\n";
