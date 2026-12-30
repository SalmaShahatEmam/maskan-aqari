<?php

namespace App\Filament\Resources\BrokerResource\Pages;

use App\Enum\ProviderApprovalStatusEnum;
use App\Filament\Resources\BrokerResource;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

class ViewBroker extends ViewRecord
{
    protected static string $resource = BrokerResource::class;

    public function getTitle(): string
    {
        return (string) ($this->record->name ?: parent::getTitle());
    }

    public function getSubheading(): ?string
    {
        $isAr = app()->getLocale() === 'ar';

        return $isAr
            ? 'ملف الوسيط العقاري الكامل — البيانات، المستندات، والعقارات التابعة'
            : 'Full broker profile — details, documents, and properties';
    }

    protected function getHeaderActions(): array
    {
        $isAr = app()->getLocale() === 'ar';

        return [
            Actions\Action::make('approve')
                ->label($isAr ? 'موافقة على الوسيط' : 'Approve Broker')
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->visible(fn (): bool => $this->record->approval_status !== ProviderApprovalStatusEnum::ACCEPTED)
                ->action(function () use ($isAr): void {
                    $this->record->update(['approval_status' => ProviderApprovalStatusEnum::ACCEPTED]);
                    $this->refreshFormData(['approval_status']);

                    Notification::make()
                        ->title($isAr ? 'تمت الموافقة على الوسيط بنجاح' : 'Broker approved successfully')
                        ->success()
                        ->send();
                }),

            Actions\Action::make('reject')
                ->label($isAr ? 'رفض الوسيط' : 'Reject Broker')
                ->icon('heroicon-o-x-circle')
                ->color('danger')
                ->requiresConfirmation()
                ->visible(fn (): bool => $this->record->approval_status !== ProviderApprovalStatusEnum::REJECTED)
                ->action(function () use ($isAr): void {
                    $this->record->update(['approval_status' => ProviderApprovalStatusEnum::REJECTED]);
                    $this->refreshFormData(['approval_status']);

                    Notification::make()
                        ->title($isAr ? 'تم رفض الوسيط' : 'Broker rejected')
                        ->danger()
                        ->send();
                }),

            Actions\EditAction::make()
                ->label($isAr ? 'تعديل البيانات' : 'Edit'),
        ];
    }
}
