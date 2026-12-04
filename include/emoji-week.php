<?php
/**
 * Emoji of the week: every ISO week (2026-W49) has one emoji of the add-on, with a curiosity, its official Unicode
 * data, the way to find it in the add-on and how other emoji fonts draw it.
 *
 * Two tables:
 *   emoji_week       one row per week that has its emoji (week is unique); the curiosity is copied there when the
 *                    week is elected, so a past week stays as it was even if the pool changes
 *   emoji_week_pool  the candidates, with their curiosity and when they fit: months (1–12) and events (slugs of the
 *                    events table). Filled from setup/seed/emoji-week.json and edited in the admin portal
 *
 * When a page needs the current week and it has no emoji yet, one is elected and stored: first the candidates of the
 * events of the week, then the ones of its month, then any; never one used within 26 weeks, and if possible one never
 * used. The choice depends only on the week and on what is in the database, so concurrent requests agree.
 */

declare(strict_types=1);

require_once EA_ROOT . '/include/events.php';
require_once EA_ROOT . '/include/emoji-fonts.php';

const EA_WEEK_GAP = 26;  // an emoji does not come back within this many weeks
const EA_WEEK_SEC = 7 * EA_DAY;

/** How many weeks after this one are elected ahead. */
const EA_WEEK_AHEAD = 4;

/** The filters of the add-on's search (:red:, :woman:…): never shown as the shortcut of an emoji. */
const EA_SEARCH_FILTERS = [':red:', ':orange:', ':yellow:', ':green:', ':blue:', ':purple:', ':pink:', ':brown:', ':black:', ':white:',
    ':gray:', ':grey:', ':gold:', ':silver:', ':transparent:', ':person:', ':man:', ':woman:'];

/* ---------- Weeks ---------- */

/** The ISO week of a moment (now by default): "2026-W49". */
function emoji_week_id(?int $time = null): string
{
    return gmdate('o-\WW', $time ?? time());
}

function emoji_week_valid(string $week): bool
{
    if (!preg_match('/^(\d{4})-W(\d{2})$/', $week, $m)) {
        return false;
    }
    $last = (int)gmdate('W', gmmktime(0, 0, 0, 12, 28, (int)$m[1]));
    return (int)$m[2] >= 1 && (int)$m[2] <= $last;
}

/** Monday of a week, at midnight UTC. */
function emoji_week_monday(string $week): int
{
    [$year, $number] = [(int)substr($week, 0, 4), (int)substr($week, 6, 2)];
    return (new DateTimeImmutable('now', new DateTimeZone('UTC')))->setISODate($year, $number)->setTime(0, 0)->getTimestamp();
}

/** The week $weeks after (or before, when negative) another one. */
function emoji_week_shift(string $week, int $weeks): string
{
    return emoji_week_id(emoji_week_monday($week) + $weeks * EA_WEEK_SEC + 3 * EA_DAY);
}

/** The address of a week: /emojis/week/2026-w49/ */
function emoji_week_url(string $week): string
{
    return '/emojis/week/' . strtolower($week) . '/';
}

/** A day in the language of the page, with an ICU pattern ("d MMMM y"). */
function emoji_week_format(int $time, string $pattern): string
{
    if (class_exists('IntlDateFormatter')) {
        $formatter = new IntlDateFormatter(current_lang(), IntlDateFormatter::LONG, IntlDateFormatter::NONE, 'UTC', null, $pattern);
        $out = $formatter->format($time);
        if (is_string($out)) {
            return $out;
        }
    }
    return gmdate($pattern === 'd MMMM' ? 'j F' : 'j F Y', $time);
}

/** "30 November – 6 December 2026" */
function emoji_week_dates(string $week): string
{
    $monday = emoji_week_monday($week);
    $sunday = $monday + 6 * EA_DAY;
    $sameYear = gmdate('Y', $monday) === gmdate('Y', $sunday);
    return emoji_week_format($monday, $sameYear ? 'd MMMM' : 'd MMMM y') . ' – ' . emoji_week_format($sunday, 'd MMMM y');
}

