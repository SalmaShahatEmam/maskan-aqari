<?php

namespace App\Filament\Resources\PrivacyPolicySectionResource\Pages;

use App\Filament\Resources\PrivacyPolicySectionResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListPrivacyPolicySections extends ListRecords
{
    protected static string $resource = PrivacyPolicySectionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
