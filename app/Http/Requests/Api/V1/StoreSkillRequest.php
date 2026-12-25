<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Skill;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class StoreSkillRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name_en' => [
                'required',
                'string',
                'max:100',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (is_string($value) && Skill::whereRaw('LOWER(name_en) = ?', [mb_strtolower($value)])->exists()) {
                        $fail('A skill with this English name already exists.');
                    }
                },
            ],
            'name_es' => ['nullable', 'string', 'max:100'],
            'level' => ['sometimes', 'integer', 'min:1', 'max:5'],
            'group' => ['nullable', 'string', 'max:50'],
            'icon' => ['nullable', 'string', 'max:50'],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:10000'],
            'is_visible' => ['sometimes', 'boolean'],
        ];
    }
}
