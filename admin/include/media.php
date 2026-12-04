<?php
/** Admin portal: the images in /uploads/. */

declare(strict_types=1);

const EA_MEDIA_TYPES = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/gif' => 'gif', 'image/webp' => 'webp'];
const EA_MEDIA_MAX = 5 * 1024 * 1024;

function media_root(): string
{
    return EA_ROOT . '/uploads';
}

/** Every image, the newest first: [['url' => '/uploads/2026/12/a.png', 'name' => 'a.png', 'size' => bytes, 'time' => ts], …] */
function media_list(int $limit = 400): array
{
    $files = [];
    if (!is_dir(media_root())) {
        return $files;
    }
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(media_root(), FilesystemIterator::SKIP_DOTS));
    foreach ($iterator as $file) {
        // uploads/emoji-fonts/ is the cache of the emoji of the week, not media
        if ($file->isFile() && preg_match('/\.(png|jpe?g|gif|webp|svg)$/i', $file->getFilename()) && !str_contains($file->getPathname(), DIRECTORY_SEPARATOR . 'emoji-fonts' . DIRECTORY_SEPARATOR)) {
            $files[] = [
                'url' => '/uploads/' . str_replace(DIRECTORY_SEPARATOR, '/', substr($file->getPathname(), strlen(media_root()) + 1)),
                'name' => $file->getFilename(),
                'size' => $file->getSize(),
                'time' => $file->getMTime(),
            ];
        }
    }
    usort($files, static fn($a, $b) => [$b['time'], $a['name']] <=> [$a['time'], $b['name']]);
    return array_slice($files, 0, $limit);
}

/** Stores the uploaded images in /uploads/<year>/<month>/. Returns [number saved, problems]. */
function media_upload(array $files): array
{
    $saved = 0;
    $errors = [];
    $names = (array)($files['name'] ?? []);
    $folder = media_root() . '/' . gmdate('Y/m');
    foreach ($names as $index => $original) {
        $original = (string)$original;
        $tmp = (string)(((array)$files['tmp_name'])[$index] ?? '');
        $error = (int)(((array)$files['error'])[$index] ?? UPLOAD_ERR_NO_FILE);
        if ($error === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        if ($error !== UPLOAD_ERR_OK || !is_uploaded_file($tmp)) {
            $errors[] = "$original: the upload failed" . (in_array($error, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) ? ' (the file is too big for the server).' : '.');
            continue;
        }
        if (filesize($tmp) > EA_MEDIA_MAX) {
            $errors[] = "$original: bigger than 5 MB.";
            continue;
        }
        $mime = (string)(new finfo(FILEINFO_MIME_TYPE))->file($tmp);
        if (!isset(EA_MEDIA_TYPES[$mime]) || @getimagesize($tmp) === false) {
            $errors[] = "$original: not a PNG, JPG, GIF or WebP image.";
            continue;
        }
        if (!is_dir($folder) && !mkdir($folder, 0755, true)) {
            $errors[] = 'The folder uploads/ is not writable.';
            break;
        }
        $base = slugify(pathinfo($original, PATHINFO_FILENAME)) ?: 'image';
        $extension = EA_MEDIA_TYPES[$mime];
        $name = "$base.$extension";
        for ($n = 2; file_exists("$folder/$name"); $n++) {
            $name = "$base-$n.$extension";
        }
        if (move_uploaded_file($tmp, "$folder/$name")) {
            @chmod("$folder/$name", 0644);
            $saved++;
        } else {
            $errors[] = "$original: could not be saved.";
        }
    }
    return [$saved, $errors];
}

/** Deletes an image given its address (/uploads/…); nothing outside the uploads folder can be touched. */
function media_delete(string $url): bool
{
    if (!preg_match('#^/uploads/[A-Za-z0-9/_.\-]+$#', $url) || str_contains($url, '..')) {
        return false;
    }
    $path = realpath(EA_ROOT . $url);
    $root = realpath(media_root());
    if ($path === false || $root === false || !str_starts_with($path, $root . DIRECTORY_SEPARATOR) || !is_file($path)) {
        return false;
    }
    return unlink($path);
}
