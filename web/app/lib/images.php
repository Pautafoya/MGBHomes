<?php
declare(strict_types=1);

/**
 * Photos are never cropped. Every upload is saved at three widths in WebP (plus one JPEG
 * for old browsers and link previews) and the page lets the browser pick the right one.
 */
const IMAGE_SIZES = ['s' => 640, 'm' => 1280, 'l' => 2000];
const IMAGE_MAX_BYTES = 32 * 1024 * 1024;

/**
 * Validate an uploaded file, resize it and save its variants in uploads/<dir>/.
 * Returns ['file' => base name, 'width' => px, 'height' => px] of the largest variant.
 */
function image_store(string $tmpPath, string $dir): array
{
    $info = @getimagesize($tmpPath);
    $loaders = [IMAGETYPE_JPEG => 'imagecreatefromjpeg', IMAGETYPE_PNG => 'imagecreatefrompng', IMAGETYPE_WEBP => 'imagecreatefromwebp'];
    if (!$info || !isset($loaders[$info[2]])) {
        throw new RuntimeException('That file is not a JPG, PNG or WebP image.');
    }
    if (filesize($tmpPath) > IMAGE_MAX_BYTES) {
        throw new RuntimeException('That image is larger than 32 MB.');
    }
    // decoding needs about 5 bytes per pixel; ask for room and refuse what cannot fit
    @ini_set('memory_limit', '512M');
    if ($info[0] * $info[1] > 60_000_000) {
        throw new RuntimeException('That image has too many pixels. Export it at 6000 px or less on its long side.');
    }

    $source = @$loaders[$info[2]]($tmpPath);
    if (!$source) {
        throw new RuntimeException('The image could not be read.');
    }
    $source = image_upright($source, $info[2] === IMAGETYPE_JPEG ? $tmpPath : null);
    $srcW = imagesx($source);
    $srcH = imagesy($source);

    $target = MEDIA_DIR . '/' . $dir;
    if (!is_dir($target) && !mkdir($target, 0775, true)) {
        throw new RuntimeException('The uploads folder is not writable.');
    }
    $name = bin2hex(random_bytes(6));
    $largest = [0, 0];
    foreach (IMAGE_SIZES as $label => $max) {
        $w = min($max, $srcW);
        $h = (int) round($srcH * $w / $srcW);
        $scaled = imagecreatetruecolor($w, $h);
        imagefill($scaled, 0, 0, imagecolorallocate($scaled, 255, 255, 255));
        imagecopyresampled($scaled, $source, 0, 0, 0, 0, $w, $h, $srcW, $srcH);
        imagewebp($scaled, "$target/$name-$label.webp", 82);
        if ($label === 'm') {
            imageinterlace($scaled, true);
            imagejpeg($scaled, "$target/$name-m.jpg", 82);
        }
        imagedestroy($scaled);
        $largest = [$w, $h];
    }
    imagedestroy($source);

    return ['file' => $name, 'width' => $largest[0], 'height' => $largest[1]];
}

/** Rotate a photo according to its EXIF orientation (phone cameras). */
function image_upright(GdImage $image, ?string $jpegPath): GdImage
{
    if (!$jpegPath || !function_exists('exif_read_data')) {
        return $image;
    }
    $angle = match ((int) (@exif_read_data($jpegPath)['Orientation'] ?? 1)) {
        3 => 180, 6 => -90, 8 => 90, default => 0,
    };
    return $angle ? (imagerotate($image, $angle, 0) ?: $image) : $image;
}

function image_delete(string $dir, string $file): void
{
    if (!preg_match('/^[a-f0-9]+$/', $file)) {
        return;
    }
    foreach (array_unique([MEDIA_DIR, UPLOAD_DIR]) as $base) {
        foreach (glob("$base/$dir/$file-*") ?: [] as $path) {
            @unlink($path);
        }
    }
}

function image_url(string $dir, string $file, string $size = 'm', string $ext = 'webp'): string
{
    // photos uploaded in the dashboard are under /media, the ones that ship with the site under /uploads
    $uploaded = DATA_OUTSIDE && is_file(MEDIA_DIR . "/$dir/$file-$size.$ext");
    return url(($uploaded ? 'media' : 'uploads') . "/$dir/$file-$size.$ext");
}

