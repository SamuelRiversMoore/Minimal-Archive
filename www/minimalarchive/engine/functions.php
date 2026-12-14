<?php
if (!defined('minimalarchive')) {
    redirect('/');
}

/**
 * Detects if a needle exists in an array by key
 */
function array_key_exists_in_array_of_arrays(string|int $needle, ?string $key, ?array $haystack): bool
{
    if (!$needle || !$key || !$haystack || !count($haystack)) {
        return false;
    }
    foreach ($haystack as $item) {
        if (array_key_exists($key, $item) && $needle === $item[$key]) {
            return true;
        }
    }
    return false;
}

/**
 * Redirects to absolute or relative url
 */
function redirect(string $url): never
{
    if (isAbsoluteUrl($url)) {
        header('location: ' . $url);
    } else {
        header('location: ' . url($url));
    }
    exit();
}

/**
 * Detects absolute url
 */
function isAbsoluteUrl(string $url): bool
{
    $pattern = "/^(?:ftp|https?|feed)?:?\/\/(?:(?:(?:[\w\.\-\+!$&'\(\)*\+,;=]|%[0-9a-f]{2})+:)*
    (?:[\w\.\-\+%!$&'\(\)*\+,;=]|%[0-9a-f]{2})+@)?(?:
    (?:[a-z0-9\-\.]|%[0-9a-f]{2})+|(?:\[(?:[0-9a-f]{0,4}:)*(?:[0-9a-f]{0,4})\]))(?::[0-9]+)?(?:[\/|\?]
    (?:[\w#!:\.\?\+\|=&@$'~*,;\/\(\)\[\]\-]|%[0-9a-f]{2})*)?$/xi";

    return (bool) preg_match($pattern, $url);
}

/**
 * Gets file lines into an array
 */
function file_to_lines(string $file): array
{
    $result = [];
    if (file_exists($file)) {
        return explode("\n", file_get_contents($file));
    }
    return $result;
}

/**
 * Turns a textfile into an associative array given a separator
 */
function textFileToArray(string $file, string $separator = ':'): array
{
    $result = [];
    $lines = file_to_lines($file);
    if (is_array($lines) && count($lines)) {
        $i = -1;
        while (++$i < count($lines)) {
            $tokens = explode($separator, trim(htmlspecialchars($lines[$i])), 2);
            if (is_array($tokens) && count($tokens) === 2) {
                $result[trim($tokens[0])] = trim($tokens[1]);
            }
        }
    }
    return $result;
}

/**
 * Returns list of filenames in folder, provided an array of extensions
 */
function getFilenamesInFolder(?string $folder, array $supported_extensions = []): array
{
    if (!$folder || !is_dir($folder)) {
        throw new Exception('no_folder');
    }
    if (!is_array($supported_extensions)) {
        throw new Exception('no_supported_files_provided');
    }
    $result = [];
    $files = scandir($folder);
    $i = -1;
    while (++$i < count($files)) {
        if ($files[$i] != "." && $files[$i] != "..") {
            $extension = strtolower(pathinfo($files[$i], PATHINFO_EXTENSION));
            if (in_array($extension, $supported_extensions)) {
                $result[] = htmlspecialchars($files[$i]);
            }
        }
    }
    return $result;
}

/**
 * Returns a font array object
 * @param  string $name   filename without extension
 * @param  string $folder folder to look fonts for
 * @return array | null
 */
function getFontByName($name, $folder = 'assets/fonts')
{
    try {
        $fonts = getFontsInFolder($folder);
        $i = -1;
        while (++$i < count($fonts)) {
            if ($fonts[$i]['name'] === $name) {
                return $fonts[$i];
            }
        }
        return null;
    } catch (Exception $e) {
        throw $e;
    }
}

/**
 * Returns all fonts in folder
 * @param  string|null $folder folder to look fonts for
 * @return array
 */
function getFontsInFolder(?string $folder = null)
{
    $supported_formats = array(
        'otf' => 'opentype',
        'woff' => 'woff',
        'woff2' => 'woff2',
        'ttf' => 'truetype'
    );
    try {
        $files = getFilenamesInFolder(ROOT_FOLDER . DS . $folder, array_keys($supported_formats));
        $fonts = [];
        foreach ($files as $file) {
            $basename = basename($file);
            $extension = pathinfo($basename, PATHINFO_EXTENSION);
            $name = pathinfo($basename, PATHINFO_FILENAME);
            $fonts[] = array(
                "name" => $name,
                "type" => $supported_formats[$extension],
                "filename" => $basename,
                "path" => url($folder . DS . $file)
            );
        }
        return $fonts;
    } catch (Exception $e) {
        throw $e;
    }
}

/**
 * Return font stylesheet without style tags
 * @param  array  $fonts formatted font array, provided by getFontsInFolder
 * @return string
 */
function getFontsStylesheet(array $fonts)
{
    $i = -1;
    $style = "";
    while (++$i < count($fonts)) {
        $style .= getFontStyle($fonts[$i]);
    }
    return $style;
}

/**
 * Return font face string
 * @param  array $font
 * @return string
 */
function getFontStyle(?array $font = null)
{
    if ($font && is_array($font)) {
        return "@font-face { font-family: '" . $font['name'] . "'; src: url('" . $font['path'] . "') format('" . $font['type'] . "'); }";
    }
    return '';
}

/**
 * Returns an array of images in folder.
 * Supports 'asc', 'desc', and 'custom' (drag order persisted as JSON).
 * @param  string|null $folder
 * @param  string      $order   Sort order: 'asc', 'desc', or 'custom'
 * @return array
 */
function getImagesInFolder(?string $folder = null, string $order = 'asc')
{
    $supported_formats = array(
        'gif',
        'jpg',
        'jpeg',
        'png',
        'avif',
        'webp',
        'bmp'
    );
    try {
        $images = get_images_in_folder_cached((string) $folder, $supported_formats);
        if ($order === 'custom') {
            $customOrder = get_image_order((string) $folder);
            if (count($customOrder)) {
                return order_images_by_names($images, $customOrder);
            }
            $order = 'asc';
        }
        usort($images, function ($a, $b) use ($order) {
            if ($order === 'desc') {
                return strnatcasecmp($b, $a);
            }
            return strnatcasecmp($a, $b);
        });
        return $images;
    } catch (Exception $e) {
        throw $e;
    }
}

/**
 * Reads a folder listing from its JSON manifest, or scans and caches it.
 */
function get_images_in_folder_cached(string $folder, array $supported_formats): array
{
    if ($folder === '') {
        throw new Exception('no_folder');
    }

    $directory = image_directory_path($folder);
    if (!is_dir($directory)) {
        throw new Exception('no_folder');
    }

    $manifestFile = image_manifest_path($folder);
    $signature = image_manifest_signature($directory);
    $cached = @file_get_contents($manifestFile);
    if ($cached !== false) {
        $manifest = json_decode($cached, true);
        if (
            is_array($manifest)
            && ($manifest['signature'] ?? '') === $signature
            && is_array($manifest['images'] ?? null)
        ) {
            return array_values(array_filter($manifest['images'], 'is_string'));
        }
    }

    $images = getFilenamesInFolder($directory, $supported_formats);
    write_image_manifest($manifestFile, $signature, $images);
    return $images;
}

/**
 * Signature used to invalidate a cached folder listing.
 */
function image_manifest_signature(string $directory): string
{
    return (string) @filemtime($directory) . ':' . (string) @fileinode($directory);
}

/**
 * Atomically writes the cached folder listing.
 */
function write_image_manifest(string $file, string $signature, array $images): void
{
    $directory = dirname($file);
    if (!is_dir($directory) && !@mkdir($directory, 0755, true) && !is_dir($directory)) {
        return;
    }

    $payload = json_encode(
        ['signature' => $signature, 'images' => array_values(array_map('strval', $images))],
        JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
    );
    if ($payload === false) {
        return;
    }

    $tmp = $file . '.' . getmypid() . '.' . bin2hex(random_bytes(4)) . '.tmp';
    if (@file_put_contents($tmp, $payload, LOCK_EX) === false) {
        @unlink($tmp);
        return;
    }
    if (!@rename($tmp, $file)) {
        @unlink($tmp);
    }
}

/**
 * Drops the cached folder listing after files change.
 */
function invalidate_image_manifest(?string $folder): void
{
    if ($folder === null || $folder === '') {
        return;
    }
    @unlink(image_manifest_path($folder));
}

/**
 * Cache file for a folder listing.
 */
function image_manifest_path(string $folder): string
{
    return IMAGE_MANIFEST_FOLDER . DS . sha1(image_folder_relative($folder)) . '.json';
}

/**
 * Persisted custom drag order for a folder.
 */
function image_order_path(string $folder): string
{
    return IMAGE_ORDER_FOLDER . DS . sha1(image_folder_relative($folder)) . '.json';
}

/**
 * Reads the persisted custom order, if any.
 */
function get_image_order(string $folder): array
{
    $file = image_order_path($folder);
    if (!is_file($file)) {
        return [];
    }

    $data = json_decode((string) @file_get_contents($file), true);
    if (is_array($data) && isset($data['order']) && is_array($data['order'])) {
        $data = $data['order'];
    }
    if (!is_array($data)) {
        return [];
    }

    $order = [];
    foreach ($data as $name) {
        if (!is_string($name)) {
            continue;
        }
        $name = basename(str_replace('\\', '/', $name));
        if ($name === '' || $name === '.' || $name === '..') {
            continue;
        }
        $order[] = $name;
    }
    return array_values(array_unique($order));
}

/**
 * Writes the custom drag order as JSON. No database required.
 */
function save_image_order(string $folder, array $filenames): bool
{
    $file = image_order_path($folder);
    $directory = dirname($file);
    if (!is_dir($directory) && !@mkdir($directory, 0755, true) && !is_dir($directory)) {
        return false;
    }

    $order = [];
    foreach ($filenames as $name) {
        if (!is_string($name)) {
            continue;
        }
        $name = basename(str_replace('\\', '/', $name));
        if ($name === '' || $name === '.' || $name === '..') {
            continue;
        }
        $order[] = $name;
    }
    $order = array_values(array_unique($order));

    $payload = json_encode(['order' => $order], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    if ($payload === false) {
        return false;
    }

    $tmp = $file . '.' . getmypid() . '.' . bin2hex(random_bytes(4)) . '.tmp';
    if (@file_put_contents($tmp, $payload, LOCK_EX) === false) {
        @unlink($tmp);
        return false;
    }
    if (!@rename($tmp, $file)) {
        @unlink($tmp);
        return false;
    }
    return true;
}

/**
 * Removes the custom order (used when switching back to alphabetical).
 */
function delete_image_order(string $folder): void
{
    @unlink(image_order_path($folder));
}

/**
 * Applies a persisted custom order to a list of escaped filenames.
 */
function order_images_by_names(array $images, array $names): array
{
    $remaining = [];
    foreach ($images as $image) {
        $raw = htmlspecialchars_decode((string) $image, ENT_QUOTES);
        $remaining[$raw] = $image;
    }

    $ordered = [];
    foreach ($names as $name) {
        if (array_key_exists($name, $remaining)) {
            $ordered[] = $remaining[$name];
            unset($remaining[$name]);
        }
    }

    $rest = array_values($remaining);
    usort($rest, static fn ($a, $b): int => strnatcasecmp((string) $a, (string) $b));
    return array_merge($ordered, $rest);
}

/**
 * Normalize an image folder to a path relative to the site root.
 */
function image_folder_relative(string $folder): string
{
    $folder = rtrim(str_replace('\\', '/', $folder), '/');
    $root = rtrim(str_replace('\\', '/', ROOT_FOLDER), '/');

    if ($folder === $root) {
        return '';
    }
    if (str_starts_with($folder, $root . '/')) {
        return substr($folder, strlen($root) + 1);
    }
    return trim($folder, '/');
}

/**
 * Absolute path to the configured image folder.
 */
function image_directory_path(string $folder): string
{
    $relative = image_folder_relative($folder);
    return $relative === ''
        ? ROOT_FOLDER
        : ROOT_FOLDER . DS . str_replace('/', DS, $relative);
}

/**
 * Absolute path to an image inside a configured image folder.
 */
function image_source_path(string $folder, string $filename): string
{
    return image_directory_path($folder) . DS . basename($filename);
}

/**
 * Cache-busting version for an image based on its mtime and size.
 */
function image_version(string $folder, string $filename): string
{
    $path = image_source_path($folder, $filename);
    if (!is_file($path)) {
        return '';
    }

    return (string) @filemtime($path) . '-' . (string) @filesize($path);
}

/**
 * Public URL for the original image.
 */
function image_full_url(string $folder, string $filename): string
{
    $relative = image_folder_relative($folder);
    $path = ($relative !== '' ? $relative . '/' : '') . rawurlencode(basename($filename));

    return url($path);
}

/**
 * Public URL for a generated preview thumbnail.
 */
function image_thumbnail_url(string $folder, string $filename, int $width): string
{
    $query = 'thumb?file=' . rawurlencode(basename($filename)) . '&w=' . (int) $width;
    $version = image_version($folder, $filename);
    if ($version !== '') {
        $query .= '&v=' . rawurlencode($version);
    }

    return url($query);
}

/**
 * Build a srcset string for the configured thumbnail widths.
 */
function image_preview_srcset(string $folder, string $filename, array $widths = THUMBNAIL_WIDTHS): string
{
    $path = image_source_path($folder, $filename);
    $info = @getimagesize($path);
    if (!$info || empty($info[0])) {
        return '';
    }

    $originalWidth = (int) $info[0];
    $widths = array_values(array_unique(array_map('intval', $widths)));
    sort($widths);

    $candidates = [];
    foreach ($widths as $width) {
        if ($width <= 0) {
            continue;
        }
        if ($originalWidth <= $width) {
            $candidates[$originalWidth] = image_full_url($folder, $filename);
            break;
        }
        $candidates[$width] = image_thumbnail_url($folder, $filename, $width);
    }

    if (!$candidates) {
        return '';
    }
    ksort($candidates);

    $parts = [];
    foreach ($candidates as $width => $url) {
        $parts[] = $url . ' ' . $width . 'w';
    }

    return implode(', ', $parts);
}

/**
 * Image payload used by the API and editor gallery.
 */
function image_payload(string $folder, string $filename): array
{
    $filename = basename($filename);

    return [
        'src' => htmlspecialchars_decode(image_full_url($folder, $filename), ENT_QUOTES),
        'thumb' => htmlspecialchars_decode(image_thumbnail_url($folder, $filename, 800), ENT_QUOTES),
        'filename' => htmlspecialchars($filename, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
    ];
}

/**
 * Create a downscaled WebP preview for the thumbnail endpoint.
 */
function create_thumbnail(string $source, string $destination, int $maxWidth = 800, int $quality = 82): bool
{
    if (!extension_loaded('gd') || !function_exists('imagewebp') || !is_file($source)) {
        return false;
    }

    $info = @getimagesize($source);
    if (!$info || empty($info[0]) || empty($info[1])) {
        return false;
    }

    $orientation = image_exif_orientation($source, (int) ($info[2] ?? 0));
    $displayedWidth = orientation_swaps_dimensions($orientation) ? (int) $info[1] : (int) $info[0];
    $maxWidth = max(1, $maxWidth);
    if ($displayedWidth <= $maxWidth) {
        // The original is already small enough; let the endpoint serve it.
        return false;
    }

    $image = load_oriented_image($source, $info, $orientation);
    if (!$image) {
        return false;
    }

    $width = imagesx($image);
    $height = imagesy($image);
    $newWidth = $maxWidth;
    $newHeight = max(1, (int) round($height * ($newWidth / $width)));
    $thumbnail = imagecreatetruecolor($newWidth, $newHeight);
    if (!$thumbnail) {
        unset($image);
        return false;
    }

    imagealphablending($thumbnail, false);
    imagesavealpha($thumbnail, true);
    $transparent = imagecolorallocatealpha($thumbnail, 0, 0, 0, 127);
    imagefilledrectangle($thumbnail, 0, 0, $newWidth, $newHeight, $transparent);
    imagecopyresampled($thumbnail, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

    $quality = max(0, min(100, $quality));
    $ok = @imagewebp($thumbnail, $destination, $quality);
    unset($thumbnail, $image);

    return $ok && is_file($destination) && filesize($destination) > 0;
}

/**
 * Convert a raster image to WebP when GD supports it.
 * Returns true only when a non-empty destination file was written.
 */
function convert_image_to_webp(string $source, string $destination, int $quality = 82): bool
{
    if (!extension_loaded('gd') || !function_exists('imagewebp') || !is_file($source)) {
        return false;
    }

    $info = @getimagesize($source);
    if (!$info || !in_array($info[2] ?? null, [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_BMP], true)) {
        return false;
    }

    $image = load_oriented_image($source, $info, image_exif_orientation($source, (int) $info[2]));
    if (!$image) {
        return false;
    }
    imagealphablending($image, true);
    imagesavealpha($image, true);

    $quality = max(0, min(100, $quality));
    $ok = @imagewebp($image, $destination, $quality);
    unset($image);

    return $ok && is_file($destination) && filesize($destination) > 0;
}

function load_oriented_image(string $source, array $info, int $orientation = 1): GdImage|false
{
    if (!has_memory_to_decode((int) ($info[0] ?? 0), (int) ($info[1] ?? 0))) {
        return false;
    }

    $decoders = [
        IMAGETYPE_JPEG => 'imagecreatefromjpeg',
        IMAGETYPE_PNG => 'imagecreatefrompng',
        IMAGETYPE_GIF => 'imagecreatefromgif',
        IMAGETYPE_BMP => 'imagecreatefrombmp',
        IMAGETYPE_WEBP => 'imagecreatefromwebp',
    ];
    if (defined('IMAGETYPE_AVIF')) {
        $decoders[IMAGETYPE_AVIF] = 'imagecreatefromavif';
    }

    $decoder = $decoders[(int) ($info[2] ?? 0)] ?? null;
    if (!$decoder || !function_exists($decoder)) {
        return false;
    }

    $image = @$decoder($source);
    if (!$image) {
        return false;
    }

    if (function_exists('imagepalettetotruecolor')) {
        @imagepalettetotruecolor($image);
    }

    return apply_exif_orientation($image, $orientation);
}

function image_exif_orientation(string $source, int $imageType): int
{
    if ($imageType !== IMAGETYPE_JPEG || !function_exists('exif_read_data')) {
        return 1;
    }

    $exif = @exif_read_data($source);
    $orientation = (int) ($exif['Orientation'] ?? 1);

    return $orientation >= 1 && $orientation <= 8 ? $orientation : 1;
}

function orientation_swaps_dimensions(int $orientation): bool
{
    return $orientation >= 5;
}

function apply_exif_orientation(GdImage $image, int $orientation): GdImage
{
    if (in_array($orientation, [2, 7], true)) {
        imageflip($image, IMG_FLIP_HORIZONTAL);
    }
    if (in_array($orientation, [4, 5], true)) {
        imageflip($image, IMG_FLIP_VERTICAL);
    }

    $counterClockwiseAngle = match ($orientation) {
        3 => 180,
        5, 6, 7 => -90,
        8 => 90,
        default => 0,
    };
    if ($counterClockwiseAngle === 0) {
        return $image;
    }

    return imagerotate($image, $counterClockwiseAngle, 0) ?: $image;
}

function has_memory_to_decode(int $width, int $height): bool
{
    $limit = memory_limit_in_bytes();
    if ($limit < 0) {
        return true;
    }

    $estimatedBytes = $width * $height * GD_BYTES_PER_PIXEL * GD_DECODE_WORKING_COPIES;

    return memory_get_usage() + $estimatedBytes < $limit;
}

function memory_limit_in_bytes(): int
{
    $limit = trim((string) ini_get('memory_limit'));
    if ($limit === '' || $limit === '-1') {
        return -1;
    }

    $value = (int) $limit;

    return match (strtolower(substr($limit, -1))) {
        'g' => $value * 1024 ** 3,
        'm' => $value * 1024 ** 2,
        'k' => $value * 1024,
        default => $value,
    };
}

/**
 * Checks if folder is writable
 * @param  string $folder
 * @return boolean         [description]
 * @throws Exception       "no_rights" if not writable
 */
function folder_is_writable(string $folder)
{
    if (file_exists($folder)) {
        if (!is_writable($folder)) {
            throw new Exception("no_rights", 1);
        } else {
            return true;
        }
    }
    return false;
}

/**
 * Throws exceptions, used to check uploads
 * @param  array  $file
 * @param  string  $uploadfolder
 * @param  integer $max_filesize
 * @return [type]                [description]
 * @throws Exception
 */
function check_uploadedfile($file, $max_filesize = 2097152)
{
    $allowed_mimes = ['image/gif', 'image/jpeg', 'image/png', 'image/webp', 'image/avif', 'image/bmp', 'image/x-ms-bmp'];

    if (!$file || !is_array($file) || !array_key_exists('tmp_name', $file)) {
        throw new Exception("no_file", 1);
    }
    if (!is_uploaded_file($file['tmp_name'])) {
        throw new Exception("file_upload_error", 1);
    }
    if (filesize($file['tmp_name']) > $max_filesize) {
        throw new Exception("file_too_large", 1);
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!in_array($mime, $allowed_mimes)) {
        throw new Exception("invalid_file_type", 1);
    }

    return true;
}

function get_upload_error_slug(int $errorCode): string
{
    return match ($errorCode) {
        UPLOAD_ERR_INI_SIZE   => 'File is too large (>' . ini_get('upload_max_filesize') . ')',
        UPLOAD_ERR_FORM_SIZE  => 'File is too large',
        UPLOAD_ERR_PARTIAL    => 'File is partially uploaded',
        UPLOAD_ERR_NO_FILE    => 'No file was selected',
        UPLOAD_ERR_NO_TMP_DIR => 'No temporary directory is available',
        UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk',
        UPLOAD_ERR_EXTENSION  => 'A PHP extension blocked the file upload',
        default               => 'Unknown upload error',
    };
}

/**
 * Saves a file, non destructive, finds a name if filename exists
 * @param  array $file
 * @param  string $name   desired filename
 * @param  string $folder destination folder
 * @param  boolean $overwrite
 * @return string         saved file name
 */
function save_file(array $file, ?string $name, string $folder = VAR_FOLDER, bool $overwrite = false): string
{
    if (empty($file) || (isset($file['error']) && $file['error'] === UPLOAD_ERR_NO_FILE)) {
        return '';
    }

    if (isset($file['error']) && $file['error'] !== UPLOAD_ERR_OK) {
        throw new Exception(get_upload_error_slug($file['error']), $file['error']);
    }

    // Identify structural failures if error code is somehow 0 but data is missing
    if (empty($file["tmp_name"]) || empty($file["type"])) {
        throw new Exception("invalid_file_structure", 1);
    }

    $filename = $name ?: $file['name'];
    $basename = basename($filename);
    $extension = pathinfo($basename, PATHINFO_EXTENSION);
    $safeName = substr(sanitize_filename(pathinfo($basename, PATHINFO_FILENAME)), 0, MAX_UPLOADED_NAME_LENGTH);

    if ($overwrite) {
        $correctFilename = $filename;
    } else {
        $correctFilename = $safeName . '.' . $extension;
        if (file_exists($folder . DS . $correctFilename)) {
            $correctFilename = $safeName . '_' . bin2hex(random_bytes(4)) . '.' . $extension;
        }
    }

    if (!move_uploaded_file($file['tmp_name'], $folder . DS . $correctFilename)) {
        throw new Exception("move_failed", 1);
    }

    return $correctFilename;
}

/**
 * Renames a file
 * @param  string $file    file src
 * @param  string $newname desired name
 * @return string          saved filename or input if no file was found
 */
function update_filename(?string $file, ?string $newname): string
{
    if (!$file || !$newname) {
        return $file;
    }
    $dir = pathinfo($file, PATHINFO_DIRNAME);
    $ext = pathinfo($file, PATHINFO_EXTENSION);
    $filename = pathinfo($file, PATHINFO_FILENAME);
    $baseName = sanitize_filename($newname);
    $sanitizedNewname = $dir . DS . $baseName . '.' . $ext;
    if ($newname !== $filename) {
        if (file_exists($file)) {
            $counter = 1;
            while (file_exists($sanitizedNewname)) {
                $sanitizedNewname = $dir . DS . $baseName . '_' . $counter . '.' . $ext;
                $counter++;
            }
            rename($file, $sanitizedNewname);
            return $sanitizedNewname;
        }
    }
    return $file;
}

/**
 * Puts the content of an associative array into a file
 * @param  array  $data associative array
 * @param  string $file destination
 * @return bool
 * @throws Exception    if write fails
 */
function array_to_file(array $data, $file = DEFAULT_METAFILE)
{
    if (!$data || !is_array($data) || !count($data)) {
        return true;
    }
    $dir = ROOT_FOLDER;
    $filename = $file;
    if (!file_exists($dir)) {
        mkdir($dir, 0755, true);
    }

    $fp = fopen($filename, 'c+');
    if (!flock($fp, LOCK_EX)) {
        fclose($fp);
        throw new Exception("lock_failed", 1);
    }

    $tmp = $filename . '.tmp' . bin2hex(random_bytes(4));
    $tfp = fopen($tmp, 'w');
    if (!$tfp) {
        flock($fp, LOCK_UN);
        fclose($fp);
        throw new Exception("write_failed", 1);
    }

    try {
        foreach ($data as $key => $value) {
            $safeKey = str_replace(["\r", "\n"], ' ', (string) $key);
            $safeValue = str_replace(["\r", "\n"], ' ', (string) $value);
            if (fwrite($tfp, $safeKey . ": " . $safeValue . "\n") === false) {
                throw new Exception("write_failed", 1);
            }
        }
        fflush($tfp);
        fclose($tfp);
        if (!rename($tmp, $filename)) {
            throw new Exception("write_failed", 1);
        }
        flock($fp, LOCK_UN);
        fclose($fp);
        return true;
    } catch (Exception $e) {
        if (is_resource($tfp)) {
            fclose($tfp);
        }
        @unlink($tmp);
        flock($fp, LOCK_UN);
        fclose($fp);
        throw new Exception($e->getMessage(), $e->getCode());
    }
}

/**
 * Returns array of credentials from two lined text file
 * @param  string $file filename
 * @return array       containing email and password
 */
function get_credentials_from_file($file = DEFAULT_ACCOUNTFILE): array
{
    $credentials = array(
        'email' => null,
        'password' => null
    );
    $lines = file_to_lines($file);
    if ($lines && count($lines) >= 2) {
        $credentials['email'] = $lines[0];
        $credentials['password'] = $lines[1];
    }
    return $credentials;
}

/**
 * Verifies credentials
 * @param  string $email
 * @param  string $password
 * @return bool
 */
function check_credentials(string $email, string $password)
{
    if (!has_account() || !$email || !$password) {
        return false;
    }
    $credentials = get_credentials_from_file();
    return password_verify(sanitize_email($email), $credentials['email']) && password_verify($password, $credentials['password']);
}

/**
 * Checks whether password string passes certain criteria
 * @param  mixed $password
 * @return boolean
 */
function check_password($password)
{
    if (mb_strlen($password) < 8) {
        throw new Exception("password_short.", 1);
    }

    if (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9])(?=.*[^a-zA-Z0-9]).{8,}$/', $password)) {
        throw new Exception("password_bad", 1);
    }

    return true;
}

function has_token(string $filename = '.token'): bool
{
    return file_exists(VAR_FOLDER . DS . $filename);
}

function ensure_token(): void
{
    if (!has_token()) {
        create_token();
    }
}

function get_token(string $form_name, string $filename = '.token'): string
{
    $file = VAR_FOLDER . DS . $filename;
    if (file_exists($file)) {
        $lines = explode("\n", file_get_contents($file));
        if (is_array($lines) && count($lines)) {
            return hash('sha512', $lines[0] . session_id() . $form_name);
        }
    }

    return '';
}

/**
 * Compares provided token with token on file
 */
function check_token(?string $token, ?string $form_name): bool
{
    $expected = get_token((string) $form_name);
    if (!$token || $expected === '') {
        return false;
    }
    return hash_equals($expected, $token);
}

/**
 * Generate token and save it on file
 */
function create_token(string $filename = '.token'): bool
{
    try {
        ensure_var_folder();
        $file = fopen(VAR_FOLDER . DS . $filename, "w");
        fwrite($file, bin2hex(random_bytes(32)) . "\n");
        fclose($file);
        return true;
    } catch (Exception $e) {
        throw new Exception($e->getMessage(), $e->getCode());
    }
    return false;
}

/**
 * Parses sessions file content
 */
function parse_sessions(string $content): array
{
    try {
        $json = json_decode($content);
        if ($json && count($json)) {
            return $json;
        }
    } catch (\Exception $e) {
        throw $e;
    }
    return [];
}

/**
 * Invalidates session on file
 */
function invalidate_sessions(string $filename = DEFAULT_SESSIONSFILE): bool
{
    session_destroy();
    if (!file_exists(VAR_FOLDER) || !file_exists($filename)) {
        return true;
    }
    if (file_exists($filename)) {
        unlink($filename);
        return true;
    }
    return false;
}

/**
 * Validates session on file
 */
function validate_session(string $id, string $key): bool
{
    if (file_exists(DEFAULT_SESSIONSFILE)) {
        $content = file_get_contents(DEFAULT_SESSIONSFILE);
        $sessions = parse_sessions($content);
        if (($index = getindex_sessionbykey($id, $key, $sessions)) > -1) {
            if (!isset($sessions[$index])) {
                return false;
            }
            if (((int) (new \DateTime())->getTimestamp() - (int) $sessions[$index]->time) / (60 * 60) < SESSION_MAXDURATION) {
                return true;
            }
        }
    }
    return false;
}

/**
 * Returns session index provided a valid id/key pair
 * @param  mixed $id
 * @param  mixed $key
 * @param  array $sessions
 * @return int  > 0 if valid, -1 if not
 */
function getindex_sessionbykey($id, $key, $sessions)
{
    if (!$sessions) {
        return -1;
    }
    $i = -1;
    while (++$i < count($sessions)) {
        if (property_exists($sessions[$i], $key)) {
            if (password_verify($id, $sessions[$i]->$key)) {
                return $i;
            }
        }
    }
    return -1;
}

/**
 * Append new session to file
 * @param mixed $id
 * @param mixed $key
 */
function add_session($id, $key)
{
    $filename = DEFAULT_SESSIONSFILE;
    ensure_var_folder();

    $fp = fopen($filename, 'c+');
    if (!flock($fp, LOCK_EX)) {
        fclose($fp);
        throw new Exception("lock_failed", 1);
    }

    try {
        $content = file_get_contents($filename);
        $sessions = $content ? parse_sessions($content) : [];

        if (($index = getindex_sessionbykey($id, $key, $sessions)) > -1 && isset($sessions[$index])) {
            $sessions[$index]->time = (new \DateTime())->getTimestamp();
        } else {
            $sessions[] = (object) array(
                'id' => password_hash($id, PASSWORD_DEFAULT),
                'time' => (new \DateTime())->getTimestamp()
            );
        }

        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, json_encode($sessions) . "\n");
        flock($fp, LOCK_UN);
        fclose($fp);
        return true;
    } catch (Exception $e) {
        flock($fp, LOCK_UN);
        fclose($fp);
        throw new Exception($e->getMessage(), $e->getCode());
    }
}

function get_sessions(): array
{
    ensure_var_folder();
    if (file_exists(DEFAULT_SESSIONSFILE)) {
        return parse_sessions(file_get_contents(DEFAULT_SESSIONSFILE));
    } else {
        return [];
    }
}

function ensure_var_folder(): void
{
    if (!is_dir(VAR_FOLDER)) {
        mkdir(VAR_FOLDER, 0755, true);
    }
    protect_var_folder();
}

function protect_var_folder(): void
{
    $accessFile = VAR_FOLDER . DS . '.htaccess';
    if (is_dir(VAR_FOLDER) && !file_exists($accessFile)) {
        @file_put_contents($accessFile, VAR_FOLDER_ACCESS_RULES);
    }
}

/**
 * Recursively deletes a file or directory.
 * Directories are emptied first so cache folders such as
 * var/manifests, var/orders, and var/thumbnails do not trip unlink().
 *
 * @param  string $path
 * @return bool
 */
function remove_path(string $path): bool
{
    if (is_link($path) || is_file($path)) {
        return @unlink($path);
    }

    if (!is_dir($path)) {
        return false;
    }

    $entries = @scandir($path);
    if ($entries === false) {
        return false;
    }

    $ok = true;
    foreach ($entries as $entry) {
        if ($entry === '.' || $entry === '..') {
            continue;
        }
        if (!remove_path($path . DS . $entry)) {
            $ok = false;
        }
    }

    return @rmdir($path) && $ok;
}

/**
 * Deletes everything in the var folder except defaults
 * @return void
 */
function clean_installation()
{
    $files = glob(VAR_FOLDER . DS . '*');
    if (!is_array($files)) {
        return;
    }
    foreach ($files as $file) {
        if ($file === DEFAULT_ACCOUNTFILE || $file === DEFAULT_METAFILE) {
            continue;
        }
        if (is_dir($file)) {
            remove_path($file);
        } elseif (is_file($file) || is_link($file)) {
            @unlink($file);
        }
    }
}

/**
 * Delete metafiles, var folder content, with an option to delete images
 * @param  boolean $deleteimages
 * @return void
 */
function uninstall(bool $deleteimages = false)
{
    $meta = file_exists(DEFAULT_METAFILE) ? textFileToArray(DEFAULT_METAFILE) : null;
    $files = glob(VAR_FOLDER . DS . '{,.}[!.,!..]*', GLOB_BRACE);
    foreach ($files as $file) {
        remove_path($file);
    }

    if (true === $deleteimages) {
        $imagesdir = $meta && array_key_exists('imagesfolder', $meta)
            ? ROOT_FOLDER . DS . sanitize_image_folder(htmlspecialchars_decode($meta['imagesfolder'], ENT_QUOTES))
            : DEFAULT_IMAGEFOLDER;

        $files = glob($imagesdir . DS . '{,.}[!.,!..]*', GLOB_BRACE);
        foreach ($files as $file) {
            if (is_file($file) || is_link($file)) {
                @unlink($file);
            }
        }
    }

    if ($meta) {
        @unlink(DEFAULT_METAFILE);
    }
}

/**
 * Output a stylized error html
 */
function put_error(string $message)
{
    echo "<aside class=\"notice error\">" . htmlspecialchars($message) . "</aside>";
}

/**
 * Output a stylized success html
 */
function put_success(string $message): void
{
    echo "<aside class=\"notice success\">" . htmlspecialchars($message) . "</aside>";
}

/**
 * Return the default font stack used when none is configured.
 */
function default_font_family(): string
{
    return '"Arcadia Textbook", "SF Mono", "Arcadia", "Zwizz", "Fira Code", "IBM Plex Mono", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen, Ubuntu, Cantarell, "Open Sans", "Helvetica Neue", sans-serif';
}

/**
 * Return the first family from a CSS font stack, or an empty string.
 */
function first_font_family(?string $family): string
{
    $family = trim((string) $family);
    if ($family === '') {
        return '';
    }
    $parts = explode(',', $family);
    return trim($parts[0], " \t\n\r\0\x0B\"'");
}

/**
 * Sanitize a hex color, falling back when the value is not a valid color.
 */
function sanitize_hex_color(?string $color, string $fallback = '#c0c0c0'): string
{
    $color = trim((string) $color);
    if (preg_match('/^#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{4}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})$/', $color)) {
        return $color;
    }
    return $fallback;
}

/**
 * Sanitize a CSS font-family value, rejecting anything that could break out
 * of the declaration.
 */
function sanitize_font_family(?string $family, ?string $fallback = null): string
{
    $family = trim((string) $family);
    $fallback = $fallback ?? default_font_family();
    if ($family === '' || strlen($family) > 300) {
        return $fallback;
    }
    // Letters, digits, spaces, commas, quotes, hyphens, underscores only.
    if (!preg_match('/^[A-Za-z0-9\s,\'"_-]+$/', $family)) {
        return $fallback;
    }
    return $family;
}

/**
 * Sanitize user-provided HTML with a strict tag allowlist.
 * Disallowed tags are unwrapped; script-like elements are removed entirely;
 * all attributes are stripped.
 */
function sanitize_html(?string $html = ''): string
{
    $html = (string) $html;
    if (trim($html) === '') {
        return '';
    }

    $allowed = ['p', 'br', 'strong', 'em', 'u', 'span'];
    $doc = new DOMDocument('1.0', 'UTF-8');
    $previous = libxml_use_internal_errors(true);
    $doc->loadHTML(
        '<?xml encoding="UTF-8"><div>' . $html . '</div>',
        LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
    );
    libxml_clear_errors();
    libxml_use_internal_errors($previous);

    $root = $doc->getElementsByTagName('div')->item(0);
    if (!$root) {
        return htmlspecialchars(strip_tags($html), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    $removeEntirely = ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'math', 'template'];
    $clean = function (DOMNode $node) use (&$clean, $allowed, $removeEntirely): void {
        if ($node->nodeType === XML_COMMENT_NODE) {
            $node->parentNode?->removeChild($node);
            return;
        }
        if ($node->nodeType !== XML_ELEMENT_NODE) {
            return;
        }

        foreach (iterator_to_array($node->attributes) as $attribute) {
            $node->removeAttribute($attribute->nodeName);
        }

        $name = strtolower($node->nodeName);
        if (!in_array($name, $allowed, true)) {
            if (in_array($name, $removeEntirely, true)) {
                $node->parentNode?->removeChild($node);
                return;
            }
            // Unwrap unknown tags, keeping their text content.
            while ($node->firstChild) {
                $node->parentNode?->insertBefore($node->firstChild, $node);
            }
            $node->parentNode?->removeChild($node);
            return;
        }

        foreach (iterator_to_array($node->childNodes) as $child) {
            $clean($child);
        }
    };

    foreach (iterator_to_array($root->childNodes) as $child) {
        $clean($child);
    }

    $result = '';
    foreach ($root->childNodes as $child) {
        $result .= $doc->saveHTML($child);
    }
    return trim($result);
}

/**
 * Sanitize a relative image-folder path and reject traversal attempts.
 */
function sanitize_image_folder(?string $folder, ?string $default = null): string
{
    $default = $default ?? pathinfo(DEFAULT_IMAGEFOLDER, PATHINFO_FILENAME);
    $folder = trim((string) $folder);
    $folder = str_replace('\\', '/', $folder);
    // Reject absolute paths before normalizing.
    if (str_starts_with($folder, '/')) {
        return $default;
    }
    $folder = trim($folder, '/');

    if ($folder === '' || str_contains($folder, "\0")) {
        return $default;
    }
    // Reject absolute paths and Windows drive prefixes.
    if (preg_match('/^[A-Za-z]:/', $folder)) {
        return $default;
    }
    // Reject empty, current, and parent segments.
    foreach (explode('/', $folder) as $segment) {
        if ($segment === '' || $segment === '.' || $segment === '..') {
            return $default;
        }
    }
    // Keep a conservative character set for a relative folder name.
    if (!preg_match('/^[A-Za-z0-9 ._\/-]+$/', $folder)) {
        return $default;
    }
    return $folder;
}

/**
 * Applies sanitization rules to filename string
 */
function sanitize_filename(?string $filename = null, ?string $replace = '-'): string
{
    if (!$filename) {
        return bin2hex(random_bytes(4));
    }

    // Note whether the name legitimately starts with a hyphen, so we can
    // keep coordinate-style names like "-21.18,165.08.png" while still
    // dropping hyphens introduced by replacing reserved characters.
    $keepLeadingHyphen = str_starts_with(ltrim($filename, ' .'), '-');

    // Remove control characters and null bytes
    $filename = preg_replace('/[\x00-\x1f\x7f]/u', '', $filename);

    // Replace sequences of reserved characters and shell metacharacters with a single hyphen
    $filename = preg_replace('/[<>:"\/\\\\|?*&$#()\[\]{}\'!~;]+/', '-', $filename);

    // Remove leading/trailing periods and spaces, and hyphens left behind by
    // the replacement above (unless the original name started with one).
    $filename = trim($filename, ' .');
    $filename = rtrim($filename, '-');
    if (!$keepLeadingHyphen) {
        $filename = ltrim($filename, '-');
    }

    // Handle Windows reserved device names
    $reserved_names = [
        'CON',
        'PRN',
        'AUX',
        'NUL',
        'COM1',
        'COM2',
        'COM3',
        'COM4',
        'COM5',
        'COM6',
        'COM7',
        'COM8',
        'COM9',
        'LPT1',
        'LPT2',
        'LPT3',
        'LPT4',
        'LPT5',
        'LPT6',
        'LPT7',
        'LPT8',
        'LPT9'
    ];

    if (in_array(strtoupper($filename), $reserved_names)) {
        $filename = '_' . $filename;
    }

    // Limit filename to 255 characters
    return substr($filename, 0, 255);
}

/**
 * Apply sanitization rules to email string
 */
function sanitize_email(string $text): string
{
    return filter_var(strtolower(trim($text)), FILTER_SANITIZE_EMAIL);
}

/**
 * Apply sanitization rules to text string
 */
function sanitize_text(?string $text = ''): string
{
    return trim($text);
}

/**
 * Apply sanitization rules to password string
 */
function sanitize_password(?string $password): ?string
{
    return $password;
}

/**
 * Test if default account file exists
 */
function has_account(): bool
{
    return file_exists(DEFAULT_ACCOUNTFILE);
}

/**
 * Test if default metafile file exists and contains data
 */
function has_meta(): bool
{
    return file_exists(DEFAULT_METAFILE) && ($meta = textFileToArray(DEFAULT_METAFILE)) && count($meta);
}

/**
 * Test if installation files exist
 */
function is_installed(): bool
{
    return has_account() && has_meta();
}

/**
 * Perform stranslation on given string
 * @param  mixed $string
 * @param  string $extra    extra content to append to translation
 * @return string
 */
function translate(?string $string, ?string $extra = "", ?string $language = ''): string
{
    $httpLang = array_key_exists('HTTP_ACCEPT_LANGUAGE', $_SERVER) ? mb_substr($_SERVER['HTTP_ACCEPT_LANGUAGE'], 0, 2) : null;
    $translation = loadTranslation(!$language ? $httpLang : $language);
    if ($translation && count($translation)) {
        $translated = '';
        if (array_key_exists($string, $translation)) {
            $translated = $translation[$string];
            $translated .= mb_strlen($extra) ? "<br/>" . $extra : "";
        } else {
            return $translated = $language != "en" ? translate($string, $extra, 'en') : '';
        }
        return $translated;
    } else {
        return '';
    }
}

/**
 * Load translation from file
 * @param  string $language
 * @return array
 */
function loadTranslation(?string $language = 'en'): array
{
    $fileContent = @file_get_contents(TRANSLATIONS_FOLDER . DS . $language . '.json');
    if ($fileContent) {
        $content = json_decode($fileContent, true);
        if ($content && count($content)) {
            return $content;
        }
    }
    return $language == 'en' ? [] : loadTranslation('en');
}

/**
 * Build absolute url from provided path
 * @param  string $path
 * @return string
 */
function url(?string $path = ''): string
{
    // server protocol (respect reverse proxies)
    $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
        ? 'https'
        : 'http';

    // host, including a non-default port when present
    $host = $_SERVER['HTTP_HOST'] ?? '';
    if (!$host) {
        $domain = $_SERVER['SERVER_NAME'] ?? 'localhost';
        $port = (int) ($_SERVER['SERVER_PORT'] ?? 80);
        $defaultPort = $protocol === 'https' ? 443 : 80;
        $host = $domain . ($port === $defaultPort ? '' : ':' . $port);
    }

    $root = ROOT_URL !== '' ? '/' . trim(ROOT_URL, '/') : '';
    $path = ($path && $path[0] !== '/' ? '/' : '') . ($path ? htmlspecialchars($path) : '');
    // put em all together to get the complete base URL
    return "$protocol://$host$root$path";
}

/**
 * Output json formatted response with http response code
 * @param  string  $message
 * @param  integer $code    html code, defaults to server error
 * @param  mixed  $data     content
 * @return void
 */
function json_response(?string $message = 'Error', ?int $code = 500, mixed $data = null): void
{
    header('Content-Type: application/json');
    $response = [
        'code' => $code,
        'data' => $data,
        'message' => $message
    ];
    http_response_code($code);
    echo json_encode($response);
}

function login(?string $clientIp = null)
{
    if (isset($_POST['email']) && isset($_POST['password']) && check_token($_POST['csrf_token'] ?? null, 'edit')) {
        if (check_credentials($_POST['email'], $_POST['password']) === true) {
            // Prevent session fixation: issue a fresh session ID on login.
            session_regenerate_id(true);
            $_SESSION['id'] = $_POST['email'];
            add_session($_POST['email'], 'id');
            reset_rate_limit($_POST['email'], $clientIp);
            return true;
        } else {
            record_failed_attempt($_POST['email'], $clientIp);
            throw new \Exception('bad credentials');
        }
    }
    return false;
}

function normalize_ip(string $ip): ?string
{
    if (str_starts_with($ip, '::ffff:')) {
        $ip = substr($ip, 5);
    }
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : null;
}

function record_failed_attempt(string $email, ?string $clientIp = null): void
{
    $file = VAR_FOLDER . DS . '.ratelimit';
    $fp = fopen($file, 'c+');
    if (!flock($fp, LOCK_EX)) {
        fclose($fp);
        return;
    }

    try {
        $content = file_exists($file) && filesize($file) > 0 ? file_get_contents($file) : '';
        $data = $content ? json_decode($content, true) : [];
        if (!is_array($data)) {
            $data = [];
        }
    } catch (\Throwable $e) {
        $data = [];
    }

    $now = time();
    $window = defined('RATE_LIMIT_WINDOW') ? RATE_LIMIT_WINDOW : 300;

    $keysToTrack = ['email:' . strtolower(trim($email))];
    if ($clientIp) {
        $normalizedIp = normalize_ip($clientIp);
        if ($normalizedIp) {
            $keysToTrack[] = 'ip:' . $normalizedIp;
        }
    }

    foreach ($keysToTrack as $key) {
        if (!isset($data[$key])) {
            $data[$key] = ['count' => 0, 'reset' => $now + $window];
        }
        if ($now > $data[$key]['reset']) {
            $data[$key] = ['count' => 0, 'reset' => $now + $window];
        }
        $data[$key]['count']++;
        $data[$key]['last_attempt'] = $now;
    }

    $data = cleanup_stale_entries($data, $now);

    ftruncate($fp, 0);
    rewind($fp);
    fwrite($fp, json_encode($data));
    flock($fp, LOCK_UN);
    fclose($fp);
}

function check_rate_limit(string $email, ?string $clientIp = null): bool
{
    $file = VAR_FOLDER . DS . '.ratelimit';
    if (!file_exists($file) || filesize($file) === 0) {
        return true;
    }

    $fp = fopen($file, 'r');
    if (!flock($fp, LOCK_SH)) {
        fclose($fp);
        return true;
    }

    try {
        $data = json_decode(file_get_contents($file), true);
        if (!is_array($data)) {
            $data = [];
        }
    } catch (\Throwable $e) {
        $data = [];
    }
    flock($fp, LOCK_UN);
    fclose($fp);

    $now = time();
    $maxAttempts = defined('RATE_LIMIT_MAX_ATTEMPTS') ? RATE_LIMIT_MAX_ATTEMPTS : 5;

    $keysToCheck = ['email:' . strtolower(trim($email))];
    if ($clientIp) {
        $normalizedIp = normalize_ip($clientIp);
        if ($normalizedIp) {
            $keysToCheck[] = 'ip:' . $normalizedIp;
        }
    }

    foreach ($keysToCheck as $key) {
        if (isset($data[$key]) && is_array($data[$key])) {
            if ($now > ($data[$key]['reset'] ?? 0)) {
                continue;
            }
            if (($data[$key]['count'] ?? 0) >= $maxAttempts) {
                throw new \Exception('rate_limited');
            }
        }
    }

    return true;
}

function reset_rate_limit(string $email, ?string $clientIp = null): void
{
    $file = VAR_FOLDER . DS . '.ratelimit';
    if (!file_exists($file) || filesize($file) === 0) {
        return;
    }

    $fp = fopen($file, 'c+');
    if (!flock($fp, LOCK_EX)) {
        fclose($fp);
        return;
    }

    try {
        $content = stream_get_contents($fp) ?: '';
        rewind($fp);
        $data = $content ? json_decode($content, true) : [];
        if (!is_array($data)) {
            $data = [];
        }
    } catch (\Throwable $e) {
        $data = [];
    }

    $keysToRemove = ['email:' . strtolower(trim($email))];
    if ($clientIp) {
        $normalizedIp = normalize_ip($clientIp);
        if ($normalizedIp) {
            $keysToRemove[] = 'ip:' . $normalizedIp;
        }
    }

    $modified = false;
    foreach ($keysToRemove as $key) {
        if (isset($data[$key])) {
            unset($data[$key]);
            $modified = true;
        }
    }

    if ($modified) {
        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, json_encode($data));
    }

    flock($fp, LOCK_UN);
    fclose($fp);
}

function cleanup_stale_entries(array $data, int $now): array
{
    $window = defined('RATE_LIMIT_WINDOW') ? RATE_LIMIT_WINDOW : 300;
    $buffer = $window * 2;

    foreach ($data as $key => $entry) {
        if (isset($entry['reset']) && ($now - $entry['reset']) > $buffer) {
            unset($data[$key]);
        }
    }

    return $data;
}

function asset_url(string $path): string
{
    $file = ROOT_FOLDER . DS . str_replace('/', DS, ltrim($path, '/'));
    $version = @filemtime($file);

    return url($path) . ($version ? '?v=' . $version : '');
}