/** The events (slugs) that happen during a week: their day, or one of their days, falls in it. */
function emoji_week_events(string $week): array
{
    $monday = emoji_week_monday($week);
    $sunday = $monday + 6 * EA_DAY;
    try {
        $rows = db_all('SELECT slug, rule, duration_days FROM ' . tbl('events') . ' WHERE enabled = 1');
    } catch (Throwable $e) {
        return [];
    }
    $slugs = [];
    foreach ($rows as $row) {
        $year = (int)gmdate('Y', $monday);
        foreach ([$year - 1, $year, $year + 1] as $candidate) {
            $day = event_day((string)$row['rule'], $candidate);
            if ($day === null) {
                continue;
            }
            $end = $day + (max(1, (int)$row['duration_days']) - 1) * EA_DAY;
            if ($day <= $sunday && $end >= $monday) {
                $slugs[] = (string)$row['slug'];
                break;
            }
        }
    }
    return $slugs;
}

/* ---------- The add-on: how to find an emoji ---------- */

/** The names and keywords of an emoji in the dataset of the page's language, or [] when the add-on does not have it. */
function emoji_addon_names(string $emoji): array
{
    static $byKey = null;
    if ($byKey === null) {
        $byKey = [];
        foreach (emoji_data()['sections'] ?? [] as $section) {
            foreach ($section['emojis'] as $entry) {
                $byKey[emoji_key(emoji_render($entry[0]))] = $entry[1];
            }
        }
    }
    return $byKey[emoji_key($emoji)] ?? [];
}

/**
 * Where an emoji lands when $query is typed in the search: [position (1 is the first result, 0 means not found),
 * number of results]. The same scores as js/emoji-engine.js, which searches like the add-on.
 */
function emoji_search_rank(string $query, string $emoji): array
{
    static $entries = null;
    if ($entries === null) {
        $entries = [];
        foreach (emoji_data()['sections'] ?? [] as $section) {
            foreach ($section['emojis'] as $entry) {
                $entries[] = [emoji_key(emoji_render($entry[0])), array_map('mb_strtolower', $entry[1])];
            }
        }
    }
    $query = trim((string)preg_replace('/\s+/u', ' ', mb_strtolower(str_replace(['’', '“', '”'], ["'", '"', '"'], $query))));
    if (mb_strlen(str_replace(' ', '', $query)) < 2) {
        return [0, 0];
    }
    $words = array_flip(array_filter(preg_split('/[\s,]+/u', $query) ?: [], static fn($word) => mb_strlen($word) >= 3));
    $long = mb_strlen($query) >= 3;
    $scores = [];
    $target = emoji_key($emoji);
    $mine = null;
    foreach ($entries as $order => [$key, $names]) {
        $best = 0;
        foreach ($names as $i => $name) {
            if ($name === $query) {
                $score = $i === 0 ? 110 : 100;
            } elseif (str_starts_with($name, $query)) {
                $score = $i === 0 ? 85 : 80;
            } elseif (str_contains(str_replace(['-', '_', ':', '(', ')'], ' ', ' ' . $name), ' ' . $query)) {
                $score = 60;
            } elseif ($long && str_contains($name, $query)) {
                $score = 40;
            } elseif (mb_strlen($name) >= 3 && isset($words[$name])) {
                $score = 20;
            } else {
                continue;
            }
            $best = max($best, $score);
        }
        if ($best > 0) {
            $scores[] = [$best, $order];
            if ($key === $target) {
                $mine = [$best, $order];
            }
        }
    }
    if ($mine === null) {
        return [0, count($scores)];
    }
    $rank = 1;
    foreach ($scores as [$score, $order]) {
        if ($score > $mine[0] || ($score === $mine[0] && $order < $mine[1])) {
            $rank++;
        }
    }
    return [$rank, count($scores)];
}

/**
 * The shortcut of an emoji in the add-on: ['alias' => ':grinning:' or null, 'keywords' => ['happy', …]] — only words
 * that really bring it to the top of the search: the alias as the first result, the keywords in the first two.
 * Keywords: first the other names the add-on gives it (capitalised in the data, in their order), then the common
 * words that are still precise (not found in more than 40 emojis), the most common first.
 */
