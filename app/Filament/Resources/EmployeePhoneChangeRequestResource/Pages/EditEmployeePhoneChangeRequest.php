<?php

namespace App\Filament\Resources\EmployeePhoneChangeRequestResource\Pages;

use App\Filament\Resources\EmployeePhoneChangeRequestResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditEmployeePhoneChangeRequest extends EditRecord
{
    protected static string $resource = EmployeePhoneChangeRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
