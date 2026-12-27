<?php

namespace App\Filament\Resources\PrivacyPolicySectionResource\Pages;

use App\Filament\Resources\PrivacyPolicySectionResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePrivacyPolicySection extends CreateRecord
{
    protected static string $resource = PrivacyPolicySectionResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
