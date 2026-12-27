<?php

namespace App\Filament\Resources\OnboardingResource\Pages;

use App\Filament\Resources\OnboardingResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class EditOnboarding extends EditRecord
{
    protected static string $resource = OnboardingResource::class;

    protected mixed $pendingImage = null;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->pendingImage = $data['image'] ?? null;
        unset($data['image']);

        return $data;
    }

    protected function afterSave(): void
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
