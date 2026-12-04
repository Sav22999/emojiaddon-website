<?php
/** Release notes moved into News (filter "Release notes"), with the same timeline: the old address redirects there. */

declare(strict_types=1);

require_once dirname(__DIR__) . '/include/app.php';

redirect('/news/?type=release', 301);