/**
 * Responsive <picture>. $sizes tells the browser how wide the photo is drawn
 * (for example "(max-width: 699px) 100vw, 50vw") so it downloads the smallest file that looks sharp.
 */
function picture(string $dir, ?array $image, string $alt, string $sizes = '100vw', array $attrs = []): string
{
    if (!$image) {
        return '';
    }
    $srcset = [];
    foreach (IMAGE_SIZES as $label => $max) {
        $w = min($max, (int) $image['width']);
        $srcset[$w] = image_url($dir, $image['file'], $label) . " {$w}w";
    }
    $attrs += ['loading' => 'lazy', 'decoding' => 'async'];
    if ($attrs['loading'] === 'eager') {
        $attrs += ['fetchpriority' => 'high'];
    }
    $extra = '';
    foreach ($attrs as $key => $value) {
        $extra .= ' ' . $key . '="' . e($value) . '"';
    }
    return '<picture><source type="image/webp" srcset="' . e(implode(', ', $srcset)) . '" sizes="' . e($sizes) . '">'
        . '<img src="' . e(image_url($dir, $image['file'], 'm', 'jpg')) . '" alt="' . e($alt) . '" width="' . (int) $image['width'] . '" height="' . (int) $image['height'] . '"' . $extra . '></picture>';
}

/** <picture> for a property photo. */
function photo(array $photo, string $sizes = '100vw', array $attrs = [], ?string $alt = null): string
{
    return picture('p/' . $photo['property_id'], $photo, $alt ?? $photo['alt'], $sizes, $attrs);
}

/** What the full-screen viewer needs to draw a property photo: address, sizes and description. */
function photo_source(array $photo): array
{
    $dir = 'p/' . $photo['property_id'];
    $srcset = [];
    foreach (IMAGE_SIZES as $label => $max) {
        $w = min($max, (int) $photo['width']);
        $srcset[$w] = image_url($dir, $photo['file'], $label) . " {$w}w";
    }
    return [
        'src' => image_url($dir, $photo['file'], 'l'),
        'srcset' => implode(', ', $srcset),
        'alt' => (string) $photo['alt'],
        'w' => (int) $photo['width'],
        'h' => (int) $photo['height'],
    ];
}

/**
 * Arrange photos in the gallery rows of the approved design. Rows hold 2, 3, 1, 2, 2, 3
 * photos and then repeat; each row spans the full width and its photos share one height,
 * so nothing is cropped. A row that would come out too tall (upright photos) takes more
 * photos until it is wide enough.
 */
function gallery_rows(array $photos): array
{
    $pattern = [2, 3, 1, 2, 2, 3];
    $minimum = 1.9; // combined width / height of a row; below this the row is taller than half its width
    $rows = [];
    $row = [];
    $sum = 0.0;
    foreach ($photos as $photo) {
        $ratio = $photo['width'] / max(1, $photo['height']);
        $row[] = $photo + ['ratio' => round($ratio, 4)];
        $sum += $ratio;
        $wanted = $pattern[count($rows) % count($pattern)];
        if (count($row) >= $wanted && ($sum >= $minimum || ($wanted === 1 && $ratio >= 1))) {
            $rows[] = $row;
            $row = [];
            $sum = 0.0;
        }
    }
    if ($row) {
        // a lone upright photo would fill the whole screen: let it join the row above
        if ($sum < 1 && $rows) {
            $rows[count($rows) - 1] = [...$rows[count($rows) - 1], ...$row];
        } else {
            $rows[] = $row;
        }
    }
    return $rows;
}

/** Delete a folder of uploads with everything in it. */
function upload_dir_remove(string $dir): void
{
    foreach (array_unique([MEDIA_DIR, UPLOAD_DIR]) as $base) {
        foreach (glob("$base/$dir/*") ?: [] as $file) {
            @unlink($file);
        }
        @rmdir("$base/$dir");
    }
}
