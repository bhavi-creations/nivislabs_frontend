<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

function applyProductImageOrientation(GdImage $image, string $source): GdImage
{
    if (!function_exists('exif_read_data')) {
        return $image;
    }

    $orientation = (int) (@exif_read_data($source)['Orientation'] ?? 1);
    if (in_array($orientation, [2, 5, 7], true)) {
        imageflip($image, IMG_FLIP_HORIZONTAL);
    } elseif ($orientation === 4) {
        imageflip($image, IMG_FLIP_VERTICAL);
    }
    $rotation = match ($orientation) {
        3 => 180,
        5, 8 => 90,
        6, 7 => -90,
        default => 0,
    };

    return $rotation ? (imagerotate($image, $rotation, 0) ?: $image) : $image;
}

try {
    if (count($argv) !== 3 || !preg_match('/\.webp$/i', $argv[2])) {
        throw new RuntimeException('Usage: php tools/optimize-product-image.php input-image output.webp');
    }
    if (!function_exists('imagewebp')) {
        throw new RuntimeException('Enable PHP GD with WebP support first.');
    }
    [, $source, $destination] = $argv;
    if (file_exists($destination) || !is_dir(dirname($destination))) {
        throw new RuntimeException('Use a new output filename in an existing directory.');
    }
    if (!is_file($source) || filesize($source) > 20 * 1024 * 1024) {
        throw new RuntimeException('The input must be a local image of 20 MiB or less.');
    }
    $info = @getimagesize($source);
    if (!$info || $info[0] * $info[1] > 24_000_000) {
        throw new RuntimeException('The input must be a valid image of 24 megapixels or less.');
    }

    $original = match ($info[2]) {
        IMAGETYPE_JPEG => @imagecreatefromjpeg($source),
        IMAGETYPE_PNG => @imagecreatefrompng($source),
        IMAGETYPE_WEBP => @imagecreatefromwebp($source),
        default => false,
    };
    if (!$original) {
        throw new RuntimeException('Expected a decodable JPEG, PNG or still WebP.');
    }
    if ($info[2] === IMAGETYPE_JPEG) {
        $original = applyProductImageOrientation($original, $source);
    }

    $scale = min(1, 800 / max(imagesx($original), imagesy($original)));
    $width = max(1, (int) round(imagesx($original) * $scale));
    $height = max(1, (int) round(imagesy($original) * $scale));
    $optimized = imagecreatetruecolor($width, $height);
    imagealphablending($optimized, false);
    imagesavealpha($optimized, true);
    imagecopyresampled($optimized, $original, 0, 0, 0, 0, $width, $height, imagesx($original), imagesy($original));

    foreach ([88, 84, 80, 76] as $quality) {
        ob_start();
        $encoded = imagewebp($optimized, null, $quality);
        $webp = ob_get_clean();
        if (!$encoded || $webp === '') {
            throw new RuntimeException('The optimized image could not be encoded.');
        }
        if (strlen($webp) <= 50_000) {
            break;
        }
    }

    $output = @fopen($destination, 'xb');
    if (!$output) {
        throw new RuntimeException('Could not create the output image.');
    }
    $bytes = fwrite($output, $webp);
    fclose($output);
    if ($bytes !== strlen($webp)) {
        unlink($destination);
        throw new RuntimeException('The output image could not be written completely.');
    }
    printf("%d × %d WebP, %d → %d bytes\n", $width, $height, filesize($source), $bytes);
    if ($bytes > 50_000) {
        fwrite(STDERR, "Above 50 KB at the minimum quality setting. Review before publishing.\n");
    }
} catch (RuntimeException $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
