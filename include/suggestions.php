<?php
/**
 * Suggestions sent from the "All emojis" pages: a new emoji, a new keyword for an emoji, or a problem.
 * They are anonymous (no name, no email, no address stored with them) and end up in the admin portal;
 * the owner also gets an email, a few per hour at most.
 *
 * Against spam: a hidden field for bots, a small proof of work solved by the browser, limits per address and
 * per day, no links allowed in the text, and a switch in the settings to close the form.
 */

declare(strict_types=1);

require_once EA_ROOT . '/include/emoji-data.php';
require_once EA_ROOT . '/include/mail.php';

const EA_SUGGESTION_KINDS = ['new' => 'New emoji', 'keyword' => 'New keyword', 'problem' => 'Problem'];
const EA_SUGGESTION_STATUSES = ['new' => 'New', 'accepted' => 'Accepted', 'done' => 'Done', 'rejected' => 'Rejected'];

const EA_POW_MAX = 60000;          // the browser tries at most this many numbers (about half on average)
const EA_POW_TTL = 1800;           // a challenge is good for 30 minutes
const EA_SUGGEST_PER_HOUR = 5;     // per address
const EA_SUGGEST_PER_DAY = 150;    // all together
const EA_MAIL_PER_HOUR = 6;
const EA_MAIL_PER_DAY = 20;

/** A secret of this installation, created the first time it is needed and kept in the database. */
function app_secret(): string
{
    static $secret = null;
    if ($secret !== null) {
        return $secret;
    }
    $secret = (string)db_value('SELECT value FROM ' . tbl('settings') . " WHERE name = '_secret'");
    if ($secret === '') {
        $secret = bin2hex(random_bytes(32));
        db_run('INSERT INTO ' . tbl('settings') . ' (name, value, updated_at) VALUES (?, ?, ?)', ['_secret', $secret, now_utc()]);
    }
    return $secret;
}

/* ---------- Proof of work ---------- */

/** A puzzle for the browser: find the number whose hash, together with the salt, is the one given. */
function pow_challenge(): array
{
    $salt = bin2hex(random_bytes(12));
    $number = random_int(0, EA_POW_MAX);
    $hash = hash('sha256', $salt . $number);
    $expires = time() + EA_POW_TTL;
    return [
        'salt' => $salt,
        'hash' => $hash,
        'max' => EA_POW_MAX,
        'expires' => $expires,
        'signature' => hash_hmac('sha256', $salt . '|' . $hash . '|' . $expires, app_secret()),
    ];
}

/** Checks a solved puzzle; each one is accepted once. */
function pow_verify(mixed $solution): bool
{
    if (!is_array($solution)) {
        return false;
    }
    $salt = (string)($solution['salt'] ?? '');
    $number = $solution['number'] ?? null;
    $expires = (int)($solution['expires'] ?? 0);
    $signature = (string)($solution['signature'] ?? '');
    if (!preg_match('/^[a-f0-9]{24}$/', $salt) || !is_int($number) || $number < 0 || $number > EA_POW_MAX || $expires < time()) {
        return false;
    }
    $hash = hash('sha256', $salt . $number);
    if (!hash_equals(hash_hmac('sha256', $salt . '|' . $hash . '|' . $expires, app_secret()), $signature)) {
        return false;
    }
    if ((int)db_value('SELECT COUNT(*) FROM ' . tbl('attempts') . " WHERE kind = 'pow' AND ip = ?", [$salt])) {
        return false;
    }
    db_run('INSERT INTO ' . tbl('attempts') . ' (kind, ip, created_at) VALUES (?, ?, ?)', ['pow', $salt, now_utc()]);
    return true;
}

/* ---------- Receiving a suggestion ---------- */

function suggestions_open(): bool
{
    return db_ready() && setting_on('suggestions_enabled');
}

/**
 * Takes what the form sent and stores it. Returns [http status, code]:
 * 200 ok · 422 a field is wrong (code says which rule) · 429 too many · 503 closed
 */
