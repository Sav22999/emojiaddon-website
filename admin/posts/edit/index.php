<?php
/** Admin portal: write or edit a post. */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/include/layout.php';

$admin = admin_require();
$types = post_types();
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$post = $id ? post_by_id($id) : null;
if ($id && !$post) {
    redirect('/admin/posts/');
}
$type = $post['type'] ?? (isset($_GET['type']) && is_string($_GET['type']) && isset($types[$_GET['type']]) ? $_GET['type'] : 'release');

$errors = [];
$form = $post ?? [
    'type' => $type, 'title' => '', 'slug' => '', 'version' => '', 'summary' => '', 'cover' => '',
    'content' => $type === 'release' ? '<ul><li></li></ul>' : '', 'status' => 'published', 'published_at' => now_utc(),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form = [
        'type' => $type,
        'title' => post_param('title'),
        'slug' => post_param('slug'),
        'version' => post_param('version'),
        'summary' => post_param('summary'),
        'cover' => post_param('cover'),
        'content' => post_param('content'),
        'status' => post_param('status') === 'draft' ? 'draft' : 'published',
        'published_at' => trim(post_param('published_date') . ' ' . (post_param('published_time') ?: '00:00')),
    ];
    try {
        [$savedId, $errors] = post_save($form, $id ?: null);
        if (!$errors) {
            // a published release can become the current version of the add-on shown on the site
            if ($type === 'release' && $form['status'] === 'published' && post_param('set_current') === '1' && trim($form['version']) !== '') {
                settings_save(['addon_version' => preg_replace('/[–-].*$/u', '', trim($form['version']))]);
            }
            redirect('/admin/posts/edit/?id=' . (int)$savedId . '&ok=' . ($id ? 'saved' : 'created'));
        }
    } catch (Throwable $e) {
        $errors[] = 'The database refused the post: ' . $e->getMessage();
    }
}

$isNewer = $type === 'release' && (!$post || version_compare((string)$form['version'], setting('addon_version'), '>'));
$dateValue = str_replace(' ', 'T', substr((string)$form['published_at'], 0, 16));
$label = $types[$type][1];

admin_start(($post ? 'Edit' : 'New') . ' ' . strtolower($label), $type, $admin);
admin_title($post ? 'Edit ' . strtolower($label) : 'New ' . strtolower($label), '',
    '<sav-button appearance="ghost" variant="neutral" href="/admin/posts/?type=' . e($type) . '" icon="arrow-left">All ' . e(strtolower($types[$type][0])) . '</sav-button>'
    . ($post && $post['status'] === 'published' && $post['published_at'] <= now_utc() ? '<sav-button appearance="outline" variant="neutral" href="' . e(post_url($post)) . '" target="_blank" icon="external-link">View</sav-button>' : ''));
admin_errors($errors);
?>
<form method="post" class="admin-form" data-post-form>
    <?= csrf_field() ?>
    <div class="admin-form-main">
        <section class="admin-card glass">
<?php if ($type === 'release'): ?>
            <div class="admin-row">
                <sav-input label="Version" name="version" value="<?= e((string)$form['version']) ?>" placeholder="3.27" required help="Only the number: the title becomes “Emoji 3.27”." data-version></sav-input>
                <sav-input label="Title" name="title" value="<?= e((string)$form['title']) ?>" placeholder="Emoji 3.27" help="Leave empty to use the version." data-title></sav-input>
            </div>
<?php else: ?>
            <sav-input label="Title" name="title" value="<?= e((string)$form['title']) ?>" required data-title></sav-input>
