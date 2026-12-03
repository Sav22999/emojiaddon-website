<?php
/**
 * Local development only: makes PHP's built-in server behave like Apache with the .htaccess of the site.
 *
 *   php -S localhost:8094 router.php
 */

declare(strict_types=1);

$path = (string)parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$file = __DIR__ . $path;

// What .htaccess keeps private
if (preg_match('#^/(include|data|setup|lang|admin/include|_wordpress-old|\.git|\.idea|\.claude)(/|$)#', $path)
    || (preg_match('#/\.[^/]+#', $path) && !str_starts_with($path, '/.well-known/'))
    || preg_match('#\.(md|sql|sqlite|log|sample)$#', $path)
    || in_array($path, ['/router.php', '/route.php'], true)) {
    http_response_code(404);
    require __DIR__ . '/errors/404/index.php';
    return true;
}

if ($path !== '/' && is_file($file)) {
    return false; // served as it is (PHP files are run)
}
if (is_dir($file) && is_file(rtrim($file, '/') . '/index.php')) {
    if (!str_ends_with($path, '/')) {
        header('Location: ' . $path . '/', true, 301);
        return true;
    }
    require rtrim($file, '/') . '/index.php';
    return true;
}

require __DIR__ . '/route.php';
return true;
