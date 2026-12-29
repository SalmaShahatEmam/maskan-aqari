<?php

namespace App\Filament\Resources\CompanyResource\Pages;

use App\Enum\ProviderApprovalStatusEnum;
use App\Filament\Resources\CompanyResource;
use App\Filament\Resources\PropertyResource;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

class ViewCompany extends ViewRecord
{
    protected static string $resource = CompanyResource::class;

    public function getTitle(): string
    {
        return (string) ($this->record->name ?: parent::getTitle());
    }

    public function getSubheading(): ?string
    {
        $isAr = app()->getLocale() === 'ar';

        return $isAr
            ? 'ملف الشركة الكامل — البيانات، المستندات، الموظفون، والعقارات التابعة'
            : 'Full company profile — details, documents, employees, and properties';
    }

    protected function getHeaderActions(): array
    {
        $isAr = app()->getLocale() === 'ar';
        $propertiesCount = $this->record->publishedProperties()->count();

        return [
            Actions\Action::make('viewProperties')
                ->label($isAr
                    ? "عرض عقارات الشركة ({$propertiesCount})"
                    : "View Company Properties ({$propertiesCount})")
                ->icon('heroicon-o-building-office')
                ->color('info')
                ->url(fn (): string => PropertyResource::getUrl('index', [
                    'tableFilters' => [
                        'company' => ['value' => $this->record->getKey()],
                    ],
                ])),

            Actions\Action::make('approve')
                ->label($isAr ? 'موافقة على الشركة' : 'Approve Company')
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->visible(fn (): bool => $this->record->approval_status !== ProviderApprovalStatusEnum::ACCEPTED)
                ->action(function () use ($isAr): void {
                    $this->record->update(['approval_status' => ProviderApprovalStatusEnum::ACCEPTED]);
                    $this->refreshFormData(['approval_status']);

                    Notification::make()
                        ->title($isAr ? 'تمت الموافقة على الشركة بنجاح' : 'Company approved successfully')
                        ->success()
                        ->send();
                }),

            Actions\Action::make('reject')
                ->label($isAr ? 'رفض الشركة' : 'Reject Company')
                ->icon('heroicon-o-x-circle')
                ->color('danger')
                ->requiresConfirmation()
                ->visible(fn (): bool => $this->record->approval_status !== ProviderApprovalStatusEnum::REJECTED)
                ->action(function () use ($isAr): void {
                    $this->record->update(['approval_status' => ProviderApprovalStatusEnum::REJECTED]);
                    $this->refreshFormData(['approval_status']);

                    Notification::make()
                        ->title($isAr ? 'تم رفض الشركة' : 'Company rejected')
                        ->danger()
                        ->send();
                }),

            Actions\EditAction::make()
                ->label($isAr ? 'تعديل البيانات' : 'Edit'),
        ];
    }
}