function emoji_shortcut(string $emoji): array
{
    $names = emoji_addon_names($emoji);
    $alias = null;
    // the :alias: of the add-on; a few are written without the colons (jack_o_lantern), and they work the same
    foreach (['/^:[a-z0-9_+\-]+:$/i', '/^[a-z0-9]+(_[a-z0-9]+)+$/i'] as $pattern) {
        foreach ($names as $name) {
            if ($alias === null && preg_match($pattern, $name) && !in_array(strtolower($name), EA_SEARCH_FILTERS, true) && emoji_search_rank($name, $emoji)[0] === 1) {
                $alias = $name;
            }
        }
    }
    $alternatives = $common = $loose = [];
    $checked = 0;
    foreach ($names as $index => $name) {
        $word = mb_strtolower(trim($name));
        if (mb_strlen($word) < 3 || mb_strlen($word) > 24 || !preg_match('/^\p{L}[\p{L}\p{N}\'+ -]*$/u', $word)
            || isset($alternatives[$word]) || isset($common[$word]) || isset($loose[$word]) || ($index === 0 && str_contains($word, ' ')) || ++$checked > 18) {
            continue;
        }
        [$rank, $results] = emoji_search_rank($word, $emoji);
        if ($rank < 1 || $rank > 3) {
            continue;
        }
        $loose[$word] = [$results, $word];
        if ($rank <= 2 && $results <= 40) {
            if (preg_match('/^\p{Lu}/u', $name)) {
                $alternatives[$word] = [substr_count($word, ' '), $index];
            } else {
                $common[$word] = -$results;
            }
        }
    }
    asort($alternatives);
    asort($common);
    $keywords = array_slice(array_keys($alternatives + $common), 0, 3);
    if (count($keywords) < 2) {
        // nothing precise enough: the words that find it, the most precise first
        sort($loose);
        $keywords = array_slice(array_column($loose, 1), 0, 3);
    }
    return ['alias' => $alias, 'keywords' => $keywords];
}

/* ---------- The pool of candidates ---------- */

function emoji_week_pool_prepare(array $row): array
{
    $row['month_list'] = array_values(array_filter(array_map('intval', explode(',', (string)$row['months'])), static fn($month) => $month >= 1 && $month <= 12));
    $row['event_list'] = array_values(array_filter(explode(',', (string)$row['events'])));
    return $row;
}

function emoji_week_pool(bool $onlyEnabled = true): array
{
    try {
        $rows = db_all('SELECT * FROM ' . tbl('emoji_week_pool') . ($onlyEnabled ? ' WHERE enabled = 1' : '') . ' ORDER BY id');
    } catch (Throwable $e) {
        return [];
    }
    return array_map('emoji_week_pool_prepare', $rows);
}

function emoji_week_pool_find(string $emoji): ?array
{
    [$known] = emoji_filter_known([$emoji]);
    if (!$known) {
        return null;
    }
    $row = db_row('SELECT * FROM ' . tbl('emoji_week_pool') . ' WHERE emoji = ?', [$known[0]]);
    return $row ? emoji_week_pool_prepare($row) : null;
}

/**
 * Creates or updates a candidate. Input: emoji, curiosity (HTML), months ("10, 11" or a list), events ("halloween" or
 * a list), enabled. With $checkEvents the events must exist. Returns [id, errors].
 */
