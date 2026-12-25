<?php

use App\Services\ImageProcessor;
use Illuminate\Contracts\Console\Kernel;

$root = (function (): string {
    $dir = __DIR__;
    for ($i = 0; $i < 8; $i++) {
        if (is_file($dir.'/vendor/autoload.php') && is_file($dir.'/bootstrap/app.php')) {
            return $dir;
        }
        $parent = dirname($dir);
        if ($parent === $dir) {
            break;
        }
        $dir = $parent;
    }
    fwrite(STDERR, "Could not locate project root (vendor/autoload.php + bootstrap/app.php)\n");
    exit(1);
})();

require $root.'/vendor/autoload.php';

$app = require $root.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$source = $argv[1] ?? '';
$dest = $argv[2] ?? '';
$preset = $argv[3] ?? 'free';
$maxWidth = (int) ($argv[4] ?? 1600);
$quality = (int) ($argv[5] ?? 80);

try {
    if (! is_file($source) || $dest === '') {
        throw new InvalidArgumentException('Source file or destination path is missing.');
    }

    $ratios = [
        'cover' => 16 / 9,
        'standard' => 4 / 3,
        'square' => 1.0,
        'free' => null,
    ];

    if (! array_key_exists($preset, $ratios)) {
        throw new InvalidArgumentException("Unknown preset: {$preset}");
    }

    $processor = new ImageProcessor;
    $mime = $processor->detectMime($source);
    $dimensions = $processor->dimensions($source);
    $width = (int) $dimensions['width'];
    $height = (int) $dimensions['height'];

    $crop = null;
    $ratio = $ratios[$preset];

    if ($ratio !== null && $width > 0 && $height > 0) {
        if (($width / $height) > $ratio) {
            $cropWidth = max(1, (int) round($height * $ratio));
            $crop = [
                'x' => max(0, (int) floor(($width - $cropWidth) / 2)),
                'y' => 0,
                'width' => $cropWidth,
                'height' => $height,
            ];
        } else {
            $cropHeight = max(1, (int) round($width / $ratio));
            $crop = [
                'x' => 0,
                'y' => max(0, (int) floor(($height - $cropHeight) / 2)),
                'width' => $width,
                'height' => $cropHeight,
            ];
        }
    }

    $processor->process($source, $dest, $mime, [
        'crop' => $crop,
        'maxWidth' => $maxWidth,
        'quality' => $quality,
        'asWebp' => true,
    ]);

    $finalSize = getimagesize($dest);

    echo json_encode([
        'ok' => true,
        'dest' => $dest,
        'width' => $finalSize ? (int) $finalSize[0] : null,
        'height' => $finalSize ? (int) $finalSize[1] : null,
        'size_bytes' => is_file($dest) ? filesize($dest) : 0,
    ], JSON_UNESCAPED_SLASHES), PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR, 'prepare-image error: '.$e->getMessage()."\n");
    exit(1);
}
