<?php
/**
 * Emojis by event: Christmas, Halloween, World Emoji Day… Each event has a set of emojis of the add-on and a day
 * that comes back every year. An event is "on" from some days before its day (lead) until it ends (duration):
 * during that time it is shown on the home page.
 *
 * The day is written as a rule:
 *   fixed:12-25        the same day every year
 *   easter:-47         days from Easter Sunday (here: Shrove Tuesday)
 *   weekday:5:7:2      the 2nd Sunday of May (month : weekday 1=Mon…7=Sun : which one, -1 = the last)
 *   date:2027-02-06    one exact date, for calendars that cannot be computed here (lunar ones): update it every year
 */

declare(strict_types=1);

require_once EA_ROOT . '/include/emoji-data.php';

const EA_DAY = 86400;

/** Easter Sunday of a year (Gregorian calendar), as a UTC timestamp at midnight. */
function easter_sunday(int $year): int
{
    $a = $year % 19;
    $b = intdiv($year, 100);
    $c = $year % 100;
    $d = intdiv($b, 4);
    $e = $b % 4;
    $f = intdiv($b + 8, 25);
    $g = intdiv($b - $f + 1, 3);
    $h = (19 * $a + $b - $d - $g + 15) % 30;
    $i = intdiv($c, 4);
    $k = $c % 4;
    $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7;
    $m = intdiv($a + 11 * $h + 22 * $l, 451);
    $month = intdiv($h + $l - 7 * $m + 114, 31);
    $day = (($h + $l - 7 * $m + 114) % 31) + 1;
    return gmmktime(0, 0, 0, $month, $day, $year);
}

function event_rule_valid(string $rule): bool
{
    if (preg_match('/^fixed:(\d{2})-(\d{2})$/', $rule, $m)) {
        return checkdate((int)$m[1], (int)$m[2], 2024);
    }
    if (preg_match('/^easter:[+-]?\d{1,3}$/', $rule)) {
        return true;
    }
    if (preg_match('/^weekday:(\d{1,2}):([1-7]):(-1|[1-5])$/', $rule, $m)) {
        return (int)$m[1] >= 1 && (int)$m[1] <= 12;
    }
    if (preg_match('/^date:(\d{4})-(\d{2})-(\d{2})$/', $rule, $m)) {
        return checkdate((int)$m[2], (int)$m[3], (int)$m[1]);
    }
    return false;
}

/** The day of an event in a year (UTC midnight), or null when the rule has no day in that year. */
function event_day(string $rule, int $year): ?int
{
    if (!event_rule_valid($rule)) {
        return null;
    }
    [$type, $value] = explode(':', $rule, 2);
    if ($type === 'fixed') {
        [$month, $day] = array_map('intval', explode('-', $value));
        if ($month === 2 && $day === 29 && !checkdate(2, 29, $year)) {
            $day = 28;
        }
        return gmmktime(0, 0, 0, $month, $day, $year);
    }
    if ($type === 'easter') {
        return easter_sunday($year) + (int)$value * EA_DAY;
    }
    if ($type === 'weekday') {
        [$month, $weekday, $nth] = array_map('intval', explode(':', $value));
        if ($nth === -1) {
            $last = gmmktime(0, 0, 0, $month + 1, 0, $year);
            $back = ((int)gmdate('N', $last) - $weekday + 7) % 7;
            return $last - $back * EA_DAY;
        }
        $first = gmmktime(0, 0, 0, $month, 1, $year);
        $ahead = ($weekday - (int)gmdate('N', $first) + 7) % 7;
        $day = $first + ($ahead + 7 * ($nth - 1)) * EA_DAY;
        return (int)gmdate('n', $day) === $month ? $day : null;
    }
    // date:YYYY-MM-DD happens once
    [$y, $month, $day] = array_map('intval', explode('-', $value));
    return $y === $year ? gmmktime(0, 0, 0, $month, $day, $y) : null;
}

/**
 * The occurrence of an event that matters today: the one going on, otherwise the next one.
 * Returns ['active' => bool, 'start' => ts, 'day' => ts, 'end' => ts, 'days_to' => days until the day] or null
 * (a one-off date that is over).
 */
