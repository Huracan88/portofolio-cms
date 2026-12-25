<?php

namespace App\Services\Portfolio;

use App\Models\Media;
use App\Models\Project;
use App\Models\Skill;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PortfolioProjectService
{
    /**
     * @var array<int, string>
     */
    private const COLUMNS = [
        'title_en', 'title_es', 'slug', 'excerpt_es', 'excerpt_en',
        'description_es', 'description_en', 'image_url', 'project_url',
        'repo_url', 'sector', 'is_featured', 'is_visible', 'published_at', 'sort_order',
    ];

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Project
    {
        return DB::transaction(function () use ($data): Project {
            $attributes = Arr::only($data, self::COLUMNS);

            $attributes['title_es'] = filled($attributes['title_es'] ?? null)
                ? $attributes['title_es']
                : $attributes['title_en'];

            if (blank($attributes['slug'] ?? null)) {
                $attributes['slug'] = $this->generateUniqueSlug((string) $attributes['title_en']);
            }

            $attributes['is_featured'] = $attributes['is_featured'] ?? false;
            $attributes['is_visible'] = $attributes['is_visible'] ?? false;
            $attributes['sort_order'] = $attributes['sort_order'] ?? ((int) Project::max('sort_order') + 1);

            $this->normalizeText($attributes);
            $this->applyCover($attributes, $data);

            if ($attributes['is_visible'] && blank($attributes['published_at'] ?? null)) {
                $attributes['published_at'] = now();
            }

            $project = Project::create($attributes);

            if (array_key_exists('skills', $data) || array_key_exists('skill_ids', $data)) {
                $this->syncSkills($project, $data['skills'] ?? [], $data['skill_ids'] ?? []);
            }

            if (array_key_exists('gallery', $data)) {
                $this->syncGallery($project, $data['gallery']);
            }

            return $project->fresh(['skills', 'galleryImages.media']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Project $project, array $data): Project
    {
        return DB::transaction(function () use ($project, $data): Project {
            $attributes = Arr::only($data, self::COLUMNS);

            if (array_key_exists('title_es', $attributes) && blank($attributes['title_es'])) {
                $attributes['title_es'] = $attributes['title_en'] ?? $project->title_en;
            }

            $this->normalizeText($attributes);
            $this->applyCover($attributes, $data);

            $willBeVisible = $attributes['is_visible'] ?? $project->is_visible;
            if ($willBeVisible && blank($attributes['published_at'] ?? null) && blank($project->published_at)) {
                $attributes['published_at'] = now();
            }

            if ($attributes !== []) {
                $project->update($attributes);
            }

            if (array_key_exists('skills', $data) || array_key_exists('skill_ids', $data)) {
                $this->syncSkills($project, $data['skills'] ?? [], $data['skill_ids'] ?? []);
            }

            if (array_key_exists('gallery', $data)) {
                $this->syncGallery($project, $data['gallery']);
            }

            return $project->fresh(['skills', 'galleryImages.media']);
        });
    }

    private function generateUniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'project';
        $slug = $base;
        $suffix = 2;

        while (Project::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function normalizeText(array &$attributes): void
    {
        foreach (['description_es', 'description_en'] as $field) {
            if (isset($attributes[$field]) && is_string($attributes[$field])) {
                $attributes[$field] = str_replace(["\r\n", "\r"], "\n", $attributes[$field]);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<string, mixed>  $data
     */
    private function applyCover(array &$attributes, array $data): void
    {
        if (array_key_exists('cover_media_id', $data)) {
            if ($data['cover_media_id'] === null) {
                $attributes['image_url'] = null;

                return;
            }

            $media = Media::findOrFail((int) $data['cover_media_id']);
            $attributes['image_url'] = $media->relative_url;
        }
    }

    /**
     * @param  array<int, mixed>  $names
     * @param  array<int, int|string>  $skillIds
     */
    private function syncSkills(Project $project, array $names, array $skillIds): void
    {
        $ids = array_map('intval', $skillIds);

        foreach ($names as $rawName) {
            if (! is_string($rawName)) {
                continue;
            }

            $name = trim($rawName);
            if ($name === '') {
                continue;
            }

            $lower = mb_strtolower($name);
            $skill = Skill::whereRaw('LOWER(name_en) = ?', [$lower])->first()
                ?? Skill::whereRaw('LOWER(name_es) = ?', [$lower])->first();

            if (! $skill) {
                $skill = Skill::create([
                    'name_en' => $name,
                    'name_es' => $name,
                    'level' => 3,
                    'is_visible' => false,
                    'group' => 'tools',
                    'icon' => null,
                    'sort_order' => (int) Skill::max('sort_order') + 1,
                ]);
            }

            $ids[] = $skill->id;
        }

        $project->skills()->sync(array_values(array_unique($ids)));
    }

    /**
     * @param  array<int, array<string, mixed>>  $gallery
     */
    private function syncGallery(Project $project, array $gallery): void
    {
        $project->galleryImages()->delete();

        foreach (array_values($gallery) as $index => $item) {
            $mediaId = (int) $item['media_id'];

            $altAttributes = array_filter([
                'alt_es' => $item['alt_es'] ?? null,
                'alt_en' => $item['alt_en'] ?? null,
            ], fn (?string $value): bool => $value !== null && $value !== '');

            if ($altAttributes !== []) {
                Media::whereKey($mediaId)->update($altAttributes);
            }

            $project->galleryImages()->create([
                'media_id' => $mediaId,
                'caption_es' => $item['caption_es'] ?? null,
                'caption_en' => $item['caption_en'] ?? null,
                'sort_order' => $index + 1,
            ]);
        }

        $project->unsetRelation('galleryImages');
    }
}
