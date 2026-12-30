<?php

namespace App\Filament\Widgets;

use App\Enum\PropertyStatusEnum;
use App\Enum\ProviderApprovalStatusEnum;
use App\Enum\UserStatusEnum;
use App\Models\Broker;
use App\Models\Company;
use App\Models\Owner;
use App\Models\Property;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class UsersOverviewWidget extends BaseWidget
{
    protected static ?int $sort = 2;

    protected int | string | array $columnSpan = 'full';

    protected function getColumns(): int
    {
        return 4;
    }

    protected function getStats(): array
    {
        $isAr = app()->getLocale() === 'ar';

        $totalProperties = Property::query()->count();
        $publishedProperties = Property::query()
            ->where('status', PropertyStatusEnum::PUBLISHED->value)
            ->where('is_active', true)
            ->count();

        $totalCompanies = Company::query()->count();
        $pendingCompanies = Company::query()
            ->where('approval_status', ProviderApprovalStatusEnum::REVIEW)
            ->count();

        $totalBrokers = Broker::query()->count();
        $pendingBrokers = Broker::query()
            ->where('approval_status', ProviderApprovalStatusEnum::REVIEW)
            ->count();

        $totalOwners = Owner::query()->count();
        $pendingOwners = Owner::query()
            ->where('approval_status', ProviderApprovalStatusEnum::REVIEW)
            ->count();

        $totalUsers = User::query()->count();
        $activeUsers = User::query()
            ->where('is_active', true)
            ->where('status', UserStatusEnum::ACTIVE)
            ->count();

        $featuredProperties = Property::query()->where('is_featured', true)->count();

        return [
            Stat::make(
                $isAr ? 'إجمالي العقارات' : 'Total Properties',
                number_format($totalProperties),
            )
                ->description($isAr
                    ? "{$publishedProperties} منشور ومتاح · {$featuredProperties} مميز"
                    : "{$publishedProperties} published · {$featuredProperties} featured")
                ->descriptionIcon('heroicon-m-building-office')
                ->color('primary')
                ->url(\App\Filament\Resources\PropertyResource::getUrl('index')),

            Stat::make(
                $isAr ? 'الشركات العقارية' : 'Companies',
                number_format($totalCompanies),
            )
                ->description($pendingCompanies > 0
                    ? ($isAr ? "{$pendingCompanies} شركة قيد المراجعة" : "{$pendingCompanies} pending review")
                    : ($isAr ? 'لا توجد طلبات معلقة' : 'All reviewed'))
                ->descriptionIcon($pendingCompanies > 0 ? 'heroicon-m-clock' : 'heroicon-m-check-badge')
                ->color($pendingCompanies > 0 ? 'warning' : 'success')
                ->url(\App\Filament\Resources\CompanyResource::getUrl('index')),

            Stat::make(
                $isAr ? 'الوسطاء والملاك' : 'Brokers & Owners',
                number_format($totalBrokers + $totalOwners),
            )
                ->description($isAr
                    ? "{$totalBrokers} وسيط · {$totalOwners} مالك" . (($pendingBrokers + $pendingOwners) > 0 ? ' (' . ($pendingBrokers + $pendingOwners) . ' مراجعة)' : '')
                    : "{$totalBrokers} brokers · {$totalOwners} owners")
                ->descriptionIcon('heroicon-m-briefcase')
                ->color(($pendingBrokers + $pendingOwners) > 0 ? 'warning' : 'info')
                ->url(\App\Filament\Resources\BrokerResource::getUrl('index')),

            Stat::make(
                __('filament.stats.total_users'),
                number_format($totalUsers),
            )
                ->description($isAr
                    ? "{$activeUsers} حساب نشط ومفعّل"
                    : "{$activeUsers} active accounts")
                ->descriptionIcon('heroicon-m-users')
                ->color('success')
                ->url(\App\Filament\Resources\UserResource::getUrl('index')),
        ];
    }
}
