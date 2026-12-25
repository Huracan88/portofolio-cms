<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Project;
use App\Models\ProjectGalleryImage;
use App\Models\Skill;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Project
 */
class ProjectResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'title_es' => $this->title_es,
            'title_en' => $this->title_en,
            'excerpt_es' => $this->excerpt_es,
            'excerpt_en' => $this->excerpt_en,
            'description_es' => $this->description_es,
            'description_en' => $this->description_en,
            'image_url' => $this->image_url,
            'project_url' => $this->project_url,
            'repo_url' => $this->repo_url,
            'sector' => $this->sector,
            'is_featured' => $this->is_featured,
            'is_visible' => $this->is_visible,
            'published_at' => $this->published_at?->toISOString(),
            'sort_order' => $this->sort_order,
            'skills' => $this->whenLoaded('skills', fn (): array => $this->skills
                ->map(fn (Skill $skill): array => [
                    'id' => $skill->id,
                    'name_en' => $skill->name_en,
                    'name_es' => $skill->name_es,
                ])
                ->values()
                ->all()),
            'gallery' => $this->whenLoaded('galleryImages', fn (): array => $this->galleryImages
                ->map(fn (ProjectGalleryImage $image): array => [
                    'id' => $image->id,
                    'media_id' => $image->media_id,
                    'caption_es' => $image->caption_es,
                    'caption_en' => $image->caption_en,
                    'sort_order' => $image->sort_order,
                    'relative_url' => $image->media?->relative_url,
                    'url' => $image->media?->url,
                    'alt_es' => $image->media?->alt_es,
                    'alt_en' => $image->media?->alt_en,
                ])
                ->values()
                ->all()),
            'urls' => [
                'public' => url('/projects/'.$this->slug),
                'admin' => url('/admin/projects/'.$this->id.'/edit'),
                'image' => $this->image_url !== null && $this->image_url !== '' ? asset($this->image_url) : null,
            ],
        ];
    }
}
