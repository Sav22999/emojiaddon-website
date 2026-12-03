<?php
/** Admin portal: upload and manage the images used in posts. */

declare(strict_types=1);

require_once dirname(__DIR__) . '/include/layout.php';
require_once EA_ROOT . '/admin/include/media.php';

$admin = admin_require();

// the list for the image picker of the editor
if (isset($_GET['json'])) {
    json_out(['files' => array_map(static fn($file) => ['url' => $file['url'], 'name' => $file['name']], media_list(200))]);
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (post_param('action') === 'delete') {
        media_delete(post_param('url'));
        redirect('/admin/media/?ok=deleted');
    }
    [$saved, $errors] = media_upload($_FILES['files'] ?? []);
    if ($saved && !$errors) {
        redirect('/admin/media/?ok=uploaded');
    }
    if (!$saved && !$errors) {
        $errors[] = 'Choose at least one image.';
    }
}

$files = media_list();
admin_start('Media', 'media', $admin);
admin_title('Media', count($files) . ' images in <code>/uploads/</code>. Click an address to copy it.');
admin_errors($errors);
?>
<form method="post" enctype="multipart/form-data" class="admin-card glass admin-upload">
    <?= csrf_field() ?>
    <sav-dropzone name="files[]" accept="image/png,image/jpeg,image/gif,image/webp" multiple max-size="<?= EA_MEDIA_MAX ?>" help="PNG, JPG, GIF or WebP, up to 5 MB each"></sav-dropzone>
    <sav-button type="submit" icon="upload">Upload</sav-button>
</form>

<?php if ($files): ?>
<div class="media-grid">
<?php foreach ($files as $file): ?>
    <figure class="media-item glass">
        <a href="<?= e($file['url']) ?>" target="_blank" rel="noopener"><img src="<?= e($file['url']) ?>" alt="" loading="lazy"></a>
        <figcaption>
            <sav-copy-button value="<?= e($file['url']) ?>" size="sm" appearance="ghost"><?= e($file['name']) ?></sav-copy-button>
            <span class="footnote"><?= e(number_format($file['size'] / 1024, 0)) ?> KB · <?= e(gmdate('j M Y', $file['time'])) ?></span>
            <form method="post" data-confirm="Delete <?= e($file['name']) ?>? Posts that use it will show a broken image.">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="url" value="<?= e($file['url']) ?>">
                <sav-button type="submit" size="sm" square appearance="ghost" variant="danger" icon="trash" label="Delete"></sav-button>
            </form>
        </figcaption>
    </figure>
<?php endforeach; ?>
</div>
<?php else: ?>
<sav-empty-state appearance="card" icon="image" heading="No images yet" text="Upload the first one above." style="width:100%"></sav-empty-state>
<?php endif; ?>
<?php admin_end(); ?>
