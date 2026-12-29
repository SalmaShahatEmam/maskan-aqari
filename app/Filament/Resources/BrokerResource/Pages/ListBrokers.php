<?php

namespace App\Filament\Resources\BrokerResource\Pages;

use App\Enum\ProviderApprovalStatusEnum;
use App\Filament\Resources\BrokerResource;
use App\Models\Broker;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListBrokers extends ListRecords
{
    protected static string $resource = BrokerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        $isAr = app()->getLocale() === 'ar';

        $counts = Broker::query()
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
            'accepted' => Tab::make($isAr ? 'مقبول' : 'Accepted')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('approval_status', ProviderApprovalStatusEnum::ACCEPTED))
                ->badge($accepted)
                ->badgeColor($accepted > 0 ? 'success' : 'gray'),
            'rejected' => Tab::make($isAr ? 'مرفوض' : 'Rejected')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('approval_status', ProviderApprovalStatusEnum::REJECTED))
                ->badge($rejected)
                ->badgeColor($rejected > 0 ? 'danger' : 'gray'),
        ];
    }
}
