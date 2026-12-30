<?php

namespace App\Filament\Resources\PropertyResource\Pages;

use App\Filament\Resources\PropertyResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class EditProperty extends EditRecord
{
    protected static string $resource = PropertyResource::class;

    protected mixed $pendingCover = null;

    /**
     * @var array<int, mixed>
     */
    protected array $pendingGallery = [];

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
            Actions\RestoreAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->pendingCover = $data['cover'] ?? null;
        $this->pendingGallery = is_array($data['gallery'] ?? null) ? $data['gallery'] : [];

        unset($data['cover'], $data['gallery']);

        return $data;
    }

    protected function afterSave(): void
    {
        $cover = is_array($this->pendingCover) ? reset($this->pendingCover) : $this->pendingCover;

        if ($cover instanceof TemporaryUploadedFile) {
            $this->record
                ->addMedia($cover->getRealPath())
                ->usingFileName($cover->getClientOriginalName())
                ->toMediaCollection('cover');
        }

        foreach ($this->pendingGallery as $file) {
            if ($file instanceof TemporaryUploadedFile) {
                $this->record
                    ->addMedia($file->getRealPath())
                    ->usingFileName($file->getClientOriginalName())
                    ->toMediaCollection('gallery');
            }
        }
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->record]);
    }
}
