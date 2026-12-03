<?php
/** A small puzzle for the browser to solve before a suggestion is accepted (see include/suggestions.php). */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/include/app.php';
require_once EA_ROOT . '/include/suggestions.php';

header('Cache-Control: no-store');
if (!suggestions_open()) {
    json_out(['ok' => false, 'error' => 'closed'], 503);
}
try {
    if (too_many_attempts('challenge', 40, 60)) {
        json_out(['ok' => false, 'error' => 'rate_limited'], 429);
    }
    record_attempt('challenge');
    json_out(pow_challenge());
} catch (Throwable $e) {
    json_out(['ok' => false, 'error' => 'generic'], 500);
}
