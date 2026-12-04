<?php
/**
 * Database: MySQL/MariaDB in production, SQLite for local development. Same queries on both.
 * Dates are stored in UTC as "YYYY-MM-DD HH:MM:SS".
 */

declare(strict_types=1);

function db_driver(): string
{
    return config('db_driver') === 'sqlite' ? 'sqlite' : 'mysql';
}

function db_configured(): bool
{
    if (config('db_driver') === 'sqlite') {
        return config('sqlite_file') !== '';
    }
    return config('db_driver') === 'mysql' && config('db_name') !== '' && config('db_user') !== '';
}

/** The connection, opened the first time it is needed. Throws when the site is not configured or the server is down. */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    if (!db_configured()) {
        throw new RuntimeException('The database is not configured: copy include/credentials-sample.php to include/credentials.php.');
    }
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];
    if (db_driver() === 'sqlite') {
        $file = config('sqlite_file');
        if (!is_dir(dirname($file))) {
            @mkdir(dirname($file), 0755, true);
        }
        $pdo = new PDO('sqlite:' . $file, null, null, $options);
        $pdo->exec('PRAGMA foreign_keys = ON');
        $pdo->exec('PRAGMA journal_mode = WAL');
    } else {
        $dsn = 'mysql:host=' . config('db_host') . ';dbname=' . config('db_name') . ';charset=utf8mb4';
        $pdo = new PDO($dsn, config('db_user'), config('db_pass'), $options);
        $pdo->exec("SET time_zone = '+00:00'");
    }
    return $pdo;
}

/** Full name of a table of this site. */
function tbl(string $name): string
{
    return config('prefix') . $name;
}

function db_run(string $sql, array $params = []): PDOStatement
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

function db_all(string $sql, array $params = []): array
{
    return db_run($sql, $params)->fetchAll();
}

function db_row(string $sql, array $params = []): ?array
{
    $row = db_run($sql, $params)->fetch();
    return $row === false ? null : $row;
}

function db_value(string $sql, array $params = []): mixed
{
    $value = db_run($sql, $params)->fetchColumn();
    return $value === false ? null : $value;
}

/** True when the tables exist (the site is installed). The answer is remembered for the request. */
function db_ready(): bool
{
    static $ready = null;
    if ($ready !== null) {
        return $ready;
    }
    if (!db_configured()) {
        return $ready = false;
    }
    try {
        db()->query('SELECT 1 FROM ' . tbl('settings') . ' LIMIT 1');
        $ready = true;
    } catch (Throwable $e) {
        $ready = false;
    }
    return $ready;
}

