<?php
/**
 * Admin portal: the emojis the website knows. They come from the add-on: after a release, upload its js/emojis.js
 * here (or run `php setup/build-emojis.php` on a computer that has the add-on next to the website).
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/include/layout.php';

$admin = admin_require();
$errors = [];

/** The English dataset in the shape emoji_parse_js() gives, to fill the gaps of a translation. */
function emoji_english_parsed(): ?array
{
    $data = emoji_data('en');
    if (!$data) {
        return null;
    }
    $ids = array_flip(EA_EMOJI_SECTIONS);
    $parsed = ['lang' => 'en', 'titles' => ['🔍' => $data['results_title'], '🕒' => $data['recent_title']], 'sections' => []];
    foreach ($data['sections'] as $section) {
        $parsed['titles'][$section['icon']] = $section['title'];
        foreach ($section['emojis'] as [$emoji, $names]) {
            $parsed['sections'][$ids[$section['id']]][str_replace(EA_TONE_MARK, '{{skin_tone}}', $emoji)] = $names;
        }
    }
    return $parsed;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $file = $_FILES['source'] ?? null;
    $lang = post_param('lang', 'en');
    $version = trim(post_param('version'));
    if (!isset(EA_LANGS[$lang])) {
        $errors[] = 'Choose one of the languages of the site.';
    } elseif (!$file || (int)$file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file((string)$file['tmp_name'])) {
        $errors[] = 'Choose the emojis.js file of the add-on.';
    } elseif ((int)$file['size'] > 3 * 1024 * 1024) {
        $errors[] = 'The file is bigger than 3 MB: is it the right one?';
    } else {
        try {
            $parsed = emoji_parse_js((string)file_get_contents((string)$file['tmp_name']));
            $english = $lang === 'en' ? null : emoji_english_parsed();
            if ($lang !== 'en' && !$english) {
                throw new RuntimeException('Upload the English file first.');
            }
            $data = emoji_build($parsed, $version !== '' ? mb_substr($version, 0, 20) : setting('addon_version'), $english);
            $data['lang'] = $lang;
            emoji_save($data, $lang);
            redirect('/admin/emoji-data/?ok=updated');
        } catch (Throwable $e) {
            $errors[] = $e->getMessage();
        }
    }
}

$status = emoji_data_status();
admin_start('Emoji data', 'emoji-data', $admin);
admin_title('Emoji data', 'The emojis shown on the site (search, “All emojis”, events) are a copy of the ones in the add-on.');
admin_errors($errors);
?>
<sav-grid min="14rem" class="admin-stats">
<?php foreach ($status as $lang => $info): ?>
    <sav-stat label="<?= e(EA_LANGS[$lang] ?? $lang) ?>" value="<?= number_format($info['count']) ?>" unit=" emojis" icon="smile-plus" caption="add-on <?= e($info['version'] ?: '?') ?> · built <?= e($info['generated']) ?>"></sav-stat>
<?php endforeach; ?>
</sav-grid>

<form method="post" enctype="multipart/form-data" class="admin-card glass admin-stack">
    <?= csrf_field() ?>
    <h2>Update after a release of the add-on</h2>
    <p class="footnote">Upload <code>js/emojis.js</code> from the add-on repository (English). For another language of the site, upload <code>js/languages/&lt;code&gt;/emojis.js</code> and choose the language: what is not translated yet is filled with English.</p>
    <div class="admin-row">
        <sav-select label="Language" name="lang" value="en">
<?php foreach (EA_LANGS as $lang => $name): ?>
            <option value="<?= e($lang) ?>"><?= e($name) ?></option>
<?php endforeach; ?>
        </sav-select>
        <sav-input label="Add-on version" name="version" value="<?= e(setting('addon_version')) ?>" help="Shown on the “All emojis” page."></sav-input>
    </div>
    <sav-dropzone name="source" accept=".js,text/javascript,application/javascript" max-size="3145728" required help="emojis.js, up to 3 MB"></sav-dropzone>
    <p><sav-button type="submit" icon="upload">Upload and rebuild</sav-button></p>
</form>

<section class="admin-card glass">
    <h2>From the command line</h2>
    <p class="footnote">With the add-on repository next to the website, this does the same for every language at once:</p>
    <sav-code-block language="bash">php setup/build-emojis.php ../emoji</sav-code-block>
</section>
<?php admin_end(); ?>
