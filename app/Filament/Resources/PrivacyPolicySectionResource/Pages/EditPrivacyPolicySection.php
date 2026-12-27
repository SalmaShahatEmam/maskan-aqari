<?php

namespace App\Filament\Resources\PrivacyPolicySectionResource\Pages;

use App\Filament\Resources\PrivacyPolicySectionResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditPrivacyPolicySection extends EditRecord
{
    protected static string $resource = PrivacyPolicySectionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
