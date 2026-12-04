<?php
/**
 * Installation: used by setup/install.php (command line) and by /admin/setup/ (browser).
 */

declare(strict_types=1);

require_once EA_ROOT . '/include/events.php';
require_once EA_ROOT . '/include/emoji-week.php';
require_once EA_ROOT . '/admin/include/auth.php';

/** Creates what is missing and returns how much content was added: ['posts' => n, 'events' => n, 'emoji_week' => n]. */
function site_install(): array
{
    db_install();
    return ['posts' => posts_seed(), 'events' => events_seed(), 'emoji_week' => emoji_week_seed()];
}
