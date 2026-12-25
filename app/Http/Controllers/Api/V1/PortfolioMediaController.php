<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\InvalidImageException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreMediaRequest;
use App\Http\Requests\Api\V1\UpdateMediaRequest;
use App\Http\Resources\Api\V1\MediaResource;
use App\Models\Media;
use App\Models\Project;
use App\Models\ProjectGalleryImage;
use App\Services\Portfolio\ProjectMediaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

class PortfolioMediaController extends Controller
{
    public function __construct(private readonly ProjectMediaService $service) {}

    public function store(StoreMediaRequest $request): JsonResponse
    {
        $file = $request->file('file');
        if (! $file instanceof UploadedFile) {
            throw ValidationException::withMessages([
                'file' => ['An image file is required.'],
            ]);
        }

        try {
            $media = $this->service->upload($file, Arr::except($request->validated(), ['file']));
        } catch (InvalidImageException $exception) {
            throw ValidationException::withMessages([
                'file' => [$exception->getMessage()],
            ]);
        }

        return (new MediaResource($media))->response()->setStatusCode(201);
    }

    public function update(UpdateMediaRequest $request, Media $media): MediaResource
    {
        $media->update($request->validated());

        return new MediaResource($media->refresh());
    }

    public function destroy(Media $media): JsonResponse
    {
        $usedInGallery = ProjectGalleryImage::where('media_id', $media->id)->exists();
        $usedAsCover = Project::where('image_url', $media->relative_url)
            ->orWhere('image_url', 'like', '%/'.$media->path)
            ->exists();

        if ($usedInGallery || $usedAsCover) {
            return response()->json([
                'message' => 'Media is used by a project cover or gallery. Update those projects first.',
            ], 409);
        }

        $media->forceDelete();

        return response()->json(['message' => 'Media deleted.']);
    }
}
