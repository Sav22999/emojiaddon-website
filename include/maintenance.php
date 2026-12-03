<?php
/**
 * Maintenance mode: see .maintenance-sample in the root of the site.
 * While the file .maintenance exists every page answers 503, except for who opened a page with ?bypass=<key>.
 */

declare(strict_types=1);

$GLOBALS['ea_maintenance_bypass'] = false;

(static function (): void {
    $file = EA_ROOT . '/.maintenance';
    if (!is_file($file) || PHP_SAPI === 'cli') {
        return;
    }
    $key = trim((string)file_get_contents($file));
    if ($key === '') {
        return;
    }
    $hash = hash('sha256', $key);
    if (isset($_GET['bypass']) && is_string($_GET['bypass']) && hash_equals($key, $_GET['bypass'])) {
        setcookie('maintenance_bypass', $hash, ['expires' => time() + 86400, 'path' => '/', 'secure' => is_https(), 'httponly' => true, 'samesite' => 'Lax']);
        $GLOBALS['ea_maintenance_bypass'] = true;
        return;
    }
    if (isset($_COOKIE['maintenance_bypass']) && is_string($_COOKIE['maintenance_bypass']) && hash_equals($hash, $_COOKIE['maintenance_bypass'])) {
        $GLOBALS['ea_maintenance_bypass'] = true;
        return;
    }
    while (ob_get_level()) {
        ob_end_clean();
    }
    http_response_code(503);
    header('Retry-After: 3600');
    header('Content-Type: text/html; charset=UTF-8');
    header('Cache-Control: no-store');
    require EA_ROOT . '/include/maintenance-page.php';
    exit;
})();
