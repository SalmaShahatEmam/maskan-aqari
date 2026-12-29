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

    public function getTitle(): string
    {
        return __('filament.nav.subscriptions');
    }
}
