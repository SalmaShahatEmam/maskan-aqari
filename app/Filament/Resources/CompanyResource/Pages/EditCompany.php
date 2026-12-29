<?php

namespace App\Filament\Resources\CompanyResource\Pages;

use App\Filament\Resources\CompanyResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class EditCompany extends EditRecord
{
    protected static string $resource = CompanyResource::class;

    /**
     * @var array<string, mixed>
     */
    protected array $pendingMedia = [];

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
        foreach (CompanyResource::MEDIA_COLLECTIONS as $collection) {
            if (array_key_exists($collection, $data)) {
                $this->pendingMedia[$collection] = $data[$collection];
                unset($data[$collection]);
            }
        }

        return $data;
    }

    protected function afterSave(): void
    {
        foreach ($this->pendingMedia as $collection => $value) {
            $file = is_array($value) ? reset($value) : $value;

            if ($file instanceof TemporaryUploadedFile) {
                $this->record
                    ->addMedia($file->getRealPath())
                    ->usingFileName($file->getClientOriginalName())
                    ->toMediaCollection($collection);
            }
        }
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->record]);
    }
}
