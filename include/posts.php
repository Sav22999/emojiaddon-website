<?php
/**
 * Posts: release notes, news and help articles. One table, three types.
 */

declare(strict_types=1);

/** type => [admin label (plural), admin label (singular), public base path, icon] */
function post_types(): array
{
    return [
        'release' => ['Release notes', 'Release note', '/release-notes/', 'rocket'],
        'news' => ['News', 'News article', '/news/', 'newspaper'],
        'help' => ['Help articles', 'Help article', '/help/', 'life-buoy'],
    ];
}

function post_url(array $post): string
{
    $types = post_types();
    return ($types[$post['type']][2] ?? '/news/') . $post['slug'] . '/';
}

/** Condition and parameters for "visible to visitors": published and not scheduled for later. */
function posts_public_where(): array
{
    return ["status = 'published' AND published_at <= ?", [now_utc()]];
}

/**
 * Lists posts. Options: type (string or array), public (bool, default true), limit, offset, search, status.
 * Never throws: when the database is not reachable the list is empty.
 */
function posts_find(array $options = []): array
{
    if (!db_ready()) {
        return [];
    }
    [$where, $params] = posts_where($options);
    $sql = 'SELECT * FROM ' . tbl('posts') . " WHERE $where ORDER BY published_at DESC, id DESC";
    if (isset($options['limit'])) {
        $sql .= ' LIMIT ' . max(1, (int)$options['limit']) . ' OFFSET ' . max(0, (int)($options['offset'] ?? 0));
    }
    try {
        return db_all($sql, $params);
    } catch (Throwable $e) {
        return [];
    }
}

function posts_count(array $options = []): int
{
    if (!db_ready()) {
        return 0;
    }
    [$where, $params] = posts_where($options);
    try {
        return (int)db_value('SELECT COUNT(*) FROM ' . tbl('posts') . " WHERE $where", $params);
    } catch (Throwable $e) {
        return 0;
    }
}

function posts_where(array $options): array
{
    $where = ['1 = 1'];
    $params = [];
    if ($options['public'] ?? true) {
        [$condition, $values] = posts_public_where();
        $where[] = $condition;
        $params = array_merge($params, $values);
    }
    if (!empty($options['type'])) {
        $types = array_values(array_intersect((array)$options['type'], array_keys(post_types())));
        if ($types) {
            $where[] = 'type IN (' . implode(',', array_fill(0, count($types), '?')) . ')';
            $params = array_merge($params, $types);
        }
    }
    if (!empty($options['status']) && in_array($options['status'], ['draft', 'published'], true)) {
        $where[] = 'status = ?';
        $params[] = $options['status'];
    }
    if (!empty($options['search'])) {
        $where[] = '(title LIKE ? OR content LIKE ?)';
        $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], (string)$options['search']) . '%';
        $params[] = $like;
        $params[] = $like;
    }
    return [implode(' AND ', $where), $params];
}

function post_by_slug(string $slug, bool $public = true): ?array
{
    if (!db_ready() || !preg_match('/^[a-z0-9-]{1,160}$/', $slug)) {
        return null;
    }
    $sql = 'SELECT * FROM ' . tbl('posts') . ' WHERE slug = ?';
    $params = [$slug];
    if ($public) {
        [$condition, $values] = posts_public_where();
        $sql .= " AND $condition";
        $params = array_merge($params, $values);
    }
    try {
        return db_row($sql, $params);
    } catch (Throwable $e) {
        return null;
    }
}

/** A post by the address it had on the old WordPress site (/2024/slug/), for redirects. */
function post_by_old_slug(string $slug): ?array
{
    if (!db_ready() || !preg_match('/^[a-z0-9-]{1,160}$/', $slug)) {
        return null;
    }
    [$condition, $values] = posts_public_where();
    try {
        return db_row('SELECT * FROM ' . tbl('posts') . " WHERE (slug = ? OR legacy_slug = ?) AND $condition", array_merge([$slug, $slug], $values));
    } catch (Throwable $e) {
        return null;
    }
}

