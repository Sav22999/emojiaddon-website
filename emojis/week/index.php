<?php
/** Emoji of the week: this week's emoji, with everything about it, and the archive of the past weeks. */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/include/app.php';
require_once EA_ROOT . '/include/emoji-week.php';

$entry = emoji_week_current();
$isCurrent = true;
$canonical = '/emojis/week/';
require EA_ROOT . '/include/emoji-week-page.php';
