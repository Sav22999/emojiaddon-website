<?php
/**
 * Settings of the site: what the admin portal can change without touching the code.
 * Every setting has a default here; the database only stores the ones that were changed.
 */

declare(strict_types=1);

/**
 * name => [default, group, type, label, help]
 * type: text · url · email · slug · bool · textarea · select:a|b|c
 */
function settings_schema(): array
{
    return [
        // The add-on
        'addon_version' => ['4.0', 'addon', 'text', 'Current version', 'Shown on the home page and in the footer. Publishing a release note can update it for you.'],
        'emoji_standard' => ['17.0', 'addon', 'text', 'Emoji standard', 'The Unicode Emoji version the add-on covers, e.g. 15.1.'],
        'emojis_count' => ['1,900+', 'addon', 'text', 'Number of emojis', ''],
        // not shown in the portal: the updates of setup/seed/posts.json already applied (posts_sync_seed)
        'seed_synced' => ['', 'internal', 'textarea', 'Seed updates applied', ''],
        'emoji_week_seeded' => ['', 'internal', 'text', 'Emoji of the week: candidates file applied', ''],
        'languages_count' => ['31', 'addon', 'text', 'Languages', 'How many languages the add-on is translated into.'],
        'users_total' => ['40,000+', 'addon', 'text', 'Users (all stores)', 'The sum of the installs in every store.'],
        'rating_avg' => ['4.8', 'addon', 'text', 'Average rating', 'Out of 5, with a dot: 4.8'],
        'firefox_recommended' => ['1', 'addon', 'bool', '“Recommended by Firefox” badge', 'Shows the badge on the home and install pages.'],

        // Stores
        'firefox_url' => ['https://addons.mozilla.org/firefox/addon/emoji-sav/', 'stores', 'url', 'Firefox Add-ons', ''],
        'firefox_users' => ['30,000+', 'stores', 'text', 'Firefox users', ''],
        'firefox_rating' => ['4.8', 'stores', 'text', 'Firefox rating', ''],
        'chrome_url' => ['https://chromewebstore.google.com/detail/emoji/kjepehkgbooeigeflhiogplnckadlife', 'stores', 'url', 'Chrome Web Store', ''],
        'chrome_users' => ['5,000+', 'stores', 'text', 'Chrome users', ''],
        'chrome_rating' => ['4.8', 'stores', 'text', 'Chrome rating', ''],
        'edge_url' => ['https://microsoftedge.microsoft.com/addons/detail/emoji/ejcgfbaipbelddlbokgcfajefbnnagfm', 'stores', 'url', 'Edge Add-ons', ''],
        'edge_users' => ['5,000+', 'stores', 'text', 'Edge users', ''],
        'edge_rating' => ['4.7', 'stores', 'text', 'Edge rating', ''],
        'opera_url' => ['https://addons.opera.com/en-gb/extensions/details/emoji/', 'stores', 'url', 'Opera add-ons', 'Leave empty to hide it.'],
        'thunderbird_url' => ['https://addons.thunderbird.net/en-GB/thunderbird/addon/emoji-sav/', 'stores', 'url', 'Thunderbird add-ons', 'Leave empty to hide it.'],

        // Links
        'github_url' => ['https://github.com/Sav22999/emoji', 'links', 'url', 'GitHub repository', ''],
        'crowdin_url' => ['https://crowdin.com/project/emoji-sav', 'links', 'url', 'Crowdin (translations)', ''],
        'telegram_url' => ['https://t.me/sav_projects', 'links', 'url', 'Telegram group', ''],
        'linkedin_url' => ['https://www.linkedin.com/in/saveriomorelli/', 'links', 'url', 'LinkedIn', ''],
        'instagram_url' => ['https://www.instagram.com/sav.morelli/', 'links', 'url', 'Instagram', ''],
        'liberapay_url' => ['https://liberapay.com/Sav22999/', 'links', 'url', 'Liberapay', ''],
        'paypal_url' => ['https://paypal.me/saveriomorelli', 'links', 'url', 'PayPal', ''],
        'contact_url' => ['https://www.saveriomorelli.com/contact', 'links', 'url', 'Contact page', 'Where “Contact me” leads.'],
        'contact_email' => ['', 'links', 'text', 'Contact email', 'Optional: shown on the Help page next to the contact link.'],

        // Announcement bar
        'announcement_enabled' => ['0', 'announcement', 'bool', 'Show the announcement', 'A thin bar under the menu, on every page.'],
        'announcement_text' => ['', 'announcement', 'text', 'Text', 'Short: one line.'],
        'announcement_label' => ['', 'announcement', 'text', 'Link text', 'For example: Read more'],
        'announcement_url' => ['', 'announcement', 'text', 'Link', 'A page of the site (/news/…) or a full address.'],

        // Suggestions (from the "All emojis" pages)
        'suggestions_enabled' => ['1', 'suggestions', 'bool', 'Accept suggestions', 'Turn it off to close the form, for example during a wave of spam.'],
        'suggestions_notify' => ['1', 'suggestions', 'bool', 'Email me each suggestion', 'At most 6 emails an hour and 20 a day; the others wait in the portal.'],
        'suggestions_email' => ['', 'suggestions', 'email', 'Send the emails to', 'Your address. It is stored in the database and never shown on the site.'],

        // Newsletter (SavNewsletters)
        'newsletter_slug' => ['', 'newsletter', 'slug', 'Group slug', 'The slug of the group in SavNewsletters (Share tab). Empty: the newsletter is shown as “coming soon”.'],
        'newsletter_widget_url' => ['https://www.savoffice.eu/savnewsletters/widget.js', 'newsletter', 'url', 'Widget script', 'Change it only if SavNewsletters moves.'],
        'newsletter_style' => ['card', 'newsletter', 'select:card|minimal|outline|bold|compact', 'Widget style', 'How the form looks inside its frame.'],
        'newsletter_max_width' => ['520', 'newsletter', 'text', 'Maximum width (px)', ''],
    ];
}