/** Creates the tables that are missing. Safe to run again. */
function db_install(): void
{
    $sqlite = db_driver() === 'sqlite';
    $id = $sqlite ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY';
    $end = $sqlite ? '' : ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
    $text = $sqlite ? 'TEXT' : 'MEDIUMTEXT';
    $int = $sqlite ? 'INTEGER' : 'INT UNSIGNED';
    // emojis compared in queries: MySQL's unicode collation sees most emojis as the same character, so compare bytes
    $emoji = $sqlite ? 'VARCHAR(64)' : 'VARCHAR(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin';
    // OpenID Connect identifiers: up to 255 ASCII characters where "aB" and "Ab" are two different people
    $subject = $sqlite ? 'VARCHAR(255)' : 'VARCHAR(255) CHARACTER SET ascii COLLATE ascii_bin';

    $tables = [
        'posts' => "id $id,
            type VARCHAR(16) NOT NULL,
            slug VARCHAR(160) NOT NULL,
            legacy_slug VARCHAR(160) NULL,
            title VARCHAR(255) NOT NULL,
            version VARCHAR(32) NULL,
            summary VARCHAR(500) NULL,
            content $text NOT NULL,
            cover VARCHAR(255) NULL,
            status VARCHAR(16) NOT NULL DEFAULT 'draft',
            published_at DATETIME NOT NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL",
        'settings' => "name VARCHAR(64) NOT NULL PRIMARY KEY,
            value TEXT NOT NULL,
            updated_at DATETIME NOT NULL",
        'admins' => "id $id,
            username VARCHAR(64) NOT NULL,
            password_hash VARCHAR(255) NOT NULL,
            savaccount_sub $subject NULL,
            savaccount_email VARCHAR(255) NULL,
            created_at DATETIME NOT NULL,
            last_login_at DATETIME NULL",
        'admin_sessions' => "id $id,
            admin_id $int NOT NULL,
            token_hash CHAR(64) NOT NULL,
            csrf CHAR(64) NOT NULL,
            ip VARCHAR(45) NOT NULL,
            user_agent VARCHAR(255) NOT NULL,
            created_at DATETIME NOT NULL,
            last_seen_at DATETIME NOT NULL,
            expires_at DATETIME NOT NULL",
        'attempts' => "id $id,
            kind VARCHAR(16) NOT NULL,
            ip VARCHAR(45) NOT NULL,
            created_at DATETIME NOT NULL",
        'events' => "id $id,
            slug VARCHAR(80) NOT NULL,
            titles TEXT NOT NULL,
            intros TEXT NULL,
            icon VARCHAR(32) NOT NULL,
            emojis TEXT NOT NULL,
            rule VARCHAR(40) NOT NULL,
            lead_days $int NOT NULL DEFAULT 7,
            duration_days $int NOT NULL DEFAULT 1,
            enabled $int NOT NULL DEFAULT 1,
            home $int NOT NULL DEFAULT 1,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL",
        'suggestions' => "id $id,
            kind VARCHAR(16) NOT NULL,
            emoji VARCHAR(64) NOT NULL,
            detail VARCHAR(160) NOT NULL,
            note TEXT NOT NULL,
            status VARCHAR(16) NOT NULL DEFAULT 'new',
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL",
        'emoji_week' => "id $id,
            week CHAR(8) NOT NULL,
            emoji $emoji NOT NULL,
            curiosity $text NULL,
            chosen_by VARCHAR(8) NOT NULL DEFAULT 'auto',
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL",
        'emoji_week_pool' => "id $id,
            emoji $emoji NOT NULL,
            curiosity $text NOT NULL,
            months VARCHAR(40) NOT NULL DEFAULT '',
            events VARCHAR(255) NOT NULL DEFAULT '',
            enabled $int NOT NULL DEFAULT 1,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL",
    ];
    // columns added after the first version: the tables of a site installed before them get them here
    $added = [
        ['admins', 'savaccount_sub', "$subject NULL"],
        ['admins', 'savaccount_email', 'VARCHAR(255) NULL'],
    ];
    $indexes = [
        ['posts', 'uq_slug', 'slug', true],
        ['posts', 'idx_list', 'status, type, published_at', false],
        ['posts', 'idx_legacy', 'legacy_slug', false],
        ['admins', 'uq_username', 'username', true],
        ['admins', 'uq_savaccount', 'savaccount_sub', true],
        ['admin_sessions', 'uq_token', 'token_hash', true],
        ['attempts', 'idx_attempts', 'kind, ip, created_at', false],
        ['events', 'uq_event_slug', 'slug', true],
        ['suggestions', 'idx_suggestions', 'status, created_at', false],
        ['emoji_week', 'uq_week', 'week', true],
        ['emoji_week_pool', 'uq_pool_emoji', 'emoji', true],
    ];

    $pdo = db();
    foreach ($tables as $name => $columns) {
        $pdo->exec('CREATE TABLE IF NOT EXISTS ' . tbl($name) . " ($columns)$end");
    }
    foreach ($added as [$table, $column, $definition]) {
        if (!db_column_exists($table, $column)) {
            $pdo->exec('ALTER TABLE ' . tbl($table) . " ADD COLUMN $column $definition");
        }
    }
    foreach ($indexes as [$table, $index, $columns, $unique]) {
        $full = tbl($table) . '_' . $index;
        if ($sqlite) {
            $pdo->exec('CREATE ' . ($unique ? 'UNIQUE ' : '') . "INDEX IF NOT EXISTS $full ON " . tbl($table) . " ($columns)");
            continue;
        }
        $exists = db_value(
            'SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = ? AND index_name = ?',
            [tbl($table), $full]
        );
        if (!(int)$exists) {
            $pdo->exec('CREATE ' . ($unique ? 'UNIQUE ' : '') . "INDEX $full ON " . tbl($table) . " ($columns)");
        }
    }
}

function db_column_exists(string $table, string $column): bool
{
    if (db_driver() === 'sqlite') {
        foreach (db_all('PRAGMA table_info(' . tbl($table) . ')') as $info) {
            if ($info['name'] === $column) {
                return true;
            }
        }
        return false;
    }
    return (bool)(int)db_value(
        'SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?',
        [tbl($table), $column]
    );
}

/** Counts recent attempts of a kind from this address and says whether the limit is reached. */
function too_many_attempts(string $kind, int $max, int $minutes): bool
{
    $since = gmdate('Y-m-d H:i:s', time() - $minutes * 60);
    $count = (int)db_value('SELECT COUNT(*) FROM ' . tbl('attempts') . ' WHERE kind = ? AND ip = ? AND created_at > ?', [$kind, client_ip(), $since]);
    return $count >= $max;
}

function record_attempt(string $kind): void
{
    db_run('INSERT INTO ' . tbl('attempts') . ' (kind, ip, created_at) VALUES (?, ?, ?)', [$kind, client_ip(), now_utc()]);
    if (random_int(1, 20) === 1) {
        db_run('DELETE FROM ' . tbl('attempts') . ' WHERE created_at < ?', [gmdate('Y-m-d H:i:s', time() - 86400)]);
    }
}
