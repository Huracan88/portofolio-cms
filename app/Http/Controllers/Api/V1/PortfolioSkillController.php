<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreSkillRequest;
use App\Http\Resources\Api\V1\SkillResource;
use App\Models\Skill;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PortfolioSkillController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $skills = Skill::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return SkillResource::collection($skills);
    }

    public function store(StoreSkillRequest $request): JsonResponse
    {
        $data = $request->validated();

        $skill = Skill::create([
            'name_en' => $data['name_en'],
            'name_es' => $data['name_es'] ?? $data['name_en'],
            'level' => $data['level'] ?? 3,
            'group' => $data['group'] ?? 'tools',
            'icon' => $data['icon'] ?? null,
            'sort_order' => $data['sort_order'] ?? ((int) Skill::max('sort_order') + 1),
            'is_visible' => $data['is_visible'] ?? false,
        ]);

        return (new SkillResource($skill))->response()->setStatusCode(201);
    }
}
