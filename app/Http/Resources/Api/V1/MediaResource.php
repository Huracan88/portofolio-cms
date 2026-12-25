<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Media;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Media
 */
class MediaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'original_name' => $this->original_name,
            'disk' => $this->disk,
            'path' => $this->path,
            'relative_url' => $this->relative_url,
            'url' => $this->url,
            'mime_type' => $this->mime_type,
            'extension' => $this->extension,
            'width' => $this->width,
            'height' => $this->height,
            'size' => $this->size,
            'alt_es' => $this->alt_es,
            'alt_en' => $this->alt_en,
            'collection' => $this->collection,
        ];
    }
}
