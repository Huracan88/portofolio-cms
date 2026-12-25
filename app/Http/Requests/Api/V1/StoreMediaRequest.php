<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class StoreMediaRequest extends FormRequest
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
        $maxKb = (int) config('media.max_upload_kb', 5120);

        return [
            'file' => ['required', 'file', 'mimetypes:image/jpeg,image/png,image/webp,image/gif,image/avif', 'max:'.$maxKb],
            'alt_es' => ['nullable', 'string', 'max:255'],
            'alt_en' => ['nullable', 'string', 'max:255'],
            'collection' => ['nullable', 'string', 'max:50'],
            'preset' => ['nullable', 'string', 'in:cover,standard,square,free'],
            'max_width' => ['nullable', 'integer', 'min:100', 'max:5000'],
            'quality' => ['nullable', 'integer', 'min:1', 'max:100'],
            'convert_webp' => ['sometimes', 'boolean'],
        ];
    }
}
