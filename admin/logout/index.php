<?php
/** Admin portal: sign out (a POST from the side menu). */

declare(strict_types=1);

require_once dirname(__DIR__) . '/include/layout.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($admin = admin_current())) {
    csrf_check($admin);
    admin_logout();
}
redirect('/admin/login/');
