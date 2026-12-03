<?php
/**
 * Creates the tables and fills them with the content of the old site and the starter set of events.
 * Safe to run again: it only adds what is missing.
 *
 *   php setup/install.php                     tables and content
 *   php setup/install.php --admin=<username>  also creates an administrator (the password is asked, or read from the EA_ADMIN_PASSWORD variable)
 *
 * On a hosting without a shell, open /admin/setup/ in the browser instead: it does the same.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/include/app.php';
require EA_ROOT . '/include/install.php';

try {
    $report = site_install();
} catch (Throwable $e) {
    fwrite(STDERR, 'Installation failed: ' . $e->getMessage() . "\n");
    exit(1);
}
echo 'Database: ' . db_driver() . "\n";
echo "Tables ready. Added: {$report['posts']} posts, {$report['events']} events.\n";

foreach ($argv as $argument) {
    if (!str_starts_with($argument, '--admin=')) {
        continue;
    }
    $username = substr($argument, 8);
    $password = getenv('EA_ADMIN_PASSWORD');
    if ($password === false || $password === '') {
        fwrite(STDOUT, "Password for $username: ");
        $password = trim((string)fgets(STDIN));
    }
    $error = admin_create($username, (string)$password);
    echo $error === null ? "Administrator “{$username}” created.\n" : "Administrator not created: $error\n";
}
