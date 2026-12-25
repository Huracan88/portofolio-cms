<?php

namespace App\Services\Portfolio;

use App\Exceptions\InvalidImageException;
use App\Models\Media;
use App\Services\MediaService;
use Illuminate\Http\UploadedFile;

class ProjectMediaService
{
    public function __construct(private readonly MediaService $mediaService) {}

    /**
     * @param  array<string, mixed>  $options
     */
    public function upload(UploadedFile $file, array $options): Media
    {
        $collection = filled($options['collection'] ?? null)
            ? (string) $options['collection']
            : (string) config('portfolio.default_collection', 'projects');

        $media = $this->mediaService->store($file, null, $collection);

        try {
            if ($media->is_processable) {
                $preset = (string) ($options['preset'] ?? 'free');
                $ratio = config('media.presets.'.$preset.'.ratio');
                $crop = is_numeric($ratio)
                    ? $this->centerCrop((int) $media->width, (int) $media->height, (float) $ratio)
                    : null;

                $maxWidth = (int) ($options['max_width'] ?? config('portfolio.default_max_width', 1600));
                $quality = (int) ($options['quality'] ?? config('media.webp_quality', 80));
                $asWebp = array_key_exists('convert_webp', $options)
                    ? (bool) $options['convert_webp']
                    : true;

                $this->mediaService->process($media, [
                    'overwrite' => false,
                    'crop' => $crop,
                    'maxWidth' => $maxWidth,
                    'quality' => $quality,
                    'asWebp' => $asWebp,
                ]);
            }

            $media->update([
                'alt_es' => $options['alt_es'] ?? null,
                'alt_en' => $options['alt_en'] ?? null,
            ]);

            return $media->refresh();
        } catch (\Throwable $exception) {
            $media->forceDelete();

            if ($exception instanceof InvalidImageException) {
                throw $exception;
            }

            throw new InvalidImageException('Image processing failed: '.$exception->getMessage(), 0, $exception);
        }
    }

    /**
     * @return array{x: int, y: int, width: int, height: int}
     */
    private function centerCrop(int $width, int $height, float $ratio): array
    {
        if ($width <= 0 || $height <= 0 || $ratio <= 0) {
            return ['x' => 0, 'y' => 0, 'width' => max(1, $width), 'height' => max(1, $height)];
        }

        if (($width / $height) > $ratio) {
            $cropWidth = max(1, (int) round($height * $ratio));

            return [
                'x' => max(0, (int) floor(($width - $cropWidth) / 2)),
                'y' => 0,
                'width' => $cropWidth,
                'height' => $height,
            ];
        }

        $cropHeight = max(1, (int) round($width / $ratio));

        return [
            'x' => 0,
            'y' => max(0, (int) floor(($height - $cropHeight) / 2)),
            'width' => $width,
            'height' => $cropHeight,
        ];
    }
}