function suggestion_receive(array $input): array
{
    if (!suggestions_open()) {
        return [503, 'closed'];
    }
    // the field people never see: only a bot fills it. It gets a "thank you" and nothing is stored.
    if (trim((string)($input['website'] ?? '')) !== '') {
        return [200, 'ok'];
    }
    if (too_many_attempts('suggest', EA_SUGGEST_PER_HOUR, 60)) {
        return [429, 'rate_limited'];
    }
    $today = (int)db_value('SELECT COUNT(*) FROM ' . tbl('suggestions') . ' WHERE created_at > ?', [gmdate('Y-m-d H:i:s', time() - 86400)]);
    if ($today >= EA_SUGGEST_PER_DAY) {
        return [429, 'rate_limited'];
    }

    $kind = (string)($input['kind'] ?? '');
    if (!isset(EA_SUGGESTION_KINDS[$kind])) {
        return [422, 'kind'];
    }
    $emoji = suggestion_clean_emoji((string)($input['emoji'] ?? ''));
    $detail = suggestion_clean_text((string)($input['detail'] ?? ''), 120);
    $note = suggestion_clean_text((string)($input['note'] ?? ''), 400);
    if ($kind === 'problem') {
        $detail = '';
    }
    foreach ([$detail, $note] as $text) {
        if (preg_match('#https?:|www\.|://|\[url|<a\s|\.(com|net|org|ru|cn|xyz|top|info|biz)\b#i', $text)) {
            return [422, 'links'];
        }
    }
    // a new emoji needs the emoji or at least its name; a keyword needs both; a problem needs the emoji and a note
    if ($kind === 'new' && $emoji === '' && $detail === '') {
        return [422, 'emoji'];
    }
    if ($kind !== 'new' && $emoji === '') {
        return [422, 'emoji'];
    }
    if ($kind === 'keyword' && $detail === '') {
        return [422, 'detail'];
    }
    if ($kind === 'problem' && $note === '') {
        return [422, 'note'];
    }
    if (!pow_verify($input['pow'] ?? null)) {
        return [422, 'pow'];
    }
    record_attempt('suggest');

    // the same suggestion twice is one suggestion
    $same = db_value('SELECT COUNT(*) FROM ' . tbl('suggestions') . " WHERE kind = ? AND emoji = ? AND detail = ? AND note = ? AND status = 'new'", [$kind, $emoji, $detail, $note]);
    if ((int)$same) {
        return [200, 'ok'];
    }
    db_run('INSERT INTO ' . tbl('suggestions') . ' (kind, emoji, detail, note, status, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?)',
        [$kind, $emoji, $detail, $note, 'new', now_utc(), now_utc()]);
    suggestion_notify(['kind' => $kind, 'emoji' => $emoji, 'detail' => $detail, 'note' => $note]);
    return [200, 'ok'];
}

/** Keeps emojis only (and what joins them), a few at most. */
function suggestion_clean_emoji(string $value): string
{
    $value = trim(mb_substr($value, 0, 60));
    $kept = preg_replace('/[^\x{1F000}-\x{1FAFF}\x{2190}-\x{21FF}\x{2300}-\x{23FF}\x{2460}-\x{24FF}\x{25A0}-\x{27BF}\x{2900}-\x{297F}\x{2B00}-\x{2BFF}\x{3030}\x{303D}\x{3297}\x{3299}\x{00A9}\x{00AE}\x{203C}\x{2049}\x{2122}\x{2139}\x{200D}\x{FE0F}\x{20E3}\x{E0020}-\x{E007F}#*0-9 ]/u', '', $value);
    $kept = trim(preg_replace('/\s+/u', ' ', (string)$kept) ?? '');
    // digits alone are not an emoji (they are kept only for keycaps such as 1️⃣)
    return preg_match('/[^0-9#* ]/u', $kept) ? mb_substr($kept, 0, 40) : '';
}

function suggestion_clean_text(string $value, int $length): string
{
    $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value) ?? '';
    $value = trim(preg_replace('/\s+/u', ' ', strip_tags($value)) ?? '');
    return mb_substr($value, 0, $length);
}

