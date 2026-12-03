<?php
/** Receives a suggestion from the "All emojis" page. JSON in, JSON out. */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/include/app.php';
require_once EA_ROOT . '/include/suggestions.php';

header('Cache-Control: no-store');
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    json_out(['ok' => false, 'error' => 'generic'], 405);
}
if (!str_starts_with(strtolower((string)($_SERVER['CONTENT_TYPE'] ?? '')), 'application/json')) {
    json_out(['ok' => false, 'error' => 'generic'], 415);
}
// only the pages of this site send suggestions
$origin = (string)($_SERVER['HTTP_ORIGIN'] ?? '');
if ($origin !== '') {
    $from = parse_url($origin, PHP_URL_HOST) . (parse_url($origin, PHP_URL_PORT) ? ':' . parse_url($origin, PHP_URL_PORT) : '');
    if ($from !== (string)($_SERVER['HTTP_HOST'] ?? '')) {
        json_out(['ok' => false, 'error' => 'generic'], 403);
    }
}
$body = (string)file_get_contents('php://input', false, null, 0, 8192);
$input = json_decode($body, true);
if (!is_array($input)) {
    json_out(['ok' => false, 'error' => 'generic'], 400);
}
try {
    [$status, $code] = suggestion_receive($input);
} catch (Throwable $e) {
    error_log('emojiaddon suggest: ' . $e->getMessage());
    json_out(['ok' => false, 'error' => 'generic'], 500);
}
json_out($status === 200 ? ['ok' => true] : ['ok' => false, 'error' => $code], $status);