function event_occurrence(array $event, ?int $today = null): ?array
{
    $today ??= gmmktime(0, 0, 0);
    $lead = max(0, (int)$event['lead_days']);
    $duration = max(1, (int)$event['duration_days']);
    $year = (int)gmdate('Y', $today);
    $next = null;
    foreach ([$year - 1, $year, $year + 1] as $candidate) {
        $day = event_day((string)$event['rule'], $candidate);
        if ($day === null) {
            continue;
        }
        $start = $day - $lead * EA_DAY;
        $end = $day + ($duration - 1) * EA_DAY;
        $occurrence = ['active' => $today >= $start && $today <= $end, 'start' => $start, 'day' => $day, 'end' => $end, 'days_to' => (int)round(($day - $today) / EA_DAY)];
        if ($occurrence['active']) {
            return $occurrence;
        }
        if ($start > $today && $next === null) {
            $next = $occurrence;
        }
    }
    return $next;
}

/** Adds to a row what pages need: title and intro in the language of the page, the emojis as a list, the occurrence. */
function event_prepare(array $row, ?int $today = null): array
{
    $titles = json_decode((string)$row['titles'], true) ?: [];
    $intros = json_decode((string)($row['intros'] ?? ''), true) ?: [];
    $lang = current_lang();
    $row['title'] = (string)($titles[$lang] ?? $titles['en'] ?? $row['slug']);
    $row['intro'] = (string)($intros[$lang] ?? $intros['en'] ?? '');
    $row['titles_list'] = $titles;
    $row['intros_list'] = $intros;
    [$row['emoji_list']] = emoji_filter_known(emoji_split((string)$row['emojis']));
    $row['occurrence'] = event_occurrence($row, $today);
    return $row;
}

/** Every event, the ones going on first, then by how soon they come. */
function events_all(bool $onlyEnabled = true, ?int $today = null): array
{
    if (!db_ready()) {
        return [];
    }
    try {
        $rows = db_all('SELECT * FROM ' . tbl('events') . ($onlyEnabled ? ' WHERE enabled = 1' : '') . ' ORDER BY slug');
    } catch (Throwable $e) {
        return [];
    }
    $events = array_map(static fn($row) => event_prepare($row, $today), $rows);
    usort($events, static function ($a, $b) {
        $oa = $a['occurrence'];
        $ob = $b['occurrence'];
        if (!$oa || !$ob) {
            return ($oa ? 0 : 1) <=> ($ob ? 0 : 1);
        }
        if ($oa['active'] !== $ob['active']) {
            return $oa['active'] ? -1 : 1;
        }
        // while they are on: the one whose day is closest first; later: by when they start
        return $oa['active'] ? [abs($oa['days_to']), $oa['end']] <=> [abs($ob['days_to']), $ob['end']] : $oa['start'] <=> $ob['start'];
    });
    return $events;
}

/** The events going on today that ask for a place on the home page, the most relevant first. */
function events_on_home(?int $today = null): array
{
    return array_values(array_filter(events_all(true, $today), static fn($event) => (int)$event['home'] === 1 && ($event['occurrence']['active'] ?? false) && $event['emoji_list']));
}

function event_by_slug(string $slug): ?array
{
    if (!db_ready() || !preg_match('/^[a-z0-9-]{1,80}$/', $slug)) {
        return null;
    }
    try {
        $row = db_row('SELECT * FROM ' . tbl('events') . ' WHERE slug = ? AND enabled = 1', [$slug]);
    } catch (Throwable $e) {
        return null;
    }
    return $row ? event_prepare($row) : null;
}

/** "25 December 2026", or "1–26 December 2026" style ranges are left to the page: this is the day itself. */
function event_day_label(array $event): string
{
    $occurrence = $event['occurrence'] ?? null;
    return $occurrence ? format_date(gmdate('Y-m-d H:i:s', $occurrence['day']), 'long') : '';
}

/**
 * Creates or updates an event. Returns [id, errors, emojis that the add-on does not have].
 */
