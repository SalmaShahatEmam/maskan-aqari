<?php

namespace App\Filament\Widgets;

use App\Enum\UserStatusEnum;
use App\Enum\UserTypeEnum;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class UsersOverviewWidget extends BaseWidget
{
    protected function getStats(): array
    {
        return [
            Stat::make(__('filament.stats.total_users'), User::query()->count())
                ->description(__('filament.stats.total_users_desc'))
                ->icon('heroicon-o-users')
                ->color('primary'),
            Stat::make(__('filament.stats.admins'), User::query()->where('type', UserTypeEnum::ADMIN)->count())
                ->description(__('filament.stats.admins_desc'))
                ->icon('heroicon-o-shield-check')
                ->color('info'),
            Stat::make(__('filament.stats.active_users'), User::query()->where('is_active', true)->where('status', UserStatusEnum::ACTIVE)->count())
                ->description(__('filament.stats.active_users_desc'))
                ->icon('heroicon-o-check-circle')
                ->color('success'),
        ];
    }
}
