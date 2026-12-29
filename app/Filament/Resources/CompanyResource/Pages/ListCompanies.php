<?php

namespace App\Filament\Resources\CompanyResource\Pages;

use App\Enum\ProviderApprovalStatusEnum;
use App\Filament\Resources\CompanyResource;
use App\Models\Company;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListCompanies extends ListRecords
{
    protected static string $resource = CompanyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        $isAr = app()->getLocale() === 'ar';

        $counts = Company::query()
            ->selectRaw('approval_status, COUNT(*) as total')
            ->groupBy('approval_status')
            ->pluck('total', 'approval_status');

        $total = (int) $counts->sum();
        $review = (int) ($counts[ProviderApprovalStatusEnum::REVIEW] ?? 0);
        $accepted = (int) ($counts[ProviderApprovalStatusEnum::ACCEPTED] ?? 0);
        $rejected = (int) ($counts[ProviderApprovalStatusEnum::REJECTED] ?? 0);

        return [
            'all' => Tab::make($isAr ? 'الكل' : 'All')
                ->badge($total)
                ->badgeColor('gray'),
            'review' => Tab::make($isAr ? 'قيد المراجعة' : 'Under Review')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('approval_status', ProviderApprovalStatusEnum::REVIEW))
                ->badge($review)
                ->badgeColor($review > 0 ? 'warning' : 'gray'),
            'accepted' => Tab::make($isAr ? 'مقبولة' : 'Accepted')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('approval_status', ProviderApprovalStatusEnum::ACCEPTED))
                ->badge($accepted)
                ->badgeColor($accepted > 0 ? 'success' : 'gray'),
            'rejected' => Tab::make($isAr ? 'مرفوضة' : 'Rejected')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('approval_status', ProviderApprovalStatusEnum::REJECTED))
                ->badge($rejected)
                ->badgeColor($rejected > 0 ? 'danger' : 'gray'),
        ];
    }
}
