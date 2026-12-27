<?php

namespace App\Filament\Resources\ProjectResource\Pages;

use App\Filament\Concerns\InteractsWithAiTranslation;
use App\Filament\Concerns\InteractsWithGalleryPicker;
use App\Filament\Resources\ProjectResource;
use App\Services\Portfolio\ProjectDescriptionHtml;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Livewire\Attributes\On;

class EditProject extends EditRecord
{
    use InteractsWithAiTranslation;
    use InteractsWithGalleryPicker;

    protected static string $resource = ProjectResource::class;

    /**
     * @return array<int, string>
     */
    public function translatableFields(): array
    {
        return ['title', 'excerpt', 'description'];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data = parent::mutateFormDataBeforeFill($data);

        foreach (['description_es', 'description_en'] as $field) {
            if (isset($data[$field]) && is_string($data[$field]) && $data[$field] !== '') {
                $data[$field] = ProjectDescriptionHtml::toHtml($data[$field]);
            }
        }

        return $data;
    }

    protected function getHeaderActions(): array
    {
        return [Actions\DeleteAction::make()];
    }

    #[On('media-selected')]
    public function setProjectImage(string $url): void
    {
        $this->data['image_url'] = $url;
        $this->unmountAction();
    }
}