function settings_groups(): array
{
    return [
        'addon' => ['The add-on', 'puzzle', 'Numbers and facts shown across the site.'],
        'stores' => ['Stores', 'store', 'Where people install Emoji, with users and ratings.'],
        'links' => ['Links', 'link', 'Community, donations and contact.'],
        'announcement' => ['Announcement', 'megaphone', 'A message at the top of every page.'],
        'suggestions' => ['Suggestions', 'lightbulb', 'Emoji suggestions from visitors and their notifications.'],
        'newsletter' => ['Newsletter', 'mail', 'The SavNewsletters subscription form.'],
    ];
}

/** Every setting with its current value (defaults when the database has nothing or is not reachable). */
function settings_all(bool $reload = false): array
{
    static $cache = null;
    if ($cache !== null && !$reload) {
        return $cache;
    }
    $values = [];
    foreach (settings_schema() as $name => $definition) {
        $values[$name] = $definition[0];
    }
    if (db_ready()) {
        try {
            foreach (db_all('SELECT name, value FROM ' . tbl('settings')) as $row) {
                if (array_key_exists($row['name'], $values)) {
                    $values[$row['name']] = (string)$row['value'];
                }
            }
        } catch (Throwable $e) {
            // defaults are fine
        }
    }
    // SavNewsletters moved from illerom.eu to savoffice.eu: a widget address saved before the move follows it
    if (preg_match('#^https?://(www\.)?illerom\.eu/savnewsletters/(widget\.js)?$#i', $values['newsletter_widget_url'])) {
        $values['newsletter_widget_url'] = settings_schema()['newsletter_widget_url'][0];
    }
    return $cache = $values;
}

function setting(string $name): string
{
    return settings_all()[$name] ?? '';
}

function setting_on(string $name): bool
{
    return setting($name) === '1';
}

/** Saves the settings given (name => value). Unknown names are ignored; values are cleaned by type. */
function settings_save(array $input): void
{
    $schema = settings_schema();
    $pdo = db();
    $pdo->beginTransaction();
    try {
        foreach ($input as $name => $value) {
            if (!isset($schema[$name])) {
                continue;
            }
            $value = setting_clean($schema[$name][2], (string)$value);
            $exists = db_value('SELECT COUNT(*) FROM ' . tbl('settings') . ' WHERE name = ?', [$name]);
            if ((int)$exists) {
                db_run('UPDATE ' . tbl('settings') . ' SET value = ?, updated_at = ? WHERE name = ?', [$value, now_utc(), $name]);
            } else {
                db_run('INSERT INTO ' . tbl('settings') . ' (name, value, updated_at) VALUES (?, ?, ?)', [$name, $value, now_utc()]);
            }
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    settings_all(true);
}

function setting_clean(string $type, string $value): string
{
    $value = trim(str_replace(["\r", "\0"], '', $value));
    if ($type === 'bool') {
        return in_array($value, ['1', 'on', 'true'], true) ? '1' : '0';
    }
    if ($type === 'url') {
        return $value !== '' && preg_match('#^https://[^\s<>"\']+$#i', $value) ? $value : '';
    }
    if ($type === 'email') {
        return filter_var($value, FILTER_VALIDATE_EMAIL) ? mb_substr($value, 0, 190) : '';
    }
    if ($type === 'slug') {
        $value = strtolower($value);
        return preg_match('/^[a-z0-9-]{3,40}$/', $value) ? $value : '';
    }
    if (str_starts_with($type, 'select:')) {
        $options = explode('|', substr($type, 7));
        return in_array($value, $options, true) ? $value : $options[0];
    }
    if ($type !== 'textarea') {
        $value = str_replace("\n", ' ', $value);
    }
    return mb_substr($value, 0, 1000);
}
