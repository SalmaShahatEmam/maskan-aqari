<?php

namespace App\Filament\Widgets;

use App\Enum\ProviderApprovalStatusEnum;
use App\Filament\Resources\BrokerResource;
use App\Filament\Resources\CompanyResource;
use App\Filament\Resources\OwnerResource;
use App\Models\Broker;
use App\Models\Company;
use App\Models\Owner;
use Filament\Widgets\Widget;
use Illuminate\Support\Collection;

class PendingApprovalsWidget extends Widget
{
    protected static string $view = 'filament.widgets.pending-approvals';

    protected static ?int $sort = 5;

    protected int | string | array $columnSpan = 'full';

    protected function getViewData(): array
    {
        $isAr = app()->getLocale() === 'ar';

        $companies = Company::query()
            ->where('approval_status', ProviderApprovalStatusEnum::REVIEW)
            ->latest('id')
            ->limit(5)
            ->get()
            ->map(fn (Company $c): array => [
                'type' => $isAr ? 'شركة' : 'Company',
                'type_color' => 'info',
                'name' => $c->name,
                'mobile' => trim(($c->country_code ? $c->country_code . ' ' : '') . $c->mobile),
                'created_at' => $c->created_at?->diffForHumans() ?? '—',
                'created_timestamp' => $c->created_at?->timestamp ?? 0,
                'url' => CompanyResource::getUrl('view', ['record' => $c]),
            ]);

        $brokers = Broker::query()
            ->where('approval_status', ProviderApprovalStatusEnum::REVIEW)
            ->latest('id')
            ->limit(5)
            ->get()
            ->map(fn (Broker $b): array => [
                'type' => $isAr ? 'وسيط' : 'Broker',
                'type_color' => 'primary',
                'name' => $b->name,
                'mobile' => trim(($b->country_code ? $b->country_code . ' ' : '') . $b->mobile),
                'created_at' => $b->created_at?->diffForHumans() ?? '—',
                'created_timestamp' => $b->created_at?->timestamp ?? 0,
                'url' => BrokerResource::getUrl('view', ['record' => $b]),
            ]);

        $owners = Owner::query()
            ->where('approval_status', ProviderApprovalStatusEnum::REVIEW)
            ->latest('id')
            ->limit(5)
            ->get()
            ->map(fn (Owner $o): array => [
                'type' => $isAr ? 'مالك' : 'Owner',
                'type_color' => 'success',
                'name' => $o->name,
                'mobile' => trim(($o->country_code ? $o->country_code . ' ' : '') . $o->mobile),
                'created_at' => $o->created_at?->diffForHumans() ?? '—',
                'created_timestamp' => $o->created_at?->timestamp ?? 0,
                'url' => OwnerResource::getUrl('view', ['record' => $o]),
            ]);

        /** @var Collection<int, array<string, mixed>> $items */
        $items = $companies
            ->concat($brokers)
            ->concat($owners)
            ->sortByDesc('created_timestamp')
            ->take(8)
            ->values();

        return [
            'items' => $items,
        ];
    }
}