function emoji_week_pool_save(array $input, ?int $id = null, bool $checkEvents = true): array
{
    $errors = [];
    [$known, $unknown] = emoji_filter_known(emoji_split((string)($input['emoji'] ?? '')));
    if (count($known) !== 1 || $unknown) {
        $errors[] = 'Write one emoji that the add-on has.';
    }
    $emoji = $known[0] ?? '';
    if ($emoji !== '' && db_value('SELECT COUNT(*) FROM ' . tbl('emoji_week_pool') . ' WHERE emoji = ? AND id <> ?', [$emoji, (int)$id])) {
        $errors[] = 'This emoji is already in the pool.';
    }
    $curiosity = sanitize_html((string)($input['curiosity'] ?? ''));
    if ($curiosity === '') {
        $errors[] = 'The curiosity is empty.';
    }
    $months = is_array($input['months'] ?? null) ? $input['months'] : preg_split('/[\s,;]+/', (string)($input['months'] ?? ''));
    $months = array_values(array_unique(array_filter(array_map('intval', $months ?: []), static fn($month) => $month >= 1 && $month <= 12)));
    sort($months);
    $events = is_array($input['events'] ?? null) ? $input['events'] : preg_split('/[\s,;]+/', (string)($input['events'] ?? ''));
    $events = array_values(array_unique(array_filter(array_map(static fn($slug) => strtolower(trim((string)$slug)), $events ?: []))));
    if ($checkEvents && $events) {
        $existing = array_column(db_all('SELECT slug FROM ' . tbl('events')), 'slug');
        $missing = array_diff($events, $existing);
        if ($missing) {
            $errors[] = 'These events do not exist: ' . implode(', ', $missing) . '.';
        }
    }
    $enabled = !empty($input['enabled']) ? 1 : 0;
    if ($errors) {
        return [$id, $errors];
    }
    $values = [$emoji, $curiosity, implode(',', $months), implode(',', $events), $enabled, now_utc()];
    if ($id) {
        db_run('UPDATE ' . tbl('emoji_week_pool') . ' SET emoji = ?, curiosity = ?, months = ?, events = ?, enabled = ?, updated_at = ? WHERE id = ?', array_merge($values, [$id]));
    } else {
        db_run('INSERT INTO ' . tbl('emoji_week_pool') . ' (emoji, curiosity, months, events, enabled, updated_at, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)', array_merge($values, [now_utc()]));
        $id = (int)db()->lastInsertId();
    }
    return [$id, []];
}

function emoji_week_pool_delete(int $id): void
{
    db_run('DELETE FROM ' . tbl('emoji_week_pool') . ' WHERE id = ?', [$id]);
}

/**
 * Brings the candidates of setup/seed/emoji-week.json into the pool: all of them in an empty pool, and when the file
 * changes (a new version uploaded with the site) the emojis the pool does not have yet. The candidates already there
 * (and the curiosities edited in the portal) are never touched. Returns how many were added.
 */
function emoji_week_seed(): int
{
    $file = EA_ROOT . '/setup/seed/emoji-week.json';
    if (!is_file($file)) {
        return 0;
    }
    $hash = substr(hash_file('sha256', $file), 0, 16);
    $empty = (int)db_value('SELECT COUNT(*) FROM ' . tbl('emoji_week_pool')) === 0;
    if (!$empty && setting('emoji_week_seeded') === $hash) {
        return 0;
    }
    $candidates = json_decode((string)file_get_contents($file), true);
    if (!is_array($candidates)) {
        return 0;
    }
    $known = array_flip(array_map(static fn($e) => emoji_key((string)$e), array_column(db_all('SELECT emoji FROM ' . tbl('emoji_week_pool')), 'emoji')));
    $added = 0;
    foreach ($candidates as $candidate) {
        if (isset($known[emoji_key((string)($candidate['emoji'] ?? ''))])) {
            continue;
        }
        [, $errors] = emoji_week_pool_save([
            'emoji' => $candidate['emoji'] ?? '', 'curiosity' => $candidate['curiosity'] ?? '',
            'months' => $candidate['months'] ?? [], 'events' => $candidate['events'] ?? [], 'enabled' => 1,
        ], null, false);
        $added += $errors ? 0 : 1;
    }
    settings_save(['emoji_week_seeded' => $hash]);
    return $added;
}

/* ---------- Weeks in the database ---------- */

/** True when the tables of the emoji of the week exist (an install made before this feature needs the setup again). */
function emoji_week_ready(): bool
{
    static $ready = null;
    if ($ready !== null) {
        return $ready;
    }
    if (!db_ready()) {
        return $ready = false;
    }
    $check = static function (): bool {
        try {
            db()->query('SELECT 1 FROM ' . tbl('emoji_week') . ' LIMIT 1');
            db()->query('SELECT 1 FROM ' . tbl('emoji_week_pool') . ' LIMIT 1');
            return true;
        } catch (Throwable $e) {
            return false;
        }
    };
    $ready = $check();
    if (!$ready) {
        // a site installed before this feature: its tables are created now (db_install only adds what is missing)
        try {
            db_install();
            $ready = $check();
        } catch (Throwable $e) {
            $ready = false;
        }
    }
    if ($ready) {
        try {
            emoji_week_seed();       // only fills an empty pool
        } catch (Throwable $e) {
            // the candidates can still be added in the portal
        }
    }
    return $ready;
}