function post_by_id(int $id): ?array
{
    return db_row('SELECT * FROM ' . tbl('posts') . ' WHERE id = ?', [$id]);
}

/** The newer and the older post of the same type, for the links at the end of an article. */
function post_neighbours(array $post): array
{
    [$condition, $values] = posts_public_where();
    $table = tbl('posts');
    try {
        $newer = db_row("SELECT * FROM $table WHERE type = ? AND $condition AND (published_at > ? OR (published_at = ? AND id > ?)) ORDER BY published_at ASC, id ASC LIMIT 1",
            array_merge([$post['type']], $values, [$post['published_at'], $post['published_at'], $post['id']]));
        $older = db_row("SELECT * FROM $table WHERE type = ? AND $condition AND (published_at < ? OR (published_at = ? AND id < ?)) ORDER BY published_at DESC, id DESC LIMIT 1",
            array_merge([$post['type']], $values, [$post['published_at'], $post['published_at'], $post['id']]));
    } catch (Throwable $e) {
        return [null, null];
    }
    return [$newer, $older];
}

/**
 * Creates or updates a post. Returns [id, errors]: errors is a list of messages, empty when it was saved.
 */
function post_save(array $input, ?int $id = null): array
{
    $errors = [];
    $type = (string)($input['type'] ?? '');
    if (!isset(post_types()[$type])) {
        $errors[] = 'Choose what kind of post this is.';
    }
    $title = trim(mb_substr((string)($input['title'] ?? ''), 0, 255));
    $version = trim(mb_substr((string)($input['version'] ?? ''), 0, 32));
    if ($type === 'release') {
        if ($version === '' || !preg_match('/^[0-9][0-9a-z.\-–]*$/iu', $version)) {
            $errors[] = 'A release note needs a version number, such as 3.27.';
        }
        if ($title === '' && $version !== '') {
            $title = 'Emoji ' . $version;
        }
    } else {
        $version = '';
    }
    if ($title === '') {
        $errors[] = 'The title is missing.';
    }
    $slug = slugify((string)($input['slug'] ?? ''));
    if ($slug === '') {
        $slug = slugify($title);
    }
    if ($slug === '') {
        $errors[] = 'The address (slug) is missing.';
    } elseif (db_value('SELECT COUNT(*) FROM ' . tbl('posts') . ' WHERE slug = ? AND id <> ?', [$slug, (int)$id])) {
        $errors[] = 'Another post already uses the address “' . $slug . '”.';
    }
    $content = sanitize_html((string)($input['content'] ?? ''));
    if ($content === '') {
        $errors[] = 'The content is empty.';
    }
    $status = ($input['status'] ?? '') === 'published' ? 'published' : 'draft';
    $published = strtotime(str_replace('T', ' ', (string)($input['published_at'] ?? '')) . ' UTC');
    $publishedAt = $published ? gmdate('Y-m-d H:i:s', $published) : now_utc();
    // the banner of a post is drawn by the site: what can be chosen is its emoji (kept in the column "cover")
    $cover = trim(mb_substr((string)($input['cover'] ?? ''), 0, 16));
    if (preg_match('/[\p{L}\p{N}\/.:<>"\']/u', $cover)) {
        $cover = '';
    }
    $summary = trim(mb_substr(str_replace(["\r", "\n"], ' ', (string)($input['summary'] ?? '')), 0, 500));

    if ($errors) {
        return [$id, $errors];
    }

    $values = [$type, $slug, $title, $version !== '' ? $version : null, $summary !== '' ? $summary : null, $content, $cover !== '' ? $cover : null, $status, $publishedAt, now_utc()];
    if ($id) {
        db_run('UPDATE ' . tbl('posts') . ' SET type = ?, slug = ?, title = ?, version = ?, summary = ?, content = ?, cover = ?, status = ?, published_at = ?, updated_at = ? WHERE id = ?',
            array_merge($values, [$id]));
    } else {
        db_run('INSERT INTO ' . tbl('posts') . ' (type, slug, title, version, summary, content, cover, status, published_at, updated_at, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            array_merge($values, [now_utc()]));
        $id = (int)db()->lastInsertId();
    }
    return [$id, []];
}

function post_delete(int $id): void
{
    db_run('DELETE FROM ' . tbl('posts') . ' WHERE id = ?', [$id]);
}

/** Short text for cards and meta descriptions: the summary when there is one, otherwise the beginning of the content. */
function post_summary(array $post, int $length = 170): string
{
    $summary = trim((string)($post['summary'] ?? ''));
    return $summary !== '' ? $summary : excerpt((string)$post['content'], $length);
}

/** Fills an empty database with the content of the old site. Returns how many posts were added. */
/**
 * Posts of setup/seed/posts.json marked with "sync": "<tag>" (a new release note, a new or rewritten guide, uploaded
 * with the site) reach a site that is already installed: added when missing, rewritten when present, once per tag
 * (setting seed_synced remembers them, so a post deleted in the portal does not come back). A new release becomes the
 * current version. Runs when the admin dashboard opens. Returns how many posts were added or updated.
 */
function posts_sync_seed(): int
{
    $file = EA_ROOT . '/setup/seed/posts.json';
    if (!db_ready() || !is_file($file)) {
        return 0;
    }
    $seed = json_decode((string)file_get_contents($file), true);
    if (!is_array($seed)) {
        return 0;
    }
    $done = array_filter(explode(' ', setting('seed_synced')));
    $changed = 0;
    foreach ($seed as $post) {
        $key = ($post['slug'] ?? '') . '@' . ($post['sync'] ?? '');
        if (empty($post['sync']) || in_array($key, $done, true)) {
            continue;
        }
        $content = sanitize_html((string)$post['content']);
        $existing = post_by_slug((string)$post['slug'], false);
        if ($existing) {
            // the date too: a guide planned for later stays hidden until its day (posts_public_where)
            db_run('UPDATE ' . tbl('posts') . ' SET title = ?, content = ?, cover = ?, published_at = ?, updated_at = ? WHERE id = ?',
                [$post['title'], $content, $post['cover'] ?? null, $post['published_at'], now_utc(), $existing['id']]);
        } else {
            db_run('INSERT INTO ' . tbl('posts') . ' (type, slug, legacy_slug, title, version, summary, content, cover, status, published_at, created_at, updated_at) VALUES (?, ?, NULL, ?, ?, NULL, ?, ?, ?, ?, ?, ?)', [
                $post['type'], $post['slug'], $post['title'], $post['version'] ?? null, $content, $post['cover'] ?? null, 'published',
                $post['published_at'], now_utc(), now_utc(),
            ]);
        }
        $changed++;
        $done[] = $key;
        if ($post['type'] === 'release' && version_compare((string)$post['version'], setting('addon_version'), '>')) {
            settings_save(['addon_version' => (string)$post['version']] + (!empty($post['emoji_standard']) ? ['emoji_standard' => (string)$post['emoji_standard']] : []));
        }
    }
    if ($changed) {
        settings_save(['seed_synced' => implode(' ', array_slice($done, -60))]);
    }
    return $changed;
}

function posts_seed(): int
{
    $file = EA_ROOT . '/setup/seed/posts.json';
    if (!is_file($file) || (int)db_value('SELECT COUNT(*) FROM ' . tbl('posts')) > 0) {
        return 0;
    }
    $posts = json_decode((string)file_get_contents($file), true);
    if (!is_array($posts)) {
        return 0;
    }
    $added = 0;
    $pdo = db();
    $pdo->beginTransaction();
    foreach ($posts as $post) {
        db_run('INSERT INTO ' . tbl('posts') . ' (type, slug, legacy_slug, title, version, summary, content, cover, status, published_at, created_at, updated_at) VALUES (?, ?, ?, ?, ?, NULL, ?, ?, ?, ?, ?, ?)', [
            $post['type'], $post['slug'], $post['legacy_slug'] ?? null, $post['title'], $post['version'] ?? null,
            sanitize_html((string)$post['content']), $post['cover'] ?? null, 'published', $post['published_at'], $post['published_at'], now_utc(),
        ]);
        $added++;
    }
    $pdo->commit();
    return $added;
}