<?php endif; ?>

            <div class="editor" data-editor>
                <p class="editor-label">Content</p>
                <div class="editor-bar" role="toolbar" aria-label="Formatting">
                    <sav-button-group label="Text">
                        <sav-button size="sm" appearance="outline" variant="neutral" square icon="bold" label="Bold" data-cmd="bold"></sav-button>
                        <sav-button size="sm" appearance="outline" variant="neutral" square icon="italic" label="Italic" data-cmd="italic"></sav-button>
                        <sav-button size="sm" appearance="outline" variant="neutral" square icon="code" label="Code" data-wrap="code"></sav-button>
                        <sav-button size="sm" appearance="outline" variant="neutral" square icon="link" label="Link" data-link></sav-button>
                    </sav-button-group>
                    <sav-button-group label="Blocks">
                        <sav-button size="sm" appearance="outline" variant="neutral" square icon="heading-2" label="Heading" data-block="h2"></sav-button>
                        <sav-button size="sm" appearance="outline" variant="neutral" square icon="heading-3" label="Small heading" data-block="h3"></sav-button>
                        <sav-button size="sm" appearance="outline" variant="neutral" square icon="pilcrow" label="Paragraph" data-block="p"></sav-button>
                        <sav-button size="sm" appearance="outline" variant="neutral" square icon="quote" label="Quote" data-block="blockquote"></sav-button>
                    </sav-button-group>
                    <sav-button-group label="Lists">
                        <sav-button size="sm" appearance="outline" variant="neutral" square icon="list" label="Bulleted list" data-cmd="insertUnorderedList"></sav-button>
                        <sav-button size="sm" appearance="outline" variant="neutral" square icon="list-ordered" label="Numbered list" data-cmd="insertOrderedList"></sav-button>
                    </sav-button-group>
                    <sav-button size="sm" appearance="outline" variant="neutral" icon="image" data-image>Image</sav-button>
                    <sav-button size="sm" appearance="ghost" variant="neutral" icon="eraser" label="Remove formatting" square data-cmd="removeFormat"></sav-button>
                    <span class="editor-spacer"></span>
                    <sav-switch size="sm" data-source>HTML</sav-switch>
                </div>
                <div class="editor-area prose" contenteditable="true" role="textbox" aria-multiline="true" aria-label="Content" data-editor-area><?= $errors ? sanitize_html((string)$form['content']) : (string)$form['content'] ?></div>
                <textarea class="editor-source" name="content" rows="14" spellcheck="false" hidden data-editor-source><?= e((string)$form['content']) ?></textarea>
                <p class="footnote">Only headings, lists, links, images, quotes and code are kept: everything else is removed when you save.</p>
            </div>
        </section>
    </div>

    <aside class="admin-form-side">
        <section class="admin-card glass">
            <h2>Publish</h2>
            <sav-radio-group appearance="buttons" name="status" value="<?= e((string)$form['status']) ?>" label="Status">
                <sav-radio value="published">Published</sav-radio>
                <sav-radio value="draft">Draft</sav-radio>
            </sav-radio-group>
            <div class="admin-row admin-row--tight">
                <sav-date-picker label="Date" name="published_date" value="<?= e(substr($dateValue, 0, 10)) ?>"></sav-date-picker>
                <sav-time-picker label="Time (UTC)" name="published_time" value="<?= e(substr($dateValue, 11, 5)) ?>"></sav-time-picker>
            </div>
            <p class="footnote">A date in the future schedules the post.</p>
<?php if ($type === 'release'): ?>
            <input type="hidden" name="set_current" value="0">
            <sav-switch name="set_current" value="1"<?= $isNewer ? ' checked' : '' ?> help="Updates “Current version” in the settings (now <?= e(setting('addon_version')) ?>).">This is the current version</sav-switch>
<?php endif; ?>
            <sav-button type="submit" block icon="save">Save</sav-button>
        </section>

        <section class="admin-card glass">
            <h2>Details</h2>
            <sav-input label="Address" name="slug" value="<?= e((string)$form['slug']) ?>" help="<?= e($types[$type][2]) ?>…/ Leave empty to make it from the title." placeholder="emoji-3-27" data-slug></sav-input>
            <sav-textarea label="Summary" name="summary" rows="3" maxlength="500" value="<?= e((string)($form['summary'] ?? '')) ?>" help="For lists and search engines. Empty: the beginning of the content."></sav-textarea>
<?php if ($type !== 'release'): ?>
            <sav-input label="Banner emoji" name="cover" value="<?= e(post_emoji(['type' => $type, 'cover' => $form['cover'] ?? '']) === ($form['cover'] ?? '') ? (string)$form['cover'] : '') ?>" maxlength="16" placeholder="<?= e(post_emoji(['type' => $type])) ?>" help="The banner of the post is drawn by the site. Choose its emoji, or leave it empty for the usual one." class="emoji-field"></sav-input>
<?php else: ?>
            <p class="footnote">The banner of a release note is drawn by the site with its version number.</p>
<?php endif; ?>
        </section>

<?php if ($post): ?>
        <p class="footnote">Created <?= e(admin_date($post['created_at'])) ?> · updated <?= e(admin_date($post['updated_at'])) ?> (UTC)</p>
<?php endif; ?>
    </aside>
</form>

<sav-dialog id="media-picker" label="Choose an image" style="--width: 44rem">
    <div class="media-grid" data-media-list></div>
    <sav-button slot="footer" appearance="ghost" variant="neutral" href="/admin/media/" target="_blank" icon="upload">Upload new images</sav-button>
    <sav-button slot="footer" appearance="ghost" variant="neutral" data-sav-close>Close</sav-button>
</sav-dialog>
<sav-dialog id="link-dialog" label="Link" style="--width: 26rem">
    <sav-input label="Address" placeholder="https://… or /help/…" data-link-url></sav-input>
    <sav-button slot="footer" appearance="ghost" variant="neutral" data-link-remove>Remove the link</sav-button>
    <sav-button slot="footer" data-link-apply>Apply</sav-button>
</sav-dialog>
<?php admin_end(); ?>