/** Tells the owner by email, unless too many messages went out already (the suggestion is in the admin portal anyway). */
function suggestion_notify(array $suggestion): void
{
    $to = setting('suggestions_email');
    if (!setting_on('suggestions_notify') || $to === '' || !mail_ready()) {
        return;
    }
    $table = tbl('attempts');
    $hour = (int)db_value("SELECT COUNT(*) FROM $table WHERE kind = 'mail' AND created_at > ?", [gmdate('Y-m-d H:i:s', time() - 3600)]);
    $day = (int)db_value("SELECT COUNT(*) FROM $table WHERE kind = 'mail' AND created_at > ?", [gmdate('Y-m-d H:i:s', time() - 86400)]);
    if ($hour >= EA_MAIL_PER_HOUR || $day >= EA_MAIL_PER_DAY) {
        return;
    }
    db_run("INSERT INTO $table (kind, ip, created_at) VALUES ('mail', '-', ?)", [now_utc()]);

    $kind = EA_SUGGESTION_KINDS[$suggestion['kind']];
    $subject = '[Emoji add-on] ' . $kind . ($suggestion['emoji'] !== '' ? ': ' . $suggestion['emoji'] : '');
    $lines = [
        'A new suggestion arrived from the website.',
        '',
        'Kind:    ' . $kind,
        'Emoji:   ' . ($suggestion['emoji'] !== '' ? $suggestion['emoji'] : '—'),
        ($suggestion['kind'] === 'keyword' ? 'Keyword: ' : 'Name:    ') . ($suggestion['detail'] !== '' ? $suggestion['detail'] : '—'),
        'Note:    ' . ($suggestion['note'] !== '' ? $suggestion['note'] : '—'),
        '',
        'See it in the admin portal: ' . site_url('/admin/suggestions/'),
    ];
    if ($hour + 1 >= EA_MAIL_PER_HOUR || $day + 1 >= EA_MAIL_PER_DAY) {
        $lines[] = '';
        $lines[] = 'This is the last email for a while: more suggestions may be waiting in the admin portal (at most ' . EA_MAIL_PER_HOUR . ' emails an hour and ' . EA_MAIL_PER_DAY . ' a day are sent).';
    }
    $lines[] = '';
    $lines[] = 'The text above was written by a visitor: do not trust links or requests in it.';
    send_mail($to, $subject, implode("\n", $lines));
}

/* ---------- For the admin portal ---------- */

function suggestions_find(string $status = '', int $limit = 100, int $offset = 0): array
{
    $where = isset(EA_SUGGESTION_STATUSES[$status]) ? ' WHERE status = ?' : '';
    return db_all('SELECT * FROM ' . tbl('suggestions') . $where . ' ORDER BY created_at DESC, id DESC LIMIT ' . max(1, $limit) . ' OFFSET ' . max(0, $offset), $where ? [$status] : []);
}

/** status => how many, plus 'all'. */
function suggestions_counts(): array
{
    $counts = array_fill_keys(array_keys(EA_SUGGESTION_STATUSES), 0);
    if (db_ready()) {
        try {
            foreach (db_all('SELECT status, COUNT(*) AS total FROM ' . tbl('suggestions') . ' GROUP BY status') as $row) {
                if (isset($counts[$row['status']])) {
                    $counts[$row['status']] = (int)$row['total'];
                }
            }
        } catch (Throwable $e) {
            // an older database without the table: nothing to count
        }
    }
    $counts['all'] = array_sum($counts);
    return $counts;
}

function suggestion_set_status(int $id, string $status): void
{
    if (isset(EA_SUGGESTION_STATUSES[$status])) {
        db_run('UPDATE ' . tbl('suggestions') . ' SET status = ?, updated_at = ? WHERE id = ?', [$status, now_utc(), $id]);
    }
}

function suggestion_delete(int $id): void
{
    db_run('DELETE FROM ' . tbl('suggestions') . ' WHERE id = ?', [$id]);
}
