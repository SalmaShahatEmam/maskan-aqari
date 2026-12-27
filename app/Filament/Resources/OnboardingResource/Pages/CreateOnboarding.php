<?php

namespace App\Filament\Resources\OnboardingResource\Pages;

use App\Filament\Resources\OnboardingResource;
use Filament\Resources\Pages\CreateRecord;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class CreateOnboarding extends CreateRecord
{
    protected static string $resource = OnboardingResource::class;

    protected mixed $pendingImage = null;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->pendingImage = $data['image'] ?? null;
        unset($data['image']);

        return $data;
    }

    protected function afterCreate(): void
    {
        $file = is_array($this->pendingImage) ? reset($this->pendingImage) : $this->pendingImage;

        if ($file instanceof TemporaryUploadedFile) {
            $this->record
                ->addMedia($file->getRealPath())
                ->usingFileName($file->getClientOriginalName())
                ->toMediaCollection('image');
        }
    }
}
