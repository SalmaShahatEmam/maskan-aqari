<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Enum\UserTypeEnum;
use App\Filament\Resources\UserResource;
use App\Models\User;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListUsers extends ListRecords
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        $isAr = app()->getLocale() === 'ar';

        $counts = User::query()
            ->selectRaw('type, COUNT(*) as total')
            ->groupBy('type')
            ->pluck('total', 'type');

        $total = (int) $counts->sum();

        return [
            'all' => Tab::make($isAr ? 'الكل' : 'All')
                ->badge($total)
                ->badgeColor('gray'),
            'admin' => Tab::make(__('filament.users.types.admin'))
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('type', UserTypeEnum::ADMIN))
                ->badge((int) ($counts[UserTypeEnum::ADMIN] ?? 0))
                ->badgeColor('danger'),
            'company_owner' => Tab::make(__('filament.users.types.company_owner'))
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('type', UserTypeEnum::COMPANY_OWNER))
                ->badge((int) ($counts[UserTypeEnum::COMPANY_OWNER] ?? 0))
                ->badgeColor('info'),
            'broker' => Tab::make(__('filament.users.types.broker'))
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('type', UserTypeEnum::BROKER))
                ->badge((int) ($counts[UserTypeEnum::BROKER] ?? 0))
                ->badgeColor('primary'),
            'owner' => Tab::make(__('filament.users.types.owner'))
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('type', UserTypeEnum::OWNER))
                ->badge((int) ($counts[UserTypeEnum::OWNER] ?? 0))
                ->badgeColor('success'),
        ];
    }
}
