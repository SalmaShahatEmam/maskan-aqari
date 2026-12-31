<?php

namespace App\Filament\Resources\EmployeePhoneChangeRequestResource\Pages;

use App\Filament\Resources\EmployeePhoneChangeRequestResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListEmployeePhoneChangeRequests extends ListRecords
{
    protected static string $resource = EmployeePhoneChangeRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
