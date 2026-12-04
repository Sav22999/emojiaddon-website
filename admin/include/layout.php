<?php
/**
 * Admin portal: the frame of every page (head, side menu, messages) and a few helpers for forms.
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/include/app.php';
require_once EA_ROOT . '/admin/include/auth.php';
require_once EA_ROOT . '/include/events.php';
require_once EA_ROOT . '/include/suggestions.php';

/** Messages shown after a redirect: /admin/…/?ok=saved */
const EA_ADMIN_MESSAGES = [
    'saved' => 'Saved.',
    'created' => 'Created.',
    'deleted' => 'Deleted.',
    'uploaded' => 'Uploaded.',
    'updated' => 'Updated.',
    'password' => 'Password changed. The other sessions were signed out.',
    'welcome' => 'Welcome! The site is installed.',
    'linked' => 'SavAccount linked: from now on you can also sign in with it.',
    'unlinked' => 'SavAccount unlinked: it no longer signs you in.',
];

/** $refresh: a path of the site to go on to at once (the page itself starts that visit, see admin/include/savaccount.php). */
function admin_head(string $title, bool $bare = false, string $refresh = ''): void
{
    send_security_headers(true);
    ?>
<!DOCTYPE html>
<html lang="en" class="sav-style-glass sav-theme-auto">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
<?php if ($refresh !== ''): ?>
    <meta http-equiv="refresh" content="0; url=<?= e($refresh) ?>">
<?php endif; ?>
    <title><?= e($title) ?> — Emoji admin</title>
    <link rel="icon" href="/favicon.ico" sizes="32x32">
    <link rel="icon" href="/images/icon.svg" type="image/svg+xml">
    <script src="<?= e(asset('/js/theme.js')) ?>"></script>
    <link rel="stylesheet" href="<?= e(SAV_BASE) ?>sav.css" integrity="<?= e(SAV_CSS_SRI) ?>" crossorigin="anonymous">
    <link rel="stylesheet" href="<?= e(asset('/css/style.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('/admin/admin.css')) ?>">
    <script src="<?= e(SAV_BASE) ?>sav.js" defer integrity="<?= e(SAV_JS_SRI) ?>" crossorigin="anonymous"></script>
    <script src="<?= e(asset('/js/script.js')) ?>" defer></script>
    <script src="<?= e(asset('/admin/admin.js')) ?>" defer></script>
</head>
<body class="sav-base admin<?= $bare ? ' admin--bare' : '' ?>">
<div class="backdrop" aria-hidden="true"></div>
<?php
}

/** Opens a page of the portal. $active is the id of the current item of the menu. */
function admin_start(string $title, string $active, array $admin): void
{
    $new = suggestions_counts()['new'];
    $menu = [
        'Content' => [
            'dashboard' => ['/admin/', 'layout-dashboard', 'Dashboard'],
            'release' => ['/admin/posts/?type=release', 'rocket', 'Release notes'],
            'news' => ['/admin/posts/?type=news', 'newspaper', 'News'],
            'help' => ['/admin/posts/?type=help', 'life-buoy', 'Help articles'],
            'media' => ['/admin/media/', 'image', 'Media'],
        ],
        'Emojis' => [
            'events' => ['/admin/events/', 'calendar-days', 'Events'],
            'emoji-week' => ['/admin/emoji-week/', 'star', 'Emoji of the week'],
            'suggestions' => ['/admin/suggestions/', 'lightbulb', 'Suggestions'],
            'emoji-data' => ['/admin/emoji-data/', 'database', 'Emoji data'],
        ],
        'Site' => [
            'settings' => ['/admin/settings/', 'settings', 'Settings'],
            'account' => ['/admin/account/', 'user', 'Account'],
        ],
    ];
    admin_head($title);
    ?>
<div class="admin-shell">
    <aside class="admin-side glass">
        <a class="brand" href="/admin/"><img src="/images/icon.svg" width="30" height="30" alt=""><span>Emoji <small>admin</small></span></a>
        <nav aria-label="Admin">
<?php foreach ($menu as $group => $items): ?>
            <p class="admin-side-label"><?= e($group) ?></p>
<?php foreach ($items as $id => [$href, $icon, $label]): ?>
            <a href="<?= e($href) ?>"<?= $id === $active ? ' aria-current="page"' : '' ?>>
                <sav-icon name="<?= e($icon) ?>"></sav-icon><span><?= e($label) ?></span>
<?php if ($id === 'suggestions' && $new > 0): ?>
                <sav-badge variant="danger" pill><?= $new ?></sav-badge>
<?php endif; ?>
            </a>
<?php endforeach; endforeach; ?>
        </nav>
        <div class="admin-side-foot">
            <sav-theme-choice icons-only appearance="buttons" size="sm" label="Theme"></sav-theme-choice>
            <a href="/" target="_blank" rel="noopener"><sav-icon name="external-link"></sav-icon><span>View the site</span></a>
            <form method="post" action="/admin/logout/">
                <?= csrf_field() ?>
                <button type="submit" class="admin-link"><sav-icon name="log-out"></sav-icon><span>Sign out (<?= e($admin['username']) ?>)</span></button>
            </form>
        </div>
    </aside>
    <main class="admin-main" id="main">
<?php if ($GLOBALS['ea_maintenance_bypass']): ?>
        <sav-alert variant="warning" heading="Maintenance mode is on">Visitors see the maintenance page. Delete the file <code>.maintenance</code> to reopen the site.</sav-alert>
<?php endif; ?>
<?php $ok = $_GET['ok'] ?? ''; if (is_string($ok) && isset(EA_ADMIN_MESSAGES[$ok])): ?>
        <sav-alert variant="success" closable duration="6000" class="admin-flash"><?= e(EA_ADMIN_MESSAGES[$ok]) ?></sav-alert>
<?php endif; ?>
<?php
}

function admin_end(): void
{
    ?>
    </main>
</div>
<sav-dialog id="admin-confirm" label="Are you sure?" style="--width: 24rem">
    <p data-confirm-text></p>
    <sav-button slot="footer" appearance="ghost" variant="neutral" data-sav-close>Cancel</sav-button>
    <sav-button slot="footer" variant="danger" data-confirm-yes>Delete</sav-button>
</sav-dialog>
</body>
</html>
<?php
}

/** The title of a page with its buttons on the right. */
function admin_title(string $title, string $lead = '', string $actions = ''): void
{
    echo '<header class="admin-title"><div><h1>' . e($title) . '</h1>' . ($lead !== '' ? '<p>' . $lead . '</p>' : '') . '</div>'
        . ($actions !== '' ? '<p class="button-row">' . $actions . '</p>' : '') . '</header>';
}

/** A list of problems above a form. */
function admin_errors(array $errors): void
{
    if (!$errors) {
        return;
    }
    echo '<sav-alert variant="danger" heading="Not saved"><ul class="admin-error-list">';
    foreach ($errors as $error) {
        echo '<li>' . e($error) . '</li>';
    }
    echo '</ul></sav-alert>';
}

/** A date of the database for people: "3 Dec 2026, 10:00". */
function admin_date(?string $datetime): string
{
    $ts = $datetime ? strtotime($datetime . ' UTC') : false;
    return $ts ? gmdate('j M Y, H:i', $ts) : '—';
}

function post_param(string $name, string $default = ''): string
{
    $value = $_POST[$name] ?? $default;
    return is_string($value) ? $value : $default;
}
