<?php

namespace App\Filament\Resources\PropertyResource\Pages;

use App\Filament\Resources\PropertyResource;
use Filament\Resources\Pages\CreateRecord;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class CreateProperty extends CreateRecord
{
    protected static string $resource = PropertyResource::class;

    protected mixed $pendingCover = null;

    /**
     * @var array<int, mixed>
     */
    protected array $pendingGallery = [];

    public function mount(): void
    {
        parent::mount();

        $publisherType = request()->query('publisher_type');
        $publisherId = request()->query('publisher_id');

        if (filled($publisherType) && filled($publisherId)) {
            $this->form->fill([
                'publisher_type' => $publisherType,
                'publisher_id' => $publisherId,
                'currency' => 'EGP',
            ]);
        }
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->pendingCover = $data['cover'] ?? null;
        $this->pendingGallery = is_array($data['gallery'] ?? null) ? $data['gallery'] : [];

        unset($data['cover'], $data['gallery']);

        return $data;
    }

    protected function afterCreate(): void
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
