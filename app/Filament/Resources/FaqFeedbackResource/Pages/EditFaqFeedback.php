<?php

namespace App\Filament\Resources\FaqFeedbackResource\Pages;

use App\Filament\Resources\FaqFeedbackResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditFaqFeedback extends EditRecord
{
    protected static string $resource = FaqFeedbackResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