function event_save(array $input, ?int $id = null): array
{
    $errors = [];
    $titles = [];
    $intros = [];
    foreach (array_keys(EA_LANGS) as $lang) {
        $title = trim(mb_substr((string)($input['title_' . $lang] ?? ''), 0, 120));
        if ($title !== '') {
            $titles[$lang] = $title;
        }
        $intro = trim(mb_substr(str_replace(["\r", "\n"], ' ', (string)($input['intro_' . $lang] ?? '')), 0, 300));
        if ($intro !== '') {
            $intros[$lang] = $intro;
        }
    }
    if (empty($titles['en'])) {
        $errors[] = 'The English name is missing.';
    }
    $slug = slugify((string)($input['slug'] ?? ''));
    if ($slug === '' && !empty($titles['en'])) {
        $slug = slugify($titles['en']);
    }
    $slug = substr($slug, 0, 80);
    if ($slug === '') {
        $errors[] = 'The address (slug) is missing.';
    } elseif (db_value('SELECT COUNT(*) FROM ' . tbl('events') . ' WHERE slug = ? AND id <> ?', [$slug, (int)$id])) {
        $errors[] = 'Another event already uses the address “' . $slug . '”.';
    }
    $rule = trim((string)($input['rule'] ?? ''));
    if (!event_rule_valid($rule)) {
        $errors[] = 'The day of the event is not valid.';
    }
    [$known, $unknown] = emoji_filter_known(emoji_split((string)($input['emojis'] ?? '')));
    if (!$known) {
        $errors[] = 'Add at least one emoji that the add-on has.';
    }
    [$icon] = emoji_filter_known(emoji_split((string)($input['icon'] ?? '')));
    $icon = $icon[0] ?? ($known[0] ?? '');
    $lead = max(0, min(60, (int)($input['lead_days'] ?? 7)));
    $duration = max(1, min(60, (int)($input['duration_days'] ?? 1)));
    $enabled = !empty($input['enabled']) ? 1 : 0;
    $home = !empty($input['home']) ? 1 : 0;

    if ($errors) {
        return [$id, $errors, $unknown];
    }
    $values = [$slug, json_encode($titles, JSON_UNESCAPED_UNICODE), json_encode($intros, JSON_UNESCAPED_UNICODE), $icon, implode(' ', $known), $rule, $lead, $duration, $enabled, $home, now_utc()];
    if ($id) {
        db_run('UPDATE ' . tbl('events') . ' SET slug = ?, titles = ?, intros = ?, icon = ?, emojis = ?, rule = ?, lead_days = ?, duration_days = ?, enabled = ?, home = ?, updated_at = ? WHERE id = ?', array_merge($values, [$id]));
    } else {
        db_run('INSERT INTO ' . tbl('events') . ' (slug, titles, intros, icon, emojis, rule, lead_days, duration_days, enabled, home, updated_at, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', array_merge($values, [now_utc()]));
        $id = (int)db()->lastInsertId();
    }
    return [$id, [], $unknown];
}

function event_delete(int $id): void
{
    db_run('DELETE FROM ' . tbl('events') . ' WHERE id = ?', [$id]);
}

/** Fills an empty table with the starter set of events. Returns how many were added. */
function events_seed(): int
{
    $file = EA_ROOT . '/setup/seed/events.json';
    if (!is_file($file) || (int)db_value('SELECT COUNT(*) FROM ' . tbl('events')) > 0) {
        return 0;
    }
    $events = json_decode((string)file_get_contents($file), true);
    if (!is_array($events)) {
        return 0;
    }
    $added = 0;
    foreach ($events as $event) {
        [, $errors] = event_save([
            'slug' => $event['slug'],
            'title_en' => $event['en'], 'title_it' => $event['it'] ?? '',
            'intro_en' => $event['intro_en'] ?? '', 'intro_it' => $event['intro_it'] ?? '',
            'icon' => $event['icon'], 'emojis' => $event['emojis'], 'rule' => $event['rule'],
            'lead_days' => $event['lead'] ?? 7, 'duration_days' => $event['duration'] ?? 1,
            'enabled' => 1, 'home' => ($event['home'] ?? true) ? 1 : 0,
        ]);
        $added += $errors ? 0 : 1;
    }
    return $added;
}

/** "On now", "Tomorrow", "In 12 days": where an event stands today. */
function event_badge(array $event): string
{
    $occurrence = $event['occurrence'] ?? null;
    if (!$occurrence) {
        return '';
    }
    $days = $occurrence['days_to'];
    if ($days === 0) {
        $text = t('events.today');
    } elseif ($occurrence['active'] && $days < 0) {
        $text = t('events.now');
    } elseif ($days === 1) {
        $text = t('events.tomorrow');
    } else {
        $text = t('events.in_days', ['days' => (string)$days]);
    }
    return '<span class="tag' . ($occurrence['active'] ? ' tag--news' : '') . '">' . e($text) . '</span>';
}

/** A card that links to the page of an event, with a taste of its emojis. */
function event_card(array $event): string
{
    return '<a class="event-card glass" href="/emojis/events/' . e($event['slug']) . '/" data-reveal>'
        . '<span class="orb" aria-hidden="true">' . emoji_img($event['icon']) . '</span>'
        . '<span class="event-card-body"><span class="meta">' . event_badge($event) . '<time>' . e(event_day_label($event)) . '</time></span>'
        . '<b>' . e($event['title']) . '</b>'
        . '<span class="event-card-emojis" aria-hidden="true">' . implode('', array_map(static fn($emoji) => emoji_img($emoji), array_slice($event['emoji_list'], 0, 8))) . '</span></span></a>';
}