/**
 * A short description made from the official data and the add-on, for an emoji without a curiosity of its own (one
 * chosen in the portal outside the candidates): when it joined Unicode, its family, how to find it in the add-on.
 */
function emoji_week_auto_curiosity(string $emoji): string
{
    $info = unicode_info($emoji);
    if (!$info) {
        return '';
    }
    [$year, $label] = unicode_since((string)$info['version']);
    $name = emoji_title((string)$info['name']);
    $family = mb_strtolower(str_replace('-', ' ', (string)$info['subgroup']));
    $text = '<p>' . e($name) . ' joined Unicode in ' . e((string)$year) . ' (' . e($label) . '), among the emojis of '
        . e(mb_strtolower((string)$info['group'])) . ', in the family “' . e($family) . '”.';
    $others = array_values(array_filter(array_map(static fn($full) => unicode_info((string)$full),
        array_keys(unicode_data())), static fn($i) => $i && $i['subgroup'] === $info['subgroup'] && $i['emoji'] !== $info['emoji']));
    if (count($others) > 0) {
        $text .= ' It shares that family with ' . count($others) . ' other ' . (count($others) === 1 ? 'emoji' : 'emojis') . ', such as '
            . implode(' ', array_map(static fn($i) => e($i['emoji']), array_slice($others, 0, 4))) . '.';
    }
    $shortcut = emoji_shortcut($emoji);
    if ($shortcut['alias'] !== '' || $shortcut['keywords']) {
        $words = array_filter(array_merge([$shortcut['alias']], $shortcut['keywords']));
        $text .= ' In the add-on, type ' . implode(' or ', array_map(static fn($w) => '<code>' . e($w) . '</code>', array_slice($words, 0, 3))) . ' to find it.';
    }
    return $text . '</p>';
}

/** Adds to a row what pages need: title, official data, dates, address. */
function emoji_week_prepare(array $row): array
{
    $info = unicode_info((string)$row['emoji']);
    $row['info'] = $info;
    $row['title'] = $info ? emoji_title($info['name']) : (string)(emoji_addon_names((string)$row['emoji'])[0] ?? $row['emoji']);
    $row['number'] = (int)substr((string)$row['week'], 6, 2);
    $row['year'] = (int)substr((string)$row['week'], 0, 4);
    $row['monday'] = emoji_week_monday((string)$row['week']);
    $row['dates'] = emoji_week_dates((string)$row['week']);
    $row['url'] = emoji_week_url((string)$row['week']);
    if (trim(strip_tags((string)($row['curiosity'] ?? ''))) === '') {
        $row['curiosity'] = emoji_week_auto_curiosity((string)$row['emoji']);   // never a page without a description
    }
    return $row;
}

function emoji_week_get(string $week): ?array
{
    if (!emoji_week_valid($week) || !emoji_week_ready()) {
        return null;
    }
    $row = db_row('SELECT * FROM ' . tbl('emoji_week') . ' WHERE week = ?', [$week]);
    return $row ? emoji_week_prepare($row) : null;
}

/** Weeks that have their emoji, the newest first. $before and $after are excluded; null means no limit. */
function emoji_week_list(?string $before = null, ?string $after = null, ?int $limit = null): array
{
    if (!emoji_week_ready()) {
        return [];
    }
    $where = ['1 = 1'];
    $params = [];
    if ($before !== null) {
        $where[] = 'week < ?';
        $params[] = $before;
    }
    if ($after !== null) {
        $where[] = 'week > ?';
        $params[] = $after;
    }
    $sql = 'SELECT * FROM ' . tbl('emoji_week') . ' WHERE ' . implode(' AND ', $where) . ' ORDER BY week DESC' . ($limit ? ' LIMIT ' . max(1, $limit) : '');
    try {
        return array_map('emoji_week_prepare', db_all($sql, $params));
    } catch (Throwable $e) {
        return [];
    }
}

