<?php

namespace App\Filament\Resources\FaqFeedbackResource\Pages;

use App\Filament\Resources\FaqFeedbackResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListFaqFeedback extends ListRecords
{
    protected static string $resource = FaqFeedbackResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
