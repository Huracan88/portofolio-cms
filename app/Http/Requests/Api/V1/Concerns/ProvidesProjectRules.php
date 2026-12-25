<?php

namespace App\Http\Requests\Api\V1\Concerns;

use App\Models\Project;
use Illuminate\Validation\Rule;

trait ProvidesProjectRules
{
    /**
     * @return array<string, array<int, mixed>>
     */
    protected function projectRules(bool $creating, ?Project $project = null): array
    {
        $maxGallery = (int) config('portfolio.max_gallery_images', 12);

        $slugRule = Rule::unique('projects', 'slug');
        if (! $creating && $project instanceof Project) {
            $slugRule->ignore($project);
        }

        $slugRules = ['sometimes', 'string', 'alpha_dash', 'max:250', $slugRule];

        $titleEnRules = $creating
            ? ['required', 'string', 'max:200']
            : ['sometimes', 'string', 'max:200'];

        $titleEsRules = $creating
            ? ['nullable', 'string', 'max:200']
            : ['sometimes', 'nullable', 'string', 'max:200'];

        return [
            'title_en' => $titleEnRules,
            'title_es' => $titleEsRules,
            'slug' => $slugRules,
            'excerpt_es' => ['nullable', 'string', 'max:500'],
            'excerpt_en' => ['nullable', 'string', 'max:500'],
            'description_es' => ['nullable', 'string', 'max:50000'],
            'description_en' => ['nullable', 'string', 'max:50000'],
            'cover_media_id' => ['nullable', 'integer', Rule::exists('media', 'id')->whereNull('deleted_at')],
            'image_url' => ['nullable', 'string', 'max:500'],
            'project_url' => ['nullable', 'url', 'max:500'],
            'repo_url' => ['nullable', 'url', 'max:500'],
            'sector' => ['nullable', 'string', 'max:50'],
            'is_featured' => ['sometimes', 'boolean'],
            'is_visible' => ['sometimes', 'boolean'],
            'published_at' => ['nullable', 'date'],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:100000'],
            'skills' => ['sometimes', 'array'],
            'skills.*' => ['string', 'max:100'],
            'skill_ids' => ['sometimes', 'array'],
            'skill_ids.*' => ['integer', 'distinct', Rule::exists('skills', 'id')],
            'gallery' => ['sometimes', 'array', 'max:'.$maxGallery],
            'gallery.*.media_id' => ['required', 'integer', 'distinct', Rule::exists('media', 'id')->whereNull('deleted_at')],
            'gallery.*.caption_es' => ['nullable', 'string', 'max:255'],
            'gallery.*.caption_en' => ['nullable', 'string', 'max:255'],
            'gallery.*.alt_es' => ['nullable', 'string', 'max:255'],
            'gallery.*.alt_en' => ['nullable', 'string', 'max:255'],
        ];
    }
}