/**
 * Chooses the candidate for a week, without storing it. $exclude: emojis to leave out (re-election); $salt changes
 * the draw. Returns a row of the pool, or null when the pool is empty.
 */
function emoji_week_elect(string $week, array $exclude = [], string $salt = ''): ?array
{
    $pool = emoji_week_pool();
    if (!$pool) {
        return null;
    }
    $monday = emoji_week_monday($week);
    $recent = [];   // used within EA_WEEK_GAP weeks, before or after (weeks can be chosen in advance)
    $last = [];     // when each emoji was last used
    foreach (db_all('SELECT week, emoji FROM ' . tbl('emoji_week') . ' WHERE week <> ?', [$week]) as $row) {
        $key = emoji_key((string)$row['emoji']);
        $time = emoji_week_monday((string)$row['week']);
        $last[$key] = max($last[$key] ?? 0, $time);
        if (abs($time - $monday) < EA_WEEK_GAP * EA_WEEK_SEC) {
            $recent[$key] = true;
        }
    }
    foreach ($exclude as $emoji) {
        $recent[emoji_key((string)$emoji)] = true;
    }
    $events = emoji_week_events($week);
    $month = (int)gmdate('n', $monday + 3 * EA_DAY);  // the month of the Thursday, like the ISO week itself
    $tiers = [
        array_filter($pool, static fn($candidate) => (bool)array_intersect($candidate['event_list'], $events)),
        array_filter($pool, static fn($candidate) => in_array($month, $candidate['month_list'], true)),
        $pool,
    ];
    foreach ($tiers as $tier) {
        $allowed = array_filter($tier, static fn($candidate) => !isset($recent[emoji_key($candidate['emoji'])]));
        $fresh = array_filter($allowed, static fn($candidate) => !isset($last[emoji_key($candidate['emoji'])]));
        if ($fresh || $allowed) {
            return emoji_week_draw($fresh ?: $allowed, $week . $salt);
        }
    }
    // every candidate was used in the last half year: the one used longest ago
    $left = array_filter($pool, static fn($candidate) => !in_array(emoji_key($candidate['emoji']), array_map('emoji_key', $exclude), true)) ?: $pool;
    usort($left, static fn($a, $b) => ($last[emoji_key($a['emoji'])] ?? 0) <=> ($last[emoji_key($b['emoji'])] ?? 0));
    $oldest = $last[emoji_key($left[0]['emoji'])] ?? 0;
    return emoji_week_draw(array_filter($left, static fn($candidate) => ($last[emoji_key($candidate['emoji'])] ?? 0) === $oldest), $week . $salt);
}

/** A random pick that is always the same for the same seed. */
function emoji_week_draw(array $candidates, string $seed): array
{
    usort($candidates, static fn($a, $b) => hash('sha256', $seed . '|' . $a['emoji']) <=> hash('sha256', $seed . '|' . $b['emoji']));
    return $candidates[0];
}

/**
 * The emoji of a week, elected and stored now if it has none. Two requests may elect at the same time: the second
 * insert hits the unique key and simply reads what the first one stored (they chose the same emoji anyway).
 */
function emoji_week_ensure(string $week, bool $fetch = true): ?array
{
    $existing = emoji_week_get($week);
    if ($existing || !emoji_week_valid($week) || !emoji_week_ready()) {
        return $existing;
    }
    $choice = emoji_week_elect($week);
    if (!$choice) {
        return null;
    }
    $curiosity = trim((string)($choice['curiosity'] ?? '')) !== '' ? $choice['curiosity'] : emoji_week_auto_curiosity($choice['emoji']);
    try {
        db_run('INSERT INTO ' . tbl('emoji_week') . ' (week, emoji, curiosity, chosen_by, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?)',
            [$week, $choice['emoji'], $curiosity, 'auto', now_utc(), now_utc()]);
        if ($fetch) {
            emoji_fonts_fetch($choice['emoji']);
        }
    } catch (PDOException $e) {
        if ((string)$e->getCode() !== '23000') {
            throw $e;
        }
    }
    return emoji_week_get($week);
}

