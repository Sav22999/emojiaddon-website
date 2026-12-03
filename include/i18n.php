<?php
/**
 * Languages of the interface. The words live in lang/<code>.json (nested keys, read with t('home.title')).
 *
 * Every file in lang/ is an active language: today there is only en.json, so the site is in English and shows no
 * language menu. To add one, copy en.json to <code>.json (for example it.json), set its "name" and translate it:
 * the menu, the hreflang links and the language detection switch on by themselves.
 * Posts are written in English only.
 */

declare(strict_types=1);

const EA_LANG_COOKIE = 'ea_lang';

/** code => name of every language that has a file, English first. */
function i18n_available(): array
{
    $langs = ['en' => 'English'];
    foreach (glob(EA_ROOT . '/lang/*.json') ?: [] as $file) {
        $code = basename($file, '.json');
        if ($code === 'en' || !preg_match('/^[a-z]{2}(-[A-Z]{2})?$/', $code)) {
            continue;
        }
        $langs[$code] = (string)(i18n_strings($code)['name'] ?? $code);
    }
    return $langs;
}

function i18n_strings(string $lang): array
{
    static $loaded = [];
    if (!isset($loaded[$lang])) {
        $file = EA_ROOT . '/lang/' . $lang . '.json';
        $data = is_file($file) ? json_decode((string)file_get_contents($file), true) : null;
        $loaded[$lang] = is_array($data) ? $data : [];
    }
    return $loaded[$lang];
}

define('EA_LANGS', i18n_available());

function i18n_multilingual(): bool
{
    return count(EA_LANGS) > 1;
}

function i18n_match(string $tag): ?string
{
    $tag = strtolower(trim($tag));
    foreach (array_keys(EA_LANGS) as $code) {
        if (strtolower($code) === $tag) {
            return $code;
        }
    }
    foreach (array_keys(EA_LANGS) as $code) {
        if (substr(strtolower($code), 0, 2) === substr($tag, 0, 2)) {
            return $code;
        }
    }
    return null;
}

/** ?lang= (remembered in a cookie only when somebody chooses it), then the cookie, then the browser, then English. */
function i18n_detect(): string
{
    if (!i18n_multilingual()) {
        return 'en';
    }
    if (isset($_GET['lang']) && is_string($_GET['lang'])) {
        $match = i18n_match($_GET['lang']);
        if ($match !== null) {
            if (!headers_sent()) {
                setcookie(EA_LANG_COOKIE, $match, ['expires' => time() + 365 * 86400, 'path' => '/', 'secure' => is_https(), 'httponly' => true, 'samesite' => 'Lax']);
            }
            return $match;
        }
    }
    if (isset($_COOKIE[EA_LANG_COOKIE]) && is_string($_COOKIE[EA_LANG_COOKIE])) {
        $match = i18n_match($_COOKIE[EA_LANG_COOKIE]);
        if ($match !== null) {
            return $match;
        }
    }
    $header = (string)($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '');
    if ($header !== '') {
        $wanted = [];
        foreach (explode(',', $header) as $part) {
            $pieces = explode(';q=', trim($part));
            $tag = trim($pieces[0]);
            if ($tag !== '' && !isset($wanted[$tag])) {
                $wanted[$tag] = isset($pieces[1]) ? (float)$pieces[1] : 1.0;
            }
        }
        arsort($wanted);
        foreach (array_keys($wanted) as $tag) {
            $match = i18n_match((string)$tag);
            if ($match !== null) {
                return $match;
            }
        }
    }
    return 'en';
}

function current_lang(): string
{
    static $lang = null;
    return $lang ??= i18n_detect();
}

function i18n_lookup(string $lang, string $key): mixed
{
    $value = i18n_strings($lang);
    foreach (explode('.', $key) as $part) {
        if (!is_array($value) || !array_key_exists($part, $value)) {
            return null;
        }
        $value = $value[$part];
    }
    return $value;
}

/** A string of the interface. {name} placeholders are replaced with $vars. May contain HTML written by us. */
function t(string $key, array $vars = []): string
{
    $text = i18n_lookup(current_lang(), $key);
    if (!is_string($text)) {
        $text = i18n_lookup('en', $key);
    }
    $text = is_string($text) ? $text : $key;
    foreach ($vars as $name => $value) {
        $text = str_replace('{' . $name . '}', (string)$value, $text);
    }
    return $text;
}

/** The same, escaped: for attributes and for strings that hold values typed in the admin portal. */
function te(string $key, array $vars = []): string
{
    return e(t($key, $vars));
}

/** A list stored in the language file (for example the features of the home page). */
function t_list(string $key): array
{
    $value = i18n_lookup(current_lang(), $key);
    if (!is_array($value)) {
        $value = i18n_lookup('en', $key);
    }
    return is_array($value) ? $value : [];
}

/** The address of this page in another language. */
function lang_url(string $code): string
{
    $query = $_GET;
    unset($query['slug'], $query['bypass'], $query['route']);
    $query['lang'] = $code;
    return request_path() . '?' . http_build_query($query);
}
