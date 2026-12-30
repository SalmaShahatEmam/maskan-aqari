<?php

namespace App\Filament\Resources\PropertyResource\Pages;

use App\Filament\Resources\PropertyResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewProperty extends ViewRecord
{
    protected static string $resource = PropertyResource::class;

    public function getTitle(): string
    {
        return (string) ($this->record->title ?: parent::getTitle());
    }

    public function getSubheading(): ?string
    {
        $isAr = app()->getLocale() === 'ar';

        return $isAr
            ? 'تفاصيل العقار الكاملة — الصور، الموقع، المواصفات، والأسعار'
            : 'Full property profile — gallery, location, specs, and pricing';
    }

    protected function getHeaderActions(): array
    {
        $isAr = app()->getLocale() === 'ar';

        return [
            Actions\EditAction::make()
                ->label($isAr ? 'تعديل العقار' : 'Edit Property'),
            Actions\DeleteAction::make(),
            Actions\RestoreAction::make(),
        ];
    }
}
