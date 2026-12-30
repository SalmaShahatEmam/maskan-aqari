<?php

namespace App\Filament\Resources\OwnerResource\Pages;

use App\Enum\ProviderApprovalStatusEnum;
use App\Filament\Resources\OwnerResource;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

class ViewOwner extends ViewRecord
{
    protected static string $resource = OwnerResource::class;

    public function getTitle(): string
    {
        return (string) ($this->record->name ?: parent::getTitle());
    }

    public function getSubheading(): ?string
    {
        $isAr = app()->getLocale() === 'ar';

        return $isAr
            ? 'ملف المالك الكامل — البيانات، الهوية، والعقارات التابعة'
            : 'Full owner profile — details, identity, and listed properties';
    }

    protected function getHeaderActions(): array
    {
        $isAr = app()->getLocale() === 'ar';

        return [
            Actions\Action::make('approve')
                ->label($isAr ? 'موافقة على المالك' : 'Approve Owner')
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->visible(fn (): bool => $this->record->approval_status !== ProviderApprovalStatusEnum::ACCEPTED)
                ->action(function () use ($isAr): void {
                    $this->record->update(['approval_status' => ProviderApprovalStatusEnum::ACCEPTED]);
                    $this->refreshFormData(['approval_status']);

                    Notification::make()
                        ->title($isAr ? 'تمت الموافقة على المالك بنجاح' : 'Owner approved successfully')
                        ->success()
                        ->send();
                }),

            Actions\Action::make('reject')
                ->label($isAr ? 'رفض المالك' : 'Reject Owner')
                ->icon('heroicon-o-x-circle')
                ->color('danger')
                ->requiresConfirmation()
                ->visible(fn (): bool => $this->record->approval_status !== ProviderApprovalStatusEnum::REJECTED)
                ->action(function () use ($isAr): void {
                    $this->record->update(['approval_status' => ProviderApprovalStatusEnum::REJECTED]);
                    $this->refreshFormData(['approval_status']);

                    Notification::make()
                        ->title($isAr ? 'تم رفض المالك' : 'Owner rejected')
                        ->danger()
                        ->send();
                }),

            Actions\EditAction::make()
                ->label($isAr ? 'تعديل البيانات' : 'Edit'),
        ];
    }
}