/** This week's emoji (elected now when needed), or null when the feature is not installed or the pool is empty. */
function emoji_week_current(): ?array
{
    try {
        $current = emoji_week_ensure(emoji_week_id());
        // the next weeks are elected ahead (their pictures of the other fonts come when their week starts), so the
        // portal shows them ready to be checked or changed
        for ($i = 1; $i <= EA_WEEK_AHEAD; $i++) {
            emoji_week_ensure(emoji_week_shift(emoji_week_id(), $i), false);
        }
        return $current;
    } catch (Throwable $e) {
        return null;
    }
}

/**
 * Sets the emoji of a week (admin portal). An empty curiosity takes the one of the pool. $by: 'admin' or 'auto'.
 * Returns [errors, warnings].
 */
function emoji_week_set(string $week, string $emoji, string $curiosity, string $by = 'admin'): array
{
    if (!emoji_week_valid($week)) {
        return [['This week does not exist.'], []];
    }
    [$known, $unknown] = emoji_filter_known(emoji_split($emoji));
    if (count($known) !== 1 || $unknown) {
        return [['Write one emoji that the add-on has.'], []];
    }
    $emoji = $known[0];
    $warnings = [];
    $curiosity = sanitize_html($curiosity);
    if ($curiosity === '') {
        $curiosity = (string)(emoji_week_pool_find($emoji)['curiosity'] ?? '');
    }
    if ($curiosity === '') {
        $curiosity = emoji_week_auto_curiosity($emoji);
        $warnings[] = 'This emoji has no curiosity in the candidates: a description was written from its official data (you can edit it).';
    }
    $monday = emoji_week_monday($week);
    foreach (db_all('SELECT week FROM ' . tbl('emoji_week') . ' WHERE emoji = ? AND week <> ?', [$emoji, $week]) as $row) {
        if (abs(emoji_week_monday((string)$row['week']) - $monday) < EA_WEEK_GAP * EA_WEEK_SEC) {
            $warnings[] = 'The same emoji is also the emoji of ' . $row['week'] . '.';
        }
    }
    if (db_value('SELECT COUNT(*) FROM ' . tbl('emoji_week') . ' WHERE week = ?', [$week])) {
        db_run('UPDATE ' . tbl('emoji_week') . ' SET emoji = ?, curiosity = ?, chosen_by = ?, updated_at = ? WHERE week = ?', [$emoji, $curiosity !== '' ? $curiosity : null, $by, now_utc(), $week]);
    } else {
        db_run('INSERT INTO ' . tbl('emoji_week') . ' (week, emoji, curiosity, chosen_by, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?)', [$week, $emoji, $curiosity !== '' ? $curiosity : null, $by, now_utc(), now_utc()]);
    }
    emoji_fonts_fetch($emoji);
    return [[], $warnings];
}

/** Elects a week again, leaving out the emoji it has now. Returns the new row, or null when the pool has nothing else. */
function emoji_week_reelect(string $week): ?array
{
    $current = emoji_week_get($week);
    $choice = emoji_week_elect($week, $current ? [$current['emoji']] : [], bin2hex(random_bytes(4)));
    if (!$choice) {
        return null;
    }
    emoji_week_set($week, $choice['emoji'], $choice['curiosity'], 'auto');
    return emoji_week_get($week);
}

/** Forgets the emoji of a future week: it will be elected when its time comes. */
function emoji_week_clear(string $week): void
{
    if ($week > emoji_week_id()) {
        db_run('DELETE FROM ' . tbl('emoji_week') . ' WHERE week = ?', [$week]);
    }
}

/** A card that links to the page of a week (archive). */
function emoji_week_card(array $entry): string
{
    return '<a class="event-card glass" href="' . e($entry['url']) . '" data-reveal>'
        . '<span class="orb" aria-hidden="true">' . emoji_img((string)$entry['emoji']) . '</span>'
        . '<span class="event-card-body"><span class="meta"><span class="tag">' . te('week.week_short', ['number' => (string)$entry['number'], 'year' => (string)$entry['year']]) . '</span>'
        . '<time datetime="' . e(gmdate('Y-m-d', $entry['monday'])) . '">' . e($entry['dates']) . '</time></span>'
        . '<b>' . e($entry['title']) . '</b></span></a>';
}
