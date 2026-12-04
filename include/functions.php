<?php
/**
 * Small helpers used everywhere.
 */

declare(strict_types=1);

/** Escape for HTML text and attributes. */
function e(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function config(string $key): string
{
    return (string)($GLOBALS['ea_config'][$key] ?? '');
}

/** A file of the site with its modification time, so browsers fetch a new copy only when it changes. */
function asset(string $path): string
{
    $file = EA_ROOT . $path;
    return $path . (is_file($file) ? '?v=' . filemtime($file) : '');
}

/** Absolute address of a path of the site. */
function site_url(string $path = '/'): string
{
    return config('site_url') . $path;
}

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
}

function client_ip(): string
{
    return substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
}

function request_path(): string
{
    $path = parse_url((string)($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
    return is_string($path) && $path !== '' ? $path : '/';
}

function redirect(string $url, int $code = 302): never
{
    // a temporary redirect depends on who asks (signed in or not, the session, a form): never kept by a cache. The
    // proxy of the hosting kept "/admin/login/ → /admin/" of a signed-in visit and served it to everyone (a loop).
    if ($code !== 301 && $code !== 308) {
        header('Cache-Control: no-store, private');
    }
    header('Location: ' . $url, true, $code);
    exit;
}

function now_utc(): string
{
    return gmdate('Y-m-d H:i:s');
}

/** A date in the language of the page: "28 April 2025". $style: long · medium · short */
function format_date(string $datetime, string $style = 'long'): string
{
    $ts = strtotime($datetime . ' UTC');
    if ($ts === false) {
        return '';
    }
    if (class_exists('IntlDateFormatter')) {
        $map = ['long' => IntlDateFormatter::LONG, 'medium' => IntlDateFormatter::MEDIUM, 'short' => IntlDateFormatter::SHORT];
        $fmt = new IntlDateFormatter(current_lang(), $map[$style] ?? IntlDateFormatter::LONG, IntlDateFormatter::NONE, 'UTC');
        $out = $fmt->format($ts);
        if (is_string($out)) {
            return $out;
        }
    }
    return gmdate($style === 'long' ? 'j F Y' : 'j M Y', $ts);
}

/** Plain text taken from HTML, cut at a word. */
function excerpt(string $html, int $length = 170): string
{
    $text = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(str_replace(['</li>', '</p>', '<br>'], ' ', $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    if (mb_strlen($text) <= $length) {
        return $text;
    }
    $cut = mb_substr($text, 0, $length);
    $space = mb_strrpos($cut, ' ');
    return rtrim($space !== false && $space > $length * 0.6 ? mb_substr($cut, 0, $space) : $cut, " ,.;:–-") . '…';
}

function slugify(string $text): string
{
    $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    if (function_exists('transliterator_transliterate')) {
        $text = (string)transliterator_transliterate('Any-Latin; Latin-ASCII', $text);
    }
    $text = strtolower($text);
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    return trim(substr((string)$text, 0, 120), '-');
}

function json_out(mixed $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/** Headers of every HTML page. The page never runs inline scripts: everything comes from a file. */
function send_security_headers(bool $admin = false): void
{
    if (headers_sent()) {
        return;
    }
    $sav = 'https://www.savcomponents.com';
    $newsletter = newsletter_origin();
    // the portal's "Continue with SavAccount" forms post here and are sent on to SavAccount (form-action covers that redirect)
    $savaccount = $admin ? savaccount_origin() : '';
    $csp = [
        "default-src 'self'",
        "script-src 'self' $sav" . ($newsletter !== '' && !$admin ? " $newsletter" : ''),
        "style-src 'self' 'unsafe-inline' $sav",
        "img-src 'self' data: blob: https:",
        "font-src 'self' $sav",
        "connect-src 'self' $sav",
        'frame-src ' . ($newsletter !== '' && !$admin ? $newsletter : "'none'"),
        "object-src 'none'",
        "base-uri 'self'",
        "form-action 'self'" . ($savaccount !== '' ? " $savaccount" : ''),
        "frame-ancestors 'self'",
    ];
    header('Content-Security-Policy: ' . implode('; ', $csp));
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=(), interest-cohort=()');
    if ($admin) {
        header('Cache-Control: no-store');
        header('X-Robots-Tag: noindex, nofollow');
    }
}

/** Origin (scheme and host) of the SavNewsletters widget, or '' when the newsletter is not set up. */
function newsletter_origin(): string
{
    if (setting('newsletter_slug') === '') {
        return '';
    }
    $parts = parse_url(setting('newsletter_widget_url'));
    if (!is_array($parts) || ($parts['scheme'] ?? '') !== 'https' || empty($parts['host'])) {
        return '';
    }
    return 'https://' . $parts['host'];
}

/**
 * Origin of SavAccount (scheme, host and port of the issuer) when "Continue with SavAccount" is configured, otherwise ''.
 * Only https, or http on this computer for a SavAccount running locally.
 */
function savaccount_origin(): string
{
    if (config('savaccount_client_id') === '' || config('savaccount_client_secret') === '') {
        return '';
    }
    $parts = parse_url(config('savaccount_issuer'));
    if (!is_array($parts) || empty($parts['host']) || isset($parts['user']) || isset($parts['query']) || isset($parts['fragment'])) {
        return '';
    }
    $scheme = strtolower((string)($parts['scheme'] ?? ''));
    $local = in_array(strtolower($parts['host']), ['localhost', '127.0.0.1', '[::1]'], true);
    if ($scheme !== 'https' && !($scheme === 'http' && $local)) {
        return '';
    }
    return $scheme . '://' . strtolower($parts['host']) . (isset($parts['port']) ? ':' . (int)$parts['port'] : '');
}

/** The emoji standard and the add-on version in one sentence-ready array for templates. */
function addon_facts(): array
{
    return [
        'version' => setting('addon_version'),
        'emoji_standard' => setting('emoji_standard'),
        'emojis' => setting('emojis_count'),
        'languages' => setting('languages_count'),
        'users' => setting('users_total'),
        'rating' => setting('rating_avg'),
    ];
}

/** Stores where the add-on can be installed, in display order. */
function stores(): array
{
    $list = [];
    foreach (['firefox' => ['Firefox', 'mozillafirefox'], 'chrome' => ['Chrome', 'googlechrome'], 'edge' => ['Edge', 'microsoftedge']] as $id => [$name, $icon]) {
        $url = setting($id . '_url');
        if ($url === '') {
            continue;
        }
        $list[$id] = [
            'id' => $id,
            'name' => $name,
            'icon' => $icon,
            'url' => $url,
            'users' => setting($id . '_users'),
            'rating' => setting($id . '_rating'),
        ];
    }
    return $list;
}

/** The store that fits the browser of the visitor (firefox · chrome · edge), or null when there is none for it. */
function detect_store(): ?string
{
    $agent = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
    if (preg_match('#Firefox/|FxiOS/#', $agent) && !str_contains($agent, 'Seamonkey')) {
        return 'firefox';
    }
    if (str_contains($agent, 'Edg/')) {
        return 'edge';
    }
    if (preg_match('#OPR/|Opera#', $agent)) {
        return null;
    }
    if (preg_match('#Chrome/|Chromium/#', $agent) && !preg_match('#Mobile|Android#', $agent)) {
        return 'chrome';
    }
    return null;
}

/** The main "get the add-on" button: the store of the visitor's browser when we know it, the install page otherwise. */
function install_button(string $size = 'lg'): string
{
    $stores = stores();
    $store = $stores[detect_store() ?? ''] ?? null;
    if ($store) {
        return '<sav-button size="' . e($size) . '" href="' . e($store['url']) . '" target="_blank"><span slot="prefix" class="bi bi-' . e($store['id']) . '"></span>'
            . te('common.add_to', ['browser' => $store['name']]) . '</sav-button>';
    }
    return '<sav-button size="' . e($size) . '" href="/install/" icon="download">' . te('nav.get') . '</sav-button>';
}

/** A tile with the version number, for release notes. */
function version_tile(?string $version): string
{
    $version = (string)$version;
    return '<span class="vtile' . (mb_strlen($version) > 6 ? ' vtile--long' : '') . '" aria-hidden="true"><small>Emoji</small><b>' . e($version) . '</b></span>';
}

/** The emoji of a post's banner: the one chosen in the admin portal, otherwise one for its kind. */
function post_emoji(array $post): string
{
    $chosen = trim((string)($post['cover'] ?? ''));
    if ($chosen !== '' && !preg_match('/[\p{L}\p{N}\/.:]/u', $chosen)) {
        return $chosen;
    }
    return ['release' => '🚀', 'news' => '📣', 'help' => '💡'][$post['type']] ?? '✨';
}

/** The small square banner of a post, drawn by the site: the version for a release, an emoji on its colour otherwise. */
function post_tile(array $post): string
{
    if ($post['type'] === 'release') {
        return version_tile($post['version']);
    }
    return '<span class="ptile ptile--' . e($post['type']) . '" aria-hidden="true">' . emoji_img(post_emoji($post)) . '</span>';
}

/** A card that links to a post (lists of news, guides, search results). */
function post_card(array $post): string
{
    $type = $post['type'];
    return '<a class="post-card glass" href="' . e(post_url($post)) . '" data-reveal>' . post_tile($post) . '<span class="post-card-body">'
        . '<span class="meta"><span class="tag tag--' . e($type) . '">' . te('post.type_' . $type) . '</span><time datetime="' . e(substr($post['published_at'], 0, 10)) . '">' . e(format_date($post['published_at'], 'medium')) . '</time></span>'
        . '<h3>' . twemojify(e($post['title'])) . '</h3><p>' . e(post_summary($post, 150)) . '</p></span></a>';
}
