<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;

class SubscriptionsPage extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-credit-card';

    protected static ?string $navigationGroup = 'properties';

    protected static ?string $slug = 'subscriptions';

    protected static ?int $navigationSort = 3;

    protected static string $view = 'filament.pages.placeholder';

    public static function getNavigationLabel(): string
    {
        return __('filament.nav.subscriptions');
    }

    public static function getNavigationBadge(): ?string
    {
        return app()->getLocale() === 'ar' ? 'قريباً' : 'Soon';
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'gray';
    }

    public function getTitle(): string
    {
        return __('filament.nav.subscriptions');
    }
}
